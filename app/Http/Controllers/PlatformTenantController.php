<?php

namespace App\Http\Controllers;

use App\Actions\Platform\RecordPlatformAudit;
use App\Enums\PlatformAuditAction;
use App\Enums\SubscriptionStatus;
use App\Enums\TeamRole;
use App\Http\Requests\Teams\SaveTeamRequest;
use App\Models\Plan;
use App\Models\PlatformAuditLog;
use App\Models\Subscription;
use App\Models\Team;
use App\Models\TeamInvitation;
use App\Models\User;
use App\Notifications\Teams\TeamInvitation as TeamInvitationNotification;
use App\Support\Locale;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The platform layer's home: a cross-tenant view that lives outside the tenant
 * shell. Only platform admins may enter — see PDR-03, PDR-04 and PDR-05.
 *
 * This intentionally does NOT use the `{current_team}` route group: the operator
 * is not acting "inside" one tenant when administering the installation.
 */
class PlatformTenantController extends Controller
{
    /**
     * List every tenant in this installation with the operator's summary.
     */
    public function index(Request $request): Response
    {
        $plans = Plan::query()->get()->keyBy('code');
        $defaultPlanCode = (string) config('plans.default_plan');

        // Subscriptions are tenant-owned, so the platform layer explicitly
        // escapes the tenant scope: the operator stands outside every tenant.
        $subscriptions = Subscription::query()
            ->withoutTeamScope()
            ->whereNull('ended_at')
            ->get()
            ->keyBy('team_id');

        $tenants = Team::query()
            ->withCount('members')
            ->orderBy('name')
            ->get()
            ->map(function (Team $team) use ($plans, $subscriptions, $defaultPlanCode): array {
                /** @var Subscription|null $subscription */
                $subscription = $subscriptions->get($team->id);
                $planCode = $subscription !== null && $subscription->grantsAccess()
                    ? $subscription->plan_code
                    : $defaultPlanCode;
                $plan = $plans->get($planCode);

                return [
                    'id' => $team->id,
                    'name' => $team->name,
                    'slug' => $team->slug,
                    'publicPageEnabled' => $team->public_page_enabled,
                    'suspended' => $team->isSuspended(),
                    'suspendedAt' => $team->suspended_at?->toISOString(),
                    'membersCount' => $team->members_count ?? 0,
                    'createdAt' => $team->created_at?->toISOString(),
                    'planCode' => $planCode,
                    'planName' => $plan->name ?? (string) config("plans.plans.{$planCode}.name", ucfirst($planCode)),
                    'planPriceMonthly' => $plan->price_monthly ?? null,
                    'subscriptionStatus' => $subscription?->status->value,
                    'subscriptionStatusLabel' => $subscription?->status->label(),
                    'subscriptionPeriodEnd' => $subscription?->current_period_end?->toISOString(),
                    'publicUrl' => route('public.company-profile', ['team' => $team->slug]),
                ];
            })
            ->values();

        $activities = PlatformAuditLog::query()
            ->with('actor:id,name,email')
            ->latest('created_at')
            ->latest('id')
            ->limit(10)
            ->get()
            ->map(fn (PlatformAuditLog $log): array => [
                'id' => $log->id,
                'action' => $log->action->value,
                'actionLabel' => $log->action->label(),
                'actorName' => $log->actor?->name,
                'actorEmail' => $log->actor?->email,
                'targetType' => class_basename($log->target_type),
                'targetId' => $log->target_id,
                'details' => $log->details,
                'createdAt' => $log->created_at?->toISOString(),
            ])
            ->values();

        $activeSubscriptions = $subscriptions
            ->filter(fn (Subscription $subscription): bool => $subscription->status === SubscriptionStatus::Active);

        $summary = [
            'totalTenants' => $tenants->count(),
            'activeTenants' => $tenants->where('suspended', false)->count(),
            'suspendedTenants' => $tenants->where('suspended', true)->count(),
            'publicPagesActive' => $tenants
                ->where('publicPageEnabled', true)
                ->where('suspended', false)
                ->count(),
            'totalMembers' => (int) $tenants->sum('membersCount'),
            'activeSubscriptions' => $activeSubscriptions->count(),
            'trialingSubscriptions' => $subscriptions
                ->filter(fn (Subscription $subscription): bool => $subscription->status === SubscriptionStatus::Trialing)
                ->count(),
            'mrr' => (int) $activeSubscriptions
                ->sum(fn (Subscription $subscription): int => (int) ($plans->get($subscription->plan_code)->price_monthly ?? 0)),
        ];

        return Inertia::render('platform/tenants/Index', [
            'tenants' => $tenants,
            'summary' => $summary,
            'activities' => $activities,
        ]);
    }

    /**
     * Create a new tenant on behalf of the platform.
     *
     * The operator is deliberately NOT attached as the tenant's owner: platform
     * accounts live outside every tenant (strict separation). When an owner email
     * is given, an Owner invitation is sent instead so the tenant's own account
     * can accept it.
     */
    public function store(SaveTeamRequest $request, RecordPlatformAudit $audit): RedirectResponse
    {
        $ownerEmail = $request->validated('owner_email');

        if ($ownerEmail !== null && $ownerEmail !== '') {
            $owner = User::query()
                ->whereRaw('LOWER(email) = ?', [strtolower($ownerEmail)])
                ->first();

            if ($owner?->isPlatformAdmin()) {
                return back()->withErrors([
                    'owner_email' => __('A platform operator email cannot be the tenant owner.'),
                ]);
            }

            if ($owner?->teams()->exists()) {
                return back()->withErrors([
                    'owner_email' => __('This user is already registered in another tenant.'),
                ]);
            }
        }

        $invitation = DB::transaction(function () use ($request, $audit, $ownerEmail): ?TeamInvitation {
            $team = Team::create(['name' => $request->validated('name')]);

            $invitation = is_string($ownerEmail) && $ownerEmail !== ''
                ? $team->invitations()->create([
                    'email' => $ownerEmail,
                    'role' => TeamRole::Owner,
                    'invited_by' => $request->user()->id,
                    'expires_at' => now()->addDays(7),
                ])
                : null;

            $audit->handle(PlatformAuditAction::TenantCreated, $team, array_filter([
                'name' => $team->name,
                'slug' => $team->slug,
                'owner_email' => $invitation?->email,
            ], fn (mixed $value): bool => $value !== null));

            Inertia::flash('toast', [
                'type' => 'success',
                'message' => $invitation === null
                    ? __('Tenant ":name" created.', ['name' => $team->name])
                    : __('Tenant ":name" created and the owner invitation was sent to :email.', [
                        'name' => $team->name,
                        'email' => $invitation->email,
                    ]),
            ]);

            return $invitation;
        });

        if ($invitation instanceof TeamInvitation) {
            Notification::route('mail', $invitation->email)
                ->notify((new TeamInvitationNotification($invitation))->locale(Locale::forTenant($invitation->team)));
        }

        return to_route('platform.tenants.index');
    }

    /**
     * Take a tenant's public page offline, or bring it back (PDR-12).
     *
     * Deactivating only hides the page; the tenant's data is untouched.
     */
    public function updatePublicPage(Request $request, Team $team, RecordPlatformAudit $audit): RedirectResponse
    {
        $request->validate([
            'enabled' => ['required', 'boolean'],
        ]);

        $enabled = $request->boolean('enabled');

        $team->update(['public_page_enabled' => $enabled]);

        $audit->handle(
            $enabled
                ? PlatformAuditAction::PublicPageEnabled
                : PlatformAuditAction::PublicPageDisabled,
            $team,
            ['enabled' => $enabled, 'name' => $team->name],
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $enabled
                ? __('The public page of ":name" is active again.', ['name' => $team->name])
                : __('The public page of ":name" is disabled.', ['name' => $team->name]),
        ]);

        return to_route('platform.tenants.index');
    }

    /**
     * Suspend a tenant, or lift the suspension (Fase 2, tugas 2.3.3).
     *
     * Suspension blocks the tenant shell and hides the public page; nothing is
     * deleted, so lifting it restores the tenant exactly as it was.
     */
    public function updateSuspension(Request $request, Team $team, RecordPlatformAudit $audit): RedirectResponse
    {
        $request->validate([
            'suspended' => ['required', 'boolean'],
        ]);

        $suspended = $request->boolean('suspended');

        // Update and trail in one transaction: a suspension that leaves no audit
        // entry would be indistinguishable from an accident.
        DB::transaction(function () use ($team, $suspended, $audit): void {
            $team->update(['suspended_at' => $suspended ? now() : null]);

            $audit->handle(
                $suspended
                    ? PlatformAuditAction::TenantSuspended
                    : PlatformAuditAction::TenantActivated,
                $team,
                ['suspended' => $suspended, 'name' => $team->name],
            );
        });

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $suspended
                ? __('Tenant ":name" suspended.', ['name' => $team->name])
                : __('Tenant ":name" reactivated.', ['name' => $team->name]),
        ]);

        return to_route('platform.tenants.index');
    }

    /**
     * Delete a tenant from the installation.
     *
     * Deleting a tenant is platform governance, so it lives here instead of in
     * the tenant's own screens — which is where it used to be (PDR-03, PDR-07).
     */
    public function destroy(Team $team, RecordPlatformAudit $audit): RedirectResponse
    {
        $name = $team->name;

        DB::transaction(function () use ($team, $audit, $name): void {
            // Everyone whose active team was this tenant loses it and falls back
            // to any other tenant they belong to. A user onboarded through an
            // invitation has only this one tenant, so `null` is a valid outcome
            // (PDR-06, PDR-10).
            User::query()
                ->where('current_team_id', $team->id)
                ->get()
                ->each(fn (User $member) => $member->update([
                    'current_team_id' => $member->fallbackTeam($team)?->id,
                ]));

            $team->invitations()->delete();
            $team->memberships()->delete();
            $team->delete();

            // Inside the transaction on purpose: if the deletion rolls back, the
            // trail must not claim that it happened.
            $audit->handle(PlatformAuditAction::TenantDeleted, $team, ['name' => $name]);
        });

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Tenant ":name" deleted.', ['name' => $name]),
        ]);

        return to_route('platform.tenants.index');
    }
}
