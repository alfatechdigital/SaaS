<?php

namespace Tests\Feature\Locale;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * Locale and display preferences reach the frontend as props (ADR-18, TBU A6).
 *
 * The values must come from the server so SSR and the browser agree, and the
 * tenant preference payload must stay narrow — `current_team.settings` is never
 * shipped (it also holds the Google Analytics id).
 */
class LocaleSharedPropsTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_guest_receives_the_effective_locale_and_options_but_no_preferences(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('locale', 'en')
                ->where('locales', [
                    ['value' => 'en', 'label' => 'English'],
                    ['value' => 'id', 'label' => 'Bahasa Indonesia'],
                ])
                ->where('prefs', null));
    }

    public function test_a_member_receives_locale_options_and_tenant_preferences(): void
    {
        $user = User::factory()->create(['locale' => 'id']);
        $team = $this->createTeamFor($user, attributes: [
            'settings' => ['locale' => 'en', 'timezone' => 'Asia/Makassar'],
        ]);

        $this->actingAs($user)
            ->get(route('dashboard', ['current_team' => $team->slug]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('locale', 'id')
                ->where('locales', [
                    ['value' => 'en', 'label' => 'English'],
                    ['value' => 'id', 'label' => 'Bahasa Indonesia'],
                ])
                ->where('prefs', [
                    'locale' => 'en',
                    'currency' => 'IDR',
                    'timezone' => 'Asia/Makassar',
                ]));
    }
}
