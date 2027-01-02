<?php

namespace Tests\Feature;

use App\Models\CompanyProfile;
use App\Models\Lead;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * Smoke test for the Basic plan's full self-service journey.
 *
 * An onboarding that creates a tenant is not "working" until the tenant can fill
 * its profile, choose a public template, open the public page, and receive a
 * contact message — all on the Basic trial the registration hands out.
 */
class BasicPlanJourneyTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_new_basic_tenant_can_complete_its_public_page_journey(): void
    {
        Notification::fake();

        $this->post(route('register.store'), [
            'name' => 'Pemilik Basic',
            'email' => 'basic@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'team_name' => 'Usaha Basic',
        ])->assertRedirect(route('dashboard'));

        /** @var User $user */
        $user = User::query()->where('email', 'basic@example.com')->firstOrFail();
        $user->forceFill(['email_verified_at' => now()])->save();

        $team = $user->currentTeam;
        $this->assertNotNull($team);

        $this->actingAs($user)
            ->put(route('company-profile.update', ['current_team' => $team->slug]), [
                'company_name' => 'Usaha Basic',
                'description' => 'Toko kopi lokal',
                'about' => 'Kami menyediakan kopi pilihan.',
                'services' => [
                    ['id' => 'srv-1', 'name' => 'Kopi Segar', 'desc' => 'Roasting harian', 'icon' => 'code'],
                ],
                'products' => [
                    ['id' => 'prod-1', 'name' => 'Kopi Arabika', 'desc' => '250 gram'],
                ],
                'contact' => 'Pemilik Basic',
                'email' => 'basic@example.com',
                'phone' => '+62 812-0000-0000',
                'address' => 'Jl. Contoh No. 1',
                'social_links' => [
                    'website' => 'https://example.com',
                    'instagram' => 'https://instagram.com/contoh',
                    'linkedin' => 'https://linkedin.com/company/contoh',
                    'github' => 'https://github.com/contoh',
                ],
                'faq' => [
                    ['question' => 'Jam buka?', 'answer' => '08.00-20.00.'],
                ],
            ])
            ->assertSessionDoesntHaveErrors();

        $this->actingAs($user)
            ->put(route('settings.public-template', ['current_team' => $team->slug]), [
                'template' => 'netral',
            ])
            ->assertRedirect();

        $this->actingAs($user)
            ->get(route('dashboard', ['current_team' => $team->slug]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/dashboard/Index')
                ->where('onboarding.profileReady', true)
                ->where('onboarding.templateLabel', 'Neutral'),
            );

        $this->get(route('public.company-profile', ['team' => $team->slug]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('public/company-profile')
                ->where('template', 'netral')
                ->where('profile.companyName', 'Usaha Basic')
                ->has('portfolio', 0),
            );

        $this->post(route('public.contact.store', ['team' => $team->slug]), [
            'name' => 'Pengunjung',
            'contact' => 'pengunjung@example.com',
            'message' => 'Apakah buka besok?',
        ])->assertRedirect();

        // Basic has no lead_management: the message is emailed, not filed as a lead.
        $this->assertSame(0, Lead::withoutTeamScope()->where('team_id', $team->id)->count());
        $this->assertNotNull(CompanyProfile::withoutTeamScope()->where('team_id', $team->id)->first());
    }
}
