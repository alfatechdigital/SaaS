<?php

namespace Tests\Feature;

use App\Models\Team;
use App\Models\User;
use App\Notifications\Teams\ContactMessageReceived;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * Smoke test of the bilingual Basic journey (TBU Tahap F2, Fase F).
 *
 * A visitor who registers from an Indonesian page must land in an Indonesian
 * dashboard, publish an Indonesian public page, and trigger an Indonesian email
 * to the owner — the language has to follow the person through every step, not
 * just the first screen.
 */
class BilingualBasicJourneyTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_indonesian_signup_stays_indonesian_through_publish_and_email(): void
    {
        Notification::fake();

        $this->withUnencryptedCookie('locale', 'id')
            ->post(route('register.store'), [
                'name' => 'Pemilik Toko',
                'email' => 'toko@example.com',
                'password' => 'password',
                'password_confirmation' => 'password',
                'team_name' => 'Toko Contoh',
                'industry' => 'retail_umkm',
            ])
            ->assertRedirect(route('dashboard'));

        /** @var User $user */
        $user = User::query()->where('email', 'toko@example.com')->firstOrFail();
        $user->forceFill(['email_verified_at' => now()])->save();

        $team = $user->currentTeam;
        $this->assertNotNull($team);

        // The language seen at signup becomes the tenant language, and the chosen
        // business type becomes the vocabulary.
        $this->assertSame('id', $team->setting('locale'));
        $this->assertSame('retail_umkm', $team->setting('industry'));

        $this->actingAs($user)
            ->get(route('dashboard', ['current_team' => $team->slug]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('locale', 'id'));

        $this->actingAs($user)
            ->put(route('company-profile.update', ['current_team' => $team->slug]), [
                'company_name' => 'Toko Contoh',
                'description' => 'Toko kelontong harian',
                'about' => 'Melayani warga sekitar.',
                'contact' => 'Pemilik Toko',
                'email' => 'toko@example.com',
                'phone' => '+62 812-0000-0000',
                'address' => 'Jl. Contoh No. 1',
                'services' => [],
                'products' => [],
                'social_links' => [],
                'faq' => [],
            ])
            ->assertSessionDoesntHaveErrors();

        $this->get(route('public.company-profile', ['team' => $team->slug]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('public/company-profile')
                ->where('locale', 'id')
                ->where('meta.og.locale', 'id_ID')
                ->where('meta.jsonLd.inLanguage', 'id'));

        $this->post(route('public.contact.store', ['team' => $team->slug]), [
            'name' => 'Pengunjung',
            'contact' => 'pengunjung@example.com',
            'message' => 'Buka sampai jam berapa?',
        ])->assertRedirect();

        Notification::assertSentTo($user, ContactMessageReceived::class, function (ContactMessageReceived $notification) use ($user): bool {
            $this->app->setLocale('id');

            return str_contains((string) $notification->toMail($user)->subject, 'Pesan kontak baru');
        });
    }

    public function test_an_english_signup_gets_the_general_vocabulary(): void
    {
        Notification::fake();

        $this->withUnencryptedCookie('locale', 'en')
            ->post(route('register.store'), [
                'name' => 'Shop Owner',
                'email' => 'shop@example.com',
                'password' => 'password',
                'password_confirmation' => 'password',
                'team_name' => 'Example Shop',
            ])
            ->assertRedirect(route('dashboard'));

        /** @var User $user */
        $user = User::query()->where('email', 'shop@example.com')->firstOrFail();

        /** @var Team $team */
        $team = $user->currentTeam;

        $this->assertSame('en', $team->setting('locale'));
        $this->assertSame('general', $team->setting('industry'));

        $this->actingAs($user)
            ->get(route('public.company-profile', ['team' => $team->slug]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('locale', 'en')
                ->where('meta.og.locale', 'en_US'));
    }
}
