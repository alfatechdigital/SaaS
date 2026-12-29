<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * The operator login screen (tugas 04 Des).
 *
 * Fortify still authenticates; this screen only marks the session, so a successful
 * platform login lands on the SaaS dashboard and a tenant account is rejected
 * instead of being quietly dropped into its own dashboard.
 */
class PlatformLoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_platform_login_screen_renders_without_the_platform_shell(): void
    {
        $this->get(route('platform.login'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('platform/auth/Login'));
    }

    public function test_an_operator_lands_on_the_saas_dashboard(): void
    {
        $operator = User::factory()->create([
            'is_platform_admin' => true,
            'password' => 'password',
        ]);

        $this->get(route('platform.login'))->assertOk();

        $this->post(route('login.store'), [
            'email' => $operator->email,
            'password' => 'password',
        ])->assertRedirect(route('platform.tenants.index'));

        $this->assertAuthenticatedAs($operator);
    }

    public function test_a_tenant_account_is_rejected_and_logged_out(): void
    {
        $tenantUser = User::factory()->create(['password' => 'password']);
        $this->createTeamFor($tenantUser);

        $this->get(route('platform.login'))->assertOk();

        $this->post(route('login.store'), [
            'email' => $tenantUser->email,
            'password' => 'password',
        ])
            ->assertRedirect(route('platform.login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_a_normal_login_never_inherits_the_platform_marker(): void
    {
        $user = User::factory()->create(['password' => 'password']);
        $team = $this->createTeamFor($user);

        // Visiting the operator screen and then the normal one must not turn the
        // next login into a platform login.
        $this->get(route('platform.login'))->assertOk();
        $this->get(route('login'))->assertOk();

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect("/{$team->slug}/dashboard");

        $this->assertAuthenticatedAs($user);
    }

    public function test_the_platform_panel_is_still_closed_to_tenant_users(): void
    {
        $tenantUser = User::factory()->create();
        $this->createTeamFor($tenantUser);

        $this->actingAs($tenantUser)
            ->get(route('platform.tenants.index'))
            ->assertForbidden();
    }

    public function test_a_platform_operator_logging_in_normally_is_sent_to_the_platform_panel(): void
    {
        $operator = User::factory()->platformAdmin()->create(['password' => 'password']);

        $this->post(route('login.store'), [
            'email' => $operator->email,
            'password' => 'password',
        ])->assertRedirect(route('platform.tenants.index'));
    }

    public function test_a_platform_admin_cannot_enter_a_tenant_dashboard(): void
    {
        $admin = User::factory()->platformAdmin()->create();
        $team = $this->createTeamFor($admin);

        $this->actingAs($admin)
            ->get(route('dashboard', ['current_team' => $team->slug]))
            ->assertForbidden();
    }

    public function test_a_platform_admin_attached_to_a_tenant_is_rejected_at_platform_login(): void
    {
        $admin = User::factory()->platformAdmin()->create(['password' => 'password']);
        $this->createTeamFor($admin);

        $this->get(route('platform.login'))->assertOk();

        $this->post(route('login.store'), [
            'email' => $admin->email,
            'password' => 'password',
        ])
            ->assertRedirect(route('platform.login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }
}
