<?php

namespace App\Actions\Fortify;

use App\Actions\Teams\CreateTeam;
use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Models\Team;
use App\Models\TeamInvitation;
use App\Models\User;
use App\Rules\TeamName;
use App\Support\Billing\InvoiceService;
use App\Support\Billing\SubscriptionService;
use App\Support\IndustryPreset;
use App\Support\Locale;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\CreatesNewUsers;

/**
 * Registration is self-service for a new tenant, while an invitation still
 * lets a new user join an existing tenant.
 */
class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules, ProfileValidationRules;

    public function __construct(
        private readonly CreateTeam $createTeam,
        private readonly SubscriptionService $subscriptions,
        private readonly InvoiceService $invoices,
    ) {}

    /**
     * Validate and create a newly registered user.
     *
     * @param  array<string, string>  $input
     */
    public function create(array $input): User
    {
        $this->ensureRegistrationIsNotLimited($input['email'] ?? '');

        Validator::make($input, [
            ...$this->profileRules(),
            'password' => $this->passwordRules(),
            'invitation' => ['nullable', 'string'],
            // Optional "business type" picker on the registration form (TBU C8).
            'industry' => ['nullable', 'string', Rule::in(IndustryPreset::keys())],
            'team_name' => [
                'required_without:invitation',
                'nullable',
                'string',
                'max:255',
                new TeamName,
            ],
        ])->validate();

        $invitationCode = $input['invitation'] ?? null;

        if (is_string($invitationCode) && $invitationCode !== '') {
            return $this->createInvitedUser($input, $invitationCode);
        }

        return $this->createSelfServiceUser($input);
    }

    /**
     * Create a tenant and its 30-day Basic trial for a self-service registrant.
     *
     * The first invoice covers the period after the trial, so the tenant can pay
     * during the trial; activation then starts at the trial's end, so paying early
     * never shortens the trial.
     *
     * @param  array<string, string>  $input
     */
    private function createSelfServiceUser(array $input): User
    {
        return DB::transaction(function () use ($input): User {
            $user = $this->createUser($input);
            $team = $this->createTeam->handle($user, $input['team_name']);
            $this->applyRegistrationPreferences($team, $input);
            $subscription = $this->subscriptions->startTrial($team, 'basic');
            $this->invoices->issueNext($subscription);

            return $user;
        });
    }

    /**
     * Store the language the visitor registered in and their industry preset.
     *
     * The language is the one the registration page was rendered in, so the
     * dashboard continues in the same language instead of switching under the
     * new tenant. The preset is optional: an empty choice keeps the product
     * default.
     *
     * @param  array<string, string>  $input
     */
    private function applyRegistrationPreferences(Team $team, array $input): void
    {
        $team->setSetting('locale', Locale::resolve(request()));

        $industry = $input['industry'] ?? null;

        if (IndustryPreset::isValid($industry)) {
            $team->setSetting('industry', $industry);
        }
    }

    /**
     * Create a user by accepting a pending invitation to an existing tenant.
     *
     * @param  array<string, string>  $input
     */
    private function createInvitedUser(array $input, string $invitationCode): User
    {
        $invitation = $this->pendingInvitation($invitationCode);

        if (Str::lower($invitation->email) !== Str::lower($input['email'])) {
            throw ValidationException::withMessages([
                'email' => __('This invitation was sent to a different email address.'),
            ]);
        }

        return DB::transaction(function () use ($input, $invitation) {
            $user = $this->createUser($input);

            $invitation->team->memberships()->create([
                'user_id' => $user->id,
                'role' => $invitation->role->value,
            ]);

            $invitation->update(['accepted_at' => now()]);

            $user->switchTeam($invitation->team);

            return $user;
        });
    }

    /**
     * @param  array<string, string>  $input
     */
    private function createUser(array $input): User
    {
        return User::create([
            'name' => $input['name'],
            'email' => $input['email'],
            'password' => $input['password'],
        ]);
    }

    /**
     * Limit registration attempts by email and source IP.
     */
    private function ensureRegistrationIsNotLimited(string $email): void
    {
        $key = Str::lower($email).'|'.request()->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages([
                'email' => __('Too many registration attempts. Please try again later.'),
            ]);
        }

        RateLimiter::hit($key, 60);
    }

    /**
     * Resolve the pending invitation the registration is being completed with.
     */
    private function pendingInvitation(string $code): TeamInvitation
    {
        $invitation = TeamInvitation::query()
            ->with('team')
            ->where('code', $code)
            ->whereNull('accepted_at')
            ->where(fn ($query) => $query
                ->whereNull('expires_at')
                ->orWhere('expires_at', '>=', now()))
            ->first();

        if (! $invitation) {
            throw ValidationException::withMessages([
                'invitation' => __('This invitation is no longer valid.'),
            ]);
        }

        return $invitation;
    }
}
