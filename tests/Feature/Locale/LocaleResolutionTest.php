<?php

namespace Tests\Feature\Locale;

use App\Models\CompanyProfile;
use App\Models\Team;
use App\Models\User;
use App\Support\Locale;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Locale resolution and the middleware that applies it (ADR-18, TBU A2/A4/A10).
 *
 * @see \docs\implementation\tenant-backend-generalisasi.md §5.2, §5.15
 */
class LocaleResolutionTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_default_locale_is_english_when_nothing_is_decided(): void
    {
        $this->get(route('home'))->assertOk();

        $this->assertSame('en', app()->getLocale());
        $this->assertSame('en', Locale::default());
    }

    public function test_the_tenant_default_is_used_on_its_public_page(): void
    {
        $team = Team::factory()->create(['settings' => ['locale' => 'id']]);
        CompanyProfile::factory()->create(['team_id' => $team->id]);

        $this->get(route('public.company-profile', ['team' => $team->slug]))->assertOk();

        $this->assertSame('id', app()->getLocale());
        $this->assertSame('id', Carbon::getLocale());
    }

    public function test_a_user_override_wins_over_the_tenant_default(): void
    {
        $user = User::factory()->create(['locale' => 'id']);
        $team = $this->createTeamFor($user, attributes: ['settings' => ['locale' => 'en']]);

        $this->actingAs($user)
            ->get(route('dashboard', ['current_team' => $team->slug]))
            ->assertOk();

        $this->assertSame('id', app()->getLocale());
    }

    public function test_a_tenant_default_applies_when_the_user_has_no_override(): void
    {
        $user = User::factory()->create();
        $team = $this->createTeamFor($user, attributes: ['settings' => ['locale' => 'id']]);

        $this->actingAs($user)
            ->get(route('dashboard', ['current_team' => $team->slug]))
            ->assertOk();

        $this->assertSame('id', app()->getLocale());
    }

    public function test_a_guest_cookie_decides_when_there_is_no_tenant(): void
    {
        // `locale` is exempt from cookie encryption (bootstrap/app.php), exactly
        // like the theme preference, so the test sends it unencrypted too.
        $this->withUnencryptedCookie('locale', 'id')
            ->get(route('home'))
            ->assertOk();

        $this->assertSame('id', app()->getLocale());
    }

    public function test_a_guest_cookie_never_overrides_the_tenant_language(): void
    {
        $team = Team::factory()->create(['settings' => ['locale' => 'en']]);
        CompanyProfile::factory()->create(['team_id' => $team->id]);

        $this->withUnencryptedCookie('locale', 'id')
            ->get(route('public.company-profile', ['team' => $team->slug]))
            ->assertOk();

        $this->assertSame('en', app()->getLocale());
    }

    public function test_unknown_values_fall_back_to_the_default(): void
    {
        $user = User::factory()->create(['locale' => 'xx']);
        $team = $this->createTeamFor($user, attributes: ['settings' => ['locale' => 'fr']]);

        $this->actingAs($user)
            ->get(route('dashboard', ['current_team' => $team->slug]))
            ->assertOk();

        $this->assertSame('en', app()->getLocale());
    }

    public function test_the_release_switch_limits_the_allowed_locales(): void
    {
        config(['tenancy.locales' => ['id']]);

        $user = User::factory()->create(['locale' => 'en']);
        $team = $this->createTeamFor($user, attributes: ['settings' => ['locale' => 'en']]);

        $this->assertFalse(Locale::isAllowed('en'));
        $this->assertSame('id', Locale::default());
        $this->assertSame(['id'], Locale::allowed());

        $this->actingAs($user)
            ->get(route('dashboard', ['current_team' => $team->slug]))
            ->assertOk();

        $this->assertSame('id', app()->getLocale());
    }

    public function test_allowed_locales_are_normalised_from_config(): void
    {
        config(['tenancy.locales' => ' EN , id ,, en ']);

        $this->assertSame(['en', 'id'], Locale::allowed());
    }

    public function test_a_user_preferred_locale_ignores_unknown_values(): void
    {
        $this->assertNull(User::factory()->make(['locale' => null])->preferredLocale());
        $this->assertNull(User::factory()->make(['locale' => 'xx'])->preferredLocale());
        $this->assertSame('id', User::factory()->make(['locale' => 'id'])->preferredLocale());
    }
}
