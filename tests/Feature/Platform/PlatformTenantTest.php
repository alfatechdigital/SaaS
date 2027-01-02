<?php

namespace Tests\Feature\Platform;

use App\Enums\PlatformAuditAction;
use App\Enums\TeamRole;
use App\Models\PlatformAuditLog;
use App\Models\Subscription;
use App\Models\Team;
use App\Models\User;
use App\Notifications\Teams\TeamInvitation as TeamInvitationNotification;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * Covers the platform layer (PDR-03, PDR-05): an installation-wide capability
 * that must never be reachable from a tenant role alone.
 */
class PlatformTenantTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login()
    {
        $this->get(route('platform.tenants.index'))->assertRedirect(route('login'));
    }

    public function test_tenant_owners_without_platform_rights_are_forbidden()
    {
        // A regular factory user owns their own personal team, i.e. they are an
        // Owner in tenant terms. That must NOT grant platform rights.
        $owner = User::factory()->create();

        $this->actingAs($owner)
            ->get(route('platform.tenants.index'))
            ->assertForbidden();

        $this->actingAs($owner)
            ->post(route('platform.tenants.store'), ['name' => 'Sneaky Tenant'])
            ->assertForbidden();

        $this->assertDatabaseMissing('teams', ['name' => 'Sneaky Tenant']);
    }

    public function test_platform_admin_can_see_every_tenant()
    {
        $admin = User::factory()->platformAdmin()->create();
        Team::factory()->create(['name' => 'Tahutech']);

        $response = $this->actingAs($admin)->get(route('platform.tenants.index'));

        $response
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('platform/tenants/Index')
                ->where(
                    'tenants',
                    fn ($tenants) => collect($tenants)->pluck('name')->contains('Tahutech'),
                ),
            );
    }

    public function test_the_platform_dashboard_summarises_tenants_plans_and_activity()
    {
        $this->seed(PlanSeeder::class);

        $admin = User::factory()->platformAdmin()->create();
        $team = Team::factory()->create(['name' => 'Tahutech']);
        Subscription::factory()->for($team)->active()->create(['plan_code' => 'pro']);
        PlatformAuditLog::factory()->create([
            'actor_id' => $admin->id,
            'action' => PlatformAuditAction::TenantCreated,
            'target_type' => Team::class,
            'target_id' => (string) $team->id,
            'details' => ['name' => 'Tahutech'],
        ]);

        $this->actingAs($admin)
            ->get(route('platform.tenants.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('platform/tenants/Index')
                ->where('summary.totalTenants', 1)
                ->where('summary.activeSubscriptions', 1)
                ->where('summary.mrr', 799000)
                ->where('tenants.0.planCode', 'pro')
                ->where('tenants.0.planName', 'Pro')
                ->where('tenants.0.subscriptionStatusLabel', 'Active')
                ->has('activities', 1)
                ->where('activities.0.actionLabel', 'Tenant created')
                ->where('activities.0.actorEmail', $admin->email),
            );
    }

    public function test_platform_admin_can_create_a_tenant()
    {
        $admin = User::factory()->platformAdmin()->create();

        $response = $this->actingAs($admin)
            ->post(route('platform.tenants.store'), ['name' => 'Klien Baru']);

        $response->assertRedirect(route('platform.tenants.index'));

        $team = Team::query()->where('name', 'Klien Baru')->sole();

        $this->assertDatabaseHas('teams', [
            'name' => 'Klien Baru',
        ]);
        $this->assertSame(0, $team->members()->count());
        $this->assertSame(0, $admin->teams()->count());
        $this->assertNull($admin->fresh()->current_team_id);
    }

    public function test_creating_a_tenant_can_invite_its_owner()
    {
        Notification::fake();

        $admin = User::factory()->platformAdmin()->create();

        $this->actingAs($admin)
            ->post(route('platform.tenants.store'), [
                'name' => 'Klien Baru',
                'owner_email' => 'owner@klien.test',
            ])
            ->assertRedirect(route('platform.tenants.index'));

        $team = Team::query()->where('name', 'Klien Baru')->sole();
        $invitation = $team->invitations()->sole();

        $this->assertSame('owner@klien.test', $invitation->email);
        $this->assertSame(TeamRole::Owner, $invitation->role);
        $this->assertSame(0, $team->members()->count());
        Notification::assertSentTo(
            new AnonymousNotifiable,
            TeamInvitationNotification::class,
            fn ($notification, $channels, $notifiable) => $notifiable->routes['mail'] === 'owner@klien.test',
        );
    }

    public function test_creating_a_tenant_rejects_a_platform_admin_as_owner()
    {
        $admin = User::factory()->platformAdmin()->create();

        $this->actingAs($admin)
            ->post(route('platform.tenants.store'), [
                'name' => 'Klien Baru',
                'owner_email' => $admin->email,
            ])
            ->assertSessionHasErrors('owner_email');

        $this->assertDatabaseMissing('teams', ['name' => 'Klien Baru']);
    }

    public function test_creating_a_tenant_does_not_move_the_operator_into_it()
    {
        $admin = User::factory()->platformAdmin()->create();

        $this->actingAs($admin)
            ->post(route('platform.tenants.store'), ['name' => 'Klien Baru']);

        $this->assertNull($admin->fresh()->current_team_id);
        $this->assertSame(0, $admin->teams()->count());
    }

    public function test_a_platform_admin_attached_to_a_tenant_cannot_enter_the_platform_panel()
    {
        $admin = User::factory()->platformAdmin()->create();
        $this->createTeamFor($admin);

        $this->actingAs($admin)
            ->get(route('platform.tenants.index'))
            ->assertForbidden();
    }

    public function test_creating_a_tenant_requires_a_name()
    {
        $admin = User::factory()->platformAdmin()->create();

        $this->actingAs($admin)
            ->post(route('platform.tenants.store'), ['name' => ''])
            ->assertSessionHasErrors('name');
    }

    public function test_platform_admin_can_delete_a_tenant()
    {
        $admin = User::factory()->platformAdmin()->create();
        $owner = User::factory()->create();
        $team = Team::factory()->create();

        $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);

        $response = $this
            ->actingAs($admin)
            ->delete(route('platform.tenants.destroy', $team));

        $response->assertRedirect(route('platform.tenants.index'));

        $this->assertSoftDeleted('teams', ['id' => $team->id]);
        $this->assertDatabaseMissing('team_members', ['team_id' => $team->id]);
    }

    public function test_non_platform_admins_cannot_delete_a_tenant()
    {
        $owner = User::factory()->create();
        $team = Team::factory()->create();

        $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);

        $this
            ->actingAs($owner)
            ->delete(route('platform.tenants.destroy', $team))
            ->assertForbidden();

        $this->assertDatabaseHas('teams', [
            'id' => $team->id,
            'deleted_at' => null,
        ]);
    }

    public function test_platform_admin_can_deactivate_a_tenants_public_page()
    {
        $admin = User::factory()->platformAdmin()->create();
        $team = Team::factory()->create();

        $response = $this
            ->actingAs($admin)
            ->patch(route('platform.tenants.public-page', $team), ['enabled' => false]);

        $response->assertRedirect(route('platform.tenants.index'));

        $this->assertFalse($team->fresh()->public_page_enabled);
    }

    public function test_platform_admin_can_reactivate_a_tenants_public_page()
    {
        $admin = User::factory()->platformAdmin()->create();
        $team = Team::factory()->create(['public_page_enabled' => false]);

        $this
            ->actingAs($admin)
            ->patch(route('platform.tenants.public-page', $team), ['enabled' => true])
            ->assertRedirect(route('platform.tenants.index'));

        $this->assertTrue($team->fresh()->public_page_enabled);
    }

    public function test_non_platform_admins_cannot_change_the_public_page_status()
    {
        $owner = User::factory()->create();
        $team = Team::factory()->create();

        $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);

        $this
            ->actingAs($owner)
            ->patch(route('platform.tenants.public-page', $team), ['enabled' => false])
            ->assertForbidden();

        $this->assertTrue($team->fresh()->public_page_enabled);
    }

    public function test_the_public_page_status_is_exposed_to_the_panel()
    {
        $admin = User::factory()->platformAdmin()->create();
        Team::factory()->create(['name' => 'Offline Co', 'public_page_enabled' => false]);

        $response = $this->actingAs($admin)->get(route('platform.tenants.index'));

        $response
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where(
                    'tenants',
                    fn ($tenants) => collect($tenants)->contains(
                        fn ($tenant) => $tenant['name'] === 'Offline Co'
                            && $tenant['publicPageEnabled'] === false,
                    ),
                ),
            );
    }

    public function test_deleting_a_tenant_clears_the_current_team_of_members_with_nowhere_to_go()
    {
        $admin = User::factory()->platformAdmin()->create();

        // Invitation-only onboarding means a member may belong to no other
        // tenant, so there is genuinely nowhere for them to fall back to
        // (PDR-06, PDR-10).
        $member = User::factory()->create();

        $team = Team::factory()->create();
        $team->members()->attach($member, ['role' => TeamRole::Member->value]);
        $member->update(['current_team_id' => $team->id]);

        $this
            ->actingAs($admin)
            ->delete(route('platform.tenants.destroy', $team))
            ->assertRedirect(route('platform.tenants.index'));

        $this->assertNull($member->fresh()->current_team_id);
    }
}
