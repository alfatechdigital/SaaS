<?php

namespace Tests\Feature\Domain;

use App\Enums\Feature;
use App\Enums\TeamRole;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * Choosing a public template (tugas 05 Des): tenant-scoped, validated, and gated
 * in the backend — not only hidden in the UI.
 */
class CompanyProfileTemplateTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_settings_page_offers_the_available_templates(): void
    {
        [$owner, $team] = $this->tenant(TeamRole::Owner);

        $this->actingAs($owner)
            ->get(route('settings.index', ['current_team' => $team->slug]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/settings/Index')
                ->where('template', 'klasik')
                ->has('templates', 4)
                ->where('templates.0.value', 'klasik')
                ->where('templates.1.value', 'modern')
                ->where('templates.2.value', 'editorial')
                ->where('templates.3.value', 'netral')
                ->where('canSelectTemplate', true)
                ->where('publicPageUrl', route('public.company-profile', ['team' => $team->slug])),
            );
    }

    public function test_a_member_cannot_select_a_template(): void
    {
        [$member, $team] = $this->tenant(TeamRole::Member);

        $this->actingAs($member)
            ->get(route('settings.index', ['current_team' => $team->slug]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('canSelectTemplate', false),
            );
    }

    public function test_the_company_profile_editor_no_longer_offers_templates(): void
    {
        [$owner, $team] = $this->tenant(TeamRole::Owner);

        $this->actingAs($owner)
            ->get(route('company-profile.edit', ['current_team' => $team->slug]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/company-profile/Edit')
                ->missing('templates'),
            );
    }

    public function test_an_owner_can_save_a_template(): void
    {
        [$owner, $team] = $this->tenant(TeamRole::Owner);

        $this->actingAs($owner)
            ->put(route('settings.public-template', ['current_team' => $team->slug]), [
                'template' => 'modern',
            ])
            ->assertRedirect();

        $this->assertSame('modern', $team->fresh()->publicTemplate()->value);
    }

    public function test_an_admin_can_save_a_template(): void
    {
        [$admin, $team] = $this->tenant(TeamRole::Admin);

        $this->actingAs($admin)
            ->put(route('settings.public-template', ['current_team' => $team->slug]), [
                'template' => 'netral',
            ])
            ->assertRedirect();

        $this->assertSame('netral', $team->fresh()->publicTemplate()->value);
    }

    public function test_a_member_cannot_save_a_template(): void
    {
        [$member, $team] = $this->tenant(TeamRole::Member);

        $this->actingAs($member)
            ->put(route('settings.public-template', ['current_team' => $team->slug]), [
                'template' => 'modern',
            ])
            ->assertForbidden();

        $this->assertSame('klasik', $team->fresh()->publicTemplate()->value);
    }

    public function test_an_editorial_template_can_be_saved(): void
    {
        [$owner, $team] = $this->tenant(TeamRole::Owner);

        $this->actingAs($owner)
            ->put(route('settings.public-template', ['current_team' => $team->slug]), [
                'template' => 'editorial',
            ])
            ->assertRedirect();

        $this->assertSame('editorial', $team->fresh()->publicTemplate()->value);
    }

    public function test_a_template_that_does_not_exist_is_rejected(): void
    {
        [$owner, $team] = $this->tenant(TeamRole::Owner);

        $this->actingAs($owner)
            ->put(route('settings.public-template', ['current_team' => $team->slug]), [
                'template' => 'tidak-ada',
            ])
            ->assertSessionHasErrors('template');

        $this->assertSame('klasik', $team->fresh()->publicTemplate()->value);
    }

    public function test_a_user_outside_the_tenant_cannot_change_the_template(): void
    {
        [, $team] = $this->tenant(TeamRole::Owner);
        $outsider = User::factory()->create();

        $this->actingAs($outsider)
            ->put(route('settings.public-template', ['current_team' => $team->slug]), [
                'template' => 'modern',
            ])
            ->assertForbidden();
    }

    public function test_the_plan_must_include_template_selection(): void
    {
        config(['plans.plans.basic.features' => [Feature::CompanyProfile->value]]);

        [$owner, $team] = $this->tenant(TeamRole::Owner);

        $this->actingAs($owner)
            ->put(route('settings.public-template', ['current_team' => $team->slug]), [
                'template' => 'modern',
            ])
            ->assertForbidden();
    }

    public function test_changing_one_tenants_template_leaves_another_alone(): void
    {
        [$owner, $mine] = $this->tenant(TeamRole::Owner);
        [, $theirs] = $this->tenant(TeamRole::Owner);

        $this->actingAs($owner)
            ->put(route('settings.public-template', ['current_team' => $mine->slug]), [
                'template' => 'modern',
            ])
            ->assertRedirect();

        $this->assertSame('modern', $mine->fresh()->publicTemplate()->value);
        $this->assertSame('klasik', $theirs->fresh()->publicTemplate()->value);
    }

    /**
     * @return array{0: User, 1: Team}
     */
    private function tenant(TeamRole $role): array
    {
        $user = User::factory()->create();
        $team = Team::factory()->create();
        $team->members()->attach($user, ['role' => $role->value]);
        $user->switchTeam($team);

        return [$user, $team];
    }
}
