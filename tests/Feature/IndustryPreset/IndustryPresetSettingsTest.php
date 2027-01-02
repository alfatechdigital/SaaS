<?php

namespace Tests\Feature\IndustryPreset;

use App\Enums\TeamRole;
use App\Models\CompanyProfile;
use App\Models\Project;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * Changing the tenant vocabulary never changes anything but the words
 * (TBU C3/C4/C6, TBU-PDR-04).
 */
class IndustryPresetSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_owner_can_change_the_tenant_business_type(): void
    {
        $owner = User::factory()->create();
        $team = $this->createTeamFor($owner);

        $this->actingAs($owner)
            ->put(route('settings.industry', ['current_team' => $team->slug]), ['industry' => 'school'])
            ->assertRedirect();

        $this->assertSame('school', $team->fresh()?->setting('industry'));
    }

    public function test_a_member_cannot_change_the_tenant_business_type(): void
    {
        $owner = User::factory()->create();
        $team = $this->createTeamFor($owner);

        $member = User::factory()->create();
        $team->members()->attach($member, ['role' => TeamRole::Member->value]);

        $this->actingAs($member)
            ->put(route('settings.industry', ['current_team' => $team->slug]), ['industry' => 'school'])
            ->assertForbidden();

        $this->assertSame('general', $team->fresh()?->setting('industry'));
    }

    public function test_an_unknown_business_type_is_rejected(): void
    {
        $owner = User::factory()->create();
        $team = $this->createTeamFor($owner);

        $this->actingAs($owner)
            ->put(route('settings.industry', ['current_team' => $team->slug]), ['industry' => 'unicorn'])
            ->assertSessionHasErrors('industry');

        $this->assertSame('general', $team->fresh()?->setting('industry'));
    }

    public function test_changing_the_business_type_only_changes_the_wording(): void
    {
        $this->usePlan('pro');

        $owner = User::factory()->create();
        $team = $this->createTeamFor($owner);
        $project = Project::factory()->create(['team_id' => $team->id]);

        $featuresBefore = $team->features();
        $permissionsBefore = $owner->toTeamPermissions($team);

        $this->actingAs($owner)
            ->put(route('settings.industry', ['current_team' => $team->slug]), ['industry' => 'school'])
            ->assertRedirect();

        $team->refresh();

        $this->assertSame($featuresBefore, $team->features());
        $this->assertEquals($permissionsBefore, $owner->toTeamPermissions($team));
        $this->assertDatabaseHas('projects', ['id' => $project->id, 'team_id' => $team->id]);

        $this->actingAs($owner)
            ->get(route('dashboard', ['current_team' => $team->slug]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('industry', 'school')
                ->where('terms.project', 'Programs')
                ->where('terms.member', 'Staff'));
    }

    public function test_a_new_tenant_gets_the_general_vocabulary(): void
    {
        $owner = User::factory()->create();
        $team = $this->createTeamFor($owner);

        $this->actingAs($owner)
            ->get(route('dashboard', ['current_team' => $team->slug]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('industry', 'general')
                ->where('terms.project', 'Work')
                ->where('terms.member', 'Members'));
    }

    public function test_a_public_page_receives_the_tenant_vocabulary(): void
    {
        $team = Team::factory()->create(['settings' => ['industry' => 'retail_umkm']]);
        CompanyProfile::factory()->create(['team_id' => $team->id]);

        $this->get(route('public.company-profile', ['team' => $team->slug]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('industry', 'retail_umkm')
                ->where('terms.portfolio', 'Products'));
    }
}
