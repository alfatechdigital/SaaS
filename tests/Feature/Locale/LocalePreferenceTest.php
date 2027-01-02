<?php

namespace Tests\Feature\Locale;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The three write paths for a language choice (ADR-18, TBU B4/B7):
 * a user's own override, the tenant default, and the guest cookie.
 */
class LocalePreferenceTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_user_can_set_their_own_language(): void
    {
        $user = User::factory()->create();
        $this->createTeamFor($user);

        $this->actingAs($user)
            ->patch(route('profile.locale.update'), ['locale' => 'id'])
            ->assertRedirect();

        $this->assertSame('id', $user->fresh()?->locale);
    }

    public function test_a_user_can_clear_the_override_to_follow_the_tenant(): void
    {
        $user = User::factory()->create(['locale' => 'id']);
        $this->createTeamFor($user);

        $this->actingAs($user)
            ->patch(route('profile.locale.update'), ['locale' => null])
            ->assertRedirect();

        $this->assertNull($user->fresh()?->locale);
    }

    public function test_an_unknown_language_is_rejected(): void
    {
        $user = User::factory()->create();
        $this->createTeamFor($user);

        $this->actingAs($user)
            ->patch(route('profile.locale.update'), ['locale' => 'xx'])
            ->assertSessionHasErrors('locale');

        $this->assertNull($user->fresh()?->locale);
    }

    public function test_guests_cannot_change_an_account_preference(): void
    {
        $this->patch(route('profile.locale.update'), ['locale' => 'id'])
            ->assertRedirect(route('login'));
    }

    public function test_a_guest_cookie_can_be_set_without_an_account(): void
    {
        // The cookie is exempt from encryption (bootstrap/app.php), so the test
        // asserts the raw value.
        $this->post(route('locale.update'), ['locale' => 'id'])
            ->assertCookie('locale', 'id', false);

        $this->assertSame(0, User::query()->count());
    }

    public function test_an_unknown_guest_language_is_rejected(): void
    {
        $this->post(route('locale.update'), ['locale' => 'xx'])
            ->assertSessionHasErrors('locale');
    }
}
