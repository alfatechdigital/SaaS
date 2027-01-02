<?php

namespace Tests\Feature\Locale;

use App\Enums\TeamRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * The tenant's default language is an Owner/Admin preference (ADR-18, TBU B4/B6).
 */
class TenantLocaleSettingTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_owner_can_change_the_tenant_default_language(): void
    {
        $owner = User::factory()->create();
        $team = $this->createTeamFor($owner);

        $this->actingAs($owner)
            ->put(route('settings.locale', ['current_team' => $team->slug]), ['locale' => 'id'])
            ->assertRedirect();

        $this->assertSame('id', $team->fresh()?->setting('locale'));
    }

    public function test_a_member_cannot_change_the_tenant_default_language(): void
    {
        $owner = User::factory()->create();
        $team = $this->createTeamFor($owner);

        $member = User::factory()->create();
        $team->members()->attach($member, ['role' => TeamRole::Member->value]);

        $this->actingAs($member)
            ->put(route('settings.locale', ['current_team' => $team->slug]), ['locale' => 'id'])
            ->assertForbidden();

        $this->assertSame('en', $team->fresh()?->setting('locale'));
    }

    public function test_an_unknown_language_is_rejected(): void
    {
        $owner = User::factory()->create();
        $team = $this->createTeamFor($owner);

        $this->actingAs($owner)
            ->put(route('settings.locale', ['current_team' => $team->slug]), ['locale' => 'xx'])
            ->assertSessionHasErrors('locale');

        $this->assertSame('en', $team->fresh()?->setting('locale'));
    }

    public function test_the_settings_page_exposes_the_language_card_data(): void
    {
        $owner = User::factory()->create();
        $team = $this->createTeamFor($owner, attributes: ['settings' => ['locale' => 'id']]);

        $this->actingAs($owner)
            ->get(route('settings.index', ['current_team' => $team->slug]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/settings/Index')
                ->where('tenantLocale', 'id')
                ->where('canUpdateLocale', true));
    }
}
