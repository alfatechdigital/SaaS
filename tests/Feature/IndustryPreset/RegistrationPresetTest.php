<?php

namespace Tests\Feature\IndustryPreset;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * A new tenant starts with the language the visitor registered in and, when
 * chosen, the business type from the form (TBU C8, §5.12).
 */
class RegistrationPresetTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  array<string, string>  $overrides
     * @return array<string, string>
     */
    private function payload(array $overrides = []): array
    {
        return [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'team_name' => 'Example Company',
            ...$overrides,
        ];
    }

    public function test_registration_stores_the_chosen_business_type_and_page_language(): void
    {
        $this->withUnencryptedCookie('locale', 'id')
            ->post(route('register.store'), $this->payload(['industry' => 'school']))
            ->assertRedirect(route('dashboard'));

        $team = User::query()->where('email', 'test@example.com')->firstOrFail()->currentTeam;

        $this->assertSame('school', $team?->setting('industry'));
        $this->assertSame('id', $team?->setting('locale'));
    }

    public function test_registration_without_a_business_type_uses_the_default(): void
    {
        $this->post(route('register.store'), $this->payload())
            ->assertRedirect(route('dashboard'));

        $team = User::query()->where('email', 'test@example.com')->firstOrFail()->currentTeam;

        $this->assertSame('general', $team?->setting('industry'));
        $this->assertSame('en', $team?->setting('locale'));
    }

    public function test_an_unknown_business_type_is_rejected(): void
    {
        $this->post(route('register.store'), $this->payload(['industry' => 'unicorn']))
            ->assertSessionHasErrors('industry');

        $this->assertSame(0, User::query()->count());
    }
}
