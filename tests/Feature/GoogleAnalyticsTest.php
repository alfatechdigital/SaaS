<?php

namespace Tests\Feature;

use App\Enums\Feature;
use App\Enums\TeamRole;
use App\Models\Team;
use App\Models\User;
use App\Support\GoogleAnalytics;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Per-tenant Google Analytics (B.4.1 / BR-04).
 *
 * The tag follows the tenant: its own Measurement ID, its own plan gate, never
 * its neighbour's ID. Pages outside a tenant report to the platform property.
 */
class GoogleAnalyticsTest extends TestCase
{
    use RefreshDatabase;

    private const TENANT_ID = 'G-TENANT1234';

    private const OTHER_TENANT_ID = 'G-OTHER12345';

    private const PLATFORM_ID = 'G-PLATFORM12';

    public function test_a_tenant_with_the_feature_gets_its_own_tag_on_the_public_page(): void
    {
        $team = Team::factory()->create();
        $team->setSetting('google_analytics_id', self::TENANT_ID);

        $this->get(route('public.company-profile', ['team' => $team->slug]))
            ->assertOk()
            ->assertSee(self::TENANT_ID)
            ->assertSee('googletagmanager.com/gtag/js?id='.self::TENANT_ID, false);
    }

    public function test_a_tenant_without_a_measurement_id_gets_no_tag_and_not_the_platform_id(): void
    {
        config(['services.google.analytics_id' => self::PLATFORM_ID]);

        $team = Team::factory()->create();

        $this->get(route('public.company-profile', ['team' => $team->slug]))
            ->assertOk()
            ->assertDontSee('name="ga-id"', false)
            ->assertDontSee(self::PLATFORM_ID);
    }

    public function test_a_tenant_whose_plan_lacks_analytics_gets_no_tag(): void
    {
        $this->usePlanWithoutAnalytics();

        $team = Team::factory()->create();
        $team->setSetting('google_analytics_id', self::TENANT_ID);

        $this->get(route('public.company-profile', ['team' => $team->slug]))
            ->assertOk()
            ->assertDontSee(self::TENANT_ID);
    }

    public function test_a_tenant_id_never_leaks_to_another_tenant(): void
    {
        $tenantA = Team::factory()->create();
        $tenantA->setSetting('google_analytics_id', self::TENANT_ID);

        $tenantB = Team::factory()->create();
        $tenantB->setSetting('google_analytics_id', self::OTHER_TENANT_ID);

        $this->get(route('public.company-profile', ['team' => $tenantA->slug]))
            ->assertOk()
            ->assertSee(self::TENANT_ID)
            ->assertDontSee(self::OTHER_TENANT_ID);

        $this->get(route('public.company-profile', ['team' => $tenantB->slug]))
            ->assertOk()
            ->assertSee(self::OTHER_TENANT_ID)
            ->assertDontSee(self::TENANT_ID);
    }

    public function test_pages_outside_a_tenant_use_the_platform_measurement_id(): void
    {
        config(['services.google.analytics_id' => self::PLATFORM_ID]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee(self::PLATFORM_ID)
            ->assertSee('googletagmanager.com/gtag/js?id='.self::PLATFORM_ID, false);
    }

    public function test_a_malformed_platform_id_is_ignored(): void
    {
        config(['services.google.analytics_id' => 'not-a-measurement-id']);

        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('name="ga-id"', false);
    }

    public function test_the_tenant_dashboard_is_not_tracked_into_the_tenants_property(): void
    {
        $owner = User::factory()->create();
        $team = $this->createTeamFor($owner);
        $team->setSetting('google_analytics_id', self::TENANT_ID);

        $this->actingAs($owner)
            ->get(route('dashboard', ['current_team' => $team->slug]))
            ->assertOk()
            ->assertDontSee('name="ga-id"', false)
            ->assertDontSee('googletagmanager.com/gtag/js?id='.self::TENANT_ID, false)
            // The shared `auth.user` payload no longer carries `current_team.settings`,
            // so the ID is not even present as data on a page that does not use it.
            ->assertDontSee(self::TENANT_ID);
    }

    public function test_a_malformed_platform_id_is_reported_once_in_the_log(): void
    {
        config(['services.google.analytics_id' => 'GT-5V9RRFKD']);
        Cache::flush();
        Log::spy();

        $analytics = app(GoogleAnalytics::class);

        $this->assertNull($analytics->measurementId());
        $this->assertNull($analytics->measurementId());

        Log::shouldHaveReceived('warning')->once();
    }

    public function test_a_configured_platform_id_is_not_reported(): void
    {
        config(['services.google.analytics_id' => self::PLATFORM_ID]);
        Log::spy();

        $this->assertSame(self::PLATFORM_ID, app(GoogleAnalytics::class)->measurementId());

        Log::shouldNotHaveReceived('warning');
    }

    public function test_the_dashboard_points_the_owner_at_connecting_analytics(): void
    {
        $owner = User::factory()->create();
        $team = $this->createTeamFor($owner);

        $this->actingAs($owner)
            ->get(route('dashboard', ['current_team' => $team->slug]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('googleAnalytics.connected', false)
                ->where('googleAnalytics.canConfigure', true));

        $team->setSetting('google_analytics_id', self::TENANT_ID);

        $this->actingAs($owner)
            ->get(route('dashboard', ['current_team' => $team->slug]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('googleAnalytics.connected', true)
                ->where('googleAnalytics.canConfigure', true));
    }

    public function test_a_member_cannot_connect_analytics_from_the_dashboard(): void
    {
        $member = User::factory()->create();
        $team = $this->createTeamFor($member, TeamRole::Member);

        $this->actingAs($member)
            ->get(route('dashboard', ['current_team' => $team->slug]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('googleAnalytics.connected', false)
                ->where('googleAnalytics.canConfigure', false));
    }

    public function test_the_settings_page_exposes_the_stored_id_and_edit_flag(): void
    {
        $owner = User::factory()->create();
        $team = $this->createTeamFor($owner);
        $team->setSetting('google_analytics_id', self::TENANT_ID);

        $this->actingAs($owner)
            ->get(route('settings.index', ['current_team' => $team->slug]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('googleAnalyticsId', self::TENANT_ID)
                ->where('canUseGoogleAnalytics', true));
    }

    public function test_an_owner_can_save_a_measurement_id(): void
    {
        $owner = User::factory()->create();
        $team = $this->createTeamFor($owner);

        $this->actingAs($owner)
            ->put(route('settings.google-analytics', ['current_team' => $team->slug]), [
                'google_analytics_id' => '  g-tenant1234  ',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertSame(self::TENANT_ID, $team->refresh()->setting('google_analytics_id'));
    }

    public function test_an_owner_can_clear_the_measurement_id(): void
    {
        $owner = User::factory()->create();
        $team = $this->createTeamFor($owner);
        $team->setSetting('google_analytics_id', self::TENANT_ID);

        $this->actingAs($owner)
            ->put(route('settings.google-analytics', ['current_team' => $team->slug]), [
                'google_analytics_id' => '',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertNull($team->refresh()->setting('google_analytics_id'));
    }

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function wrongIds(): array
    {
        return [
            'google tag' => ['GT-5V9RRFKD', 'Google Tag'],
            'google ads' => ['AW-123456789', 'Google Ads'],
            'universal analytics' => ['UA-123456-1', 'Universal Analytics'],
            'unrecognised' => ['bukan-sebuah-id', 'G-XXXXXXXXXX'],
        ];
    }

    #[DataProvider('wrongIds')]
    public function test_a_wrong_id_format_is_rejected_with_a_guiding_message(string $value, string $expected): void
    {
        $owner = User::factory()->create();
        $team = $this->createTeamFor($owner);

        $this->actingAs($owner)
            ->put(route('settings.google-analytics', ['current_team' => $team->slug]), [
                'google_analytics_id' => $value,
            ])
            ->assertSessionHasErrors('google_analytics_id');

        $message = (string) session('errors')->first('google_analytics_id');

        $this->assertStringContainsString($expected, $message);
        $this->assertNull($team->refresh()->setting('google_analytics_id'));
    }

    public function test_a_plain_member_cannot_change_the_measurement_id(): void
    {
        $member = User::factory()->create();
        $team = $this->createTeamFor($member, TeamRole::Member);

        $this->actingAs($member)
            ->put(route('settings.google-analytics', ['current_team' => $team->slug]), [
                'google_analytics_id' => self::TENANT_ID,
            ])
            ->assertForbidden();

        $this->assertNull($team->refresh()->setting('google_analytics_id'));
    }

    public function test_a_tenant_without_the_feature_cannot_save_a_measurement_id(): void
    {
        $this->usePlanWithoutAnalytics();

        $owner = User::factory()->create();
        $team = $this->createTeamFor($owner);

        $this->actingAs($owner)
            ->put(route('settings.google-analytics', ['current_team' => $team->slug]), [
                'google_analytics_id' => self::TENANT_ID,
            ])
            ->assertForbidden();

        $this->assertNull($team->refresh()->setting('google_analytics_id'));
    }

    /**
     * Pin a plan without `google_analytics`. The shipped plans all include it, so
     * the gate has to be exercised with a plan the config does not ship yet.
     */
    private function usePlanWithoutAnalytics(): void
    {
        config(['plans.plans.tanpa_analytics' => [
            'name' => 'Tanpa Analytics',
            'features' => [Feature::CompanyProfile->value],
            'limits' => ['users' => 1],
        ]]);

        $this->usePlan('tanpa_analytics');
    }
}
