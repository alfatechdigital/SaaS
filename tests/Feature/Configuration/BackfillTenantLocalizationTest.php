<?php

namespace Tests\Feature\Configuration;

use App\Enums\TeamRole;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The rollout backfill (TBU Tahap F4, spec 13): existing tenants keep the language
 * and vocabulary they already had, and a tenant that already chose is untouched.
 */
class BackfillTenantLocalizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_unset_tenant_is_frozen_to_indonesian_and_software_house(): void
    {
        $legacy = Team::factory()->create(['settings' => null]);

        $this->artisan('tenancy:backfill-localization')->assertSuccessful();

        $settings = $legacy->fresh()?->settings ?? [];

        $this->assertSame('id', $settings['locale'] ?? null);
        $this->assertSame('software_house', $settings['industry'] ?? null);
    }

    public function test_a_tenant_that_already_chose_is_left_alone(): void
    {
        $chosen = Team::factory()->create(['settings' => ['locale' => 'en', 'industry' => 'school']]);

        $this->artisan('tenancy:backfill-localization')->assertSuccessful();

        $settings = $chosen->fresh()?->settings ?? [];

        $this->assertSame('en', $settings['locale'] ?? null);
        $this->assertSame('school', $settings['industry'] ?? null);
    }

    public function test_running_it_twice_changes_nothing_the_second_time(): void
    {
        Team::factory()->create(['settings' => null]);

        $this->artisan('tenancy:backfill-localization')->assertSuccessful();
        $this->artisan('tenancy:backfill-localization')
            ->expectsOutputToContain('0 tenant diperbarui')
            ->assertSuccessful();
    }

    public function test_the_dry_run_writes_nothing(): void
    {
        $team = Team::factory()->create(['settings' => null]);

        $this->artisan('tenancy:backfill-localization', ['--dry-run' => true])
            ->expectsOutputToContain('dry run')
            ->assertSuccessful();

        $this->assertNull($team->fresh()?->settings['locale'] ?? null);
    }

    public function test_member_preferences_are_never_touched(): void
    {
        $member = User::factory()->create(['locale' => null]);
        $tenant = Team::factory()->create(['settings' => null]);
        $tenant->members()->attach($member, ['role' => TeamRole::Member->value]);

        $this->artisan('tenancy:backfill-localization')->assertSuccessful();

        $this->assertNull($member->fresh()?->locale);
    }
}
