<?php

namespace App\Http\Middleware;

use App\Models\Team;
use App\Support\Entitlements;
use App\Support\IndustryPreset;
use App\Support\Locale;
use App\Support\TenantContext;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                // A clone without loaded relations: `$user->currentTeam` carries the
                // Team model, whose `settings` JSON is not a page payload. The
                // frontend reads the current tenant from the `currentTeam` prop
                // below, never from `auth.user.current_team`.
                'user' => fn () => $user === null ? null : (clone $user)->withoutRelations(),
            ],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
            // Read from `TenantContext` instead of `$user->currentTeam`, so the
            // frontend and everything else agree on the tenant of the current
            // request. Falling back to the user's own team keeps routes that
            // never resolve a tenant behaving exactly as before.
            //
            // @see \docs\implementation\phase-02-tenant-context.md tugas 2.1.5
            'currentTeam' => fn () => ($team = $this->activeTeam($request)) === null
                ? null
                : $user?->toUserTeam($team),
            'teamPermissions' => fn () => ($team = $this->activeTeam($request)) === null
                ? null
                : $user?->toTeamPermissions($team),
            // Entitlement (what the plan allows) is deliberately separate from
            // permission (who the user is). The UI needs both to hide what the
            // server would reject; the server remains the authority (Fase 4, 4.4).
            //
            // Shared only to authenticated users: a public page has no menus to
            // hide, and a tenant's plan is not a visitor's business.
            'features' => fn (): array => $user === null || ($team = $this->activeTeam($request)) === null
                ? []
                : $team->features(),
            'limits' => fn (): array => $user === null || ($team = $this->activeTeam($request)) === null
                ? []
                : app(Entitlements::class)->plan($team)['limits'],
            // Plan label is shared so plan-locked menus can say which plan is
            // active and offer a route to "Paket saya" instead of blaming the
            // member's role (which is not the cause).
            'plan' => fn (): ?array => $user === null || ($team = $this->activeTeam($request)) === null
                ? null
                : $this->currentPlan($team),
            // Locale is resolved on the server (ADR-18) and shipped as a prop so
            // the SSR render and the browser render pick the same dictionary.
            // The option list is public (guest pages have a switcher too via the
            // cookie route); only `prefs` is account-scoped.
            'locale' => fn (): string => app()->getLocale(),
            'locales' => fn (): array => Locale::options(),
            // Display preferences, selected one by one on purpose:
            // `current_team.settings` is never shipped to the frontend (it also
            // holds the Google Analytics id). Currency stays IDR (TBU-PDR-09).
            'prefs' => function () use ($request, $user): ?array {
                $team = $user === null ? null : $this->activeTeam($request);

                if ($team === null) {
                    return null;
                }

                return [
                    'locale' => (string) $team->setting('locale'),
                    'currency' => (string) $team->setting('currency'),
                    'timezone' => (string) $team->setting('timezone'),
                ];
            },
            // Vocabulary of the tenant's industry preset (TBU Tahap C). Shared
            // whenever a tenant is active — a public page needs the same words as
            // the dashboard — and sent as English dictionary keys, not finished
            // text, so the client translates with the same dictionary.
            'terms' => function () use ($request): array {
                $team = $this->activeTeam($request);

                return $team === null ? [] : IndustryPreset::terms($team);
            },
            'industry' => function () use ($request): ?string {
                $team = $this->activeTeam($request);

                return $team === null ? null : IndustryPreset::key($team);
            },
            'industries' => fn (): array => IndustryPreset::options(),
        ];
    }

    /**
     * The current tenant's plan code and display name.
     *
     * @return array{code: string, name: string}
     */
    protected function currentPlan(Team $team): array
    {
        $entitlements = app(Entitlements::class);
        $code = $entitlements->planCode($team);

        return [
            'code' => $code,
            'name' => $entitlements->plan($team)['name'],
        ];
    }

    /**
     * The tenant the current request runs for, if any.
     */
    protected function activeTeam(Request $request): ?Team
    {
        return app(TenantContext::class)->team() ?? $request->user()?->currentTeam;
    }
}
