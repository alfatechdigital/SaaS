<?php

namespace Tests\Feature\Auth;

use App\Enums\SubscriptionStatus;
use App\Enums\TeamRole;
use App\Models\Invoice;
use App\Models\Subscription;
use App\Models\Team;
use App\Models\TeamInvitation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_login_page_offers_self_service_signup()
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Sign up');
    }

    public function test_registration_screen_offers_self_service_signup()
    {
        $response = $this->get(route('register'));

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('auth/Register')
            ->where('teamInvitation', null),
        );
    }

    public function test_self_service_registration_creates_a_user_tenant_and_basic_trial()
    {
        $response = $this->post(route('register.store'), [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'team_name' => 'Example Company',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard'));

        $user = User::where('email', 'test@example.com')->firstOrFail();
        $team = $user->currentTeam;

        $this->assertNotNull($team);
        $this->assertSame('Example Company', $team->name);
        $this->assertSame(1, $user->teams()->count());
        $this->assertFalse($user->hasVerifiedEmail());
        $subscription = Subscription::withoutTeamScope()->where('team_id', $team->id)->sole();
        $this->assertSame(SubscriptionStatus::Trialing, $subscription->status);
        $this->assertSame('basic', $subscription->plan_code);
        $this->assertTrue(
            $subscription->trial_ends_at->equalTo(
                $subscription->current_period_start->addDays(30),
            ),
        );

        $invoice = Invoice::withoutTeamScope()->where('team_id', $team->id)->sole();
        $this->assertTrue($invoice->isOpen());
        $this->assertSame(149000, $invoice->amount);
        $this->assertTrue($invoice->period_start->equalTo($subscription->trial_ends_at));
    }

    public function test_registration_screen_includes_team_invitation_context()
    {
        $owner = User::factory()->create();
        $team = Team::factory()->create(['name' => 'Laravel Team']);
        $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);

        $invitation = TeamInvitation::factory()->create([
            'team_id' => $team->id,
            'email' => 'invited@example.com',
            'invited_by' => $owner->id,
        ]);

        $response = $this->get(route('register', ['invitation' => $invitation->code]));

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('auth/Register')
            ->where('teamInvitation.code', $invitation->code)
            ->where('teamInvitation.teamName', 'Laravel Team'),
        );
    }

    public function test_new_users_can_register_only_by_accepting_an_invitation()
    {
        $owner = User::factory()->create();
        $team = Team::factory()->create(['name' => 'Laravel Team']);
        $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);

        $invitation = TeamInvitation::factory()->create([
            'team_id' => $team->id,
            'email' => 'invited@example.com',
            'invited_by' => $owner->id,
        ]);

        $response = $this->post(route('register.store'), [
            'name' => 'Test User',
            'email' => 'invited@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'invitation' => $invitation->code,
        ]);

        $this->assertAuthenticated();

        $response->assertRedirect(route('dashboard'));

        $user = User::where('email', 'invited@example.com')->firstOrFail();

        $this->assertTrue($user->belongsToTeam($team));
        $this->assertEquals($team->id, $user->fresh()->current_team_id);
        $this->assertNotNull($invitation->fresh()->accepted_at);

        // The whole point of invitation-only signup: the new user joins the
        // inviting tenant and no tenant of their own is created.
        $this->assertSame(1, $user->teams()->count());
        $this->assertSame(1, Team::query()->count());
    }

    public function test_self_service_registration_requires_a_team_name()
    {
        $response = $this->post(route('register.store'), [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $response->assertSessionHasErrors('team_name');

        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'test@example.com']);
        $this->assertDatabaseCount('teams', 0);
    }

    public function test_registration_is_rate_limited_by_email_and_ip()
    {
        RateLimiter::clear('test@example.com|127.0.0.1');

        $payload = [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'team_name' => 'Example Company',
        ];

        for ($attempt = 1; $attempt <= 6; $attempt++) {
            Auth::logout();
            $response = $this->post(route('register.store'), $payload);

            if ($attempt === 6) {
                $response->assertSessionHasErrors('email');
                $this->assertStringContainsString(
                    'Too many registration attempts',
                    session('errors')->first('email'),
                );
            }
        }
    }

    public function test_registration_with_an_expired_invitation_is_rejected()
    {
        $invitation = TeamInvitation::factory()->expired()->create([
            'email' => 'invited@example.com',
        ]);

        $response = $this->post(route('register.store'), [
            'name' => 'Test User',
            'email' => 'invited@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'invitation' => $invitation->code,
        ]);

        $response->assertSessionHasErrors('invitation');

        $this->assertGuest();
    }

    public function test_registration_is_rejected_when_the_email_does_not_match_the_invitation()
    {
        $invitation = TeamInvitation::factory()->create([
            'email' => 'someone-else@example.com',
        ]);

        $response = $this->post(route('register.store'), [
            'name' => 'Test User',
            'email' => 'invited@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'invitation' => $invitation->code,
        ]);

        $response->assertSessionHasErrors('email');

        $this->assertGuest();
    }
}
