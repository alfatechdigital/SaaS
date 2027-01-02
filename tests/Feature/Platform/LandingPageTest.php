<?php

namespace Tests\Feature\Platform;

use App\Models\Plan;
use App\Support\PlatformLanding;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * The public landing page (tugas 04 Des): public, data-driven, and honest about
 * prices — the page reads the same plan catalogue the invoice does.
 */
class LandingPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_landing_page_renders_with_default_content(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Welcome')
                ->where('landing.brand.name', 'Alfatech Office')
                ->where('trialDays', 30)
                ->has('plans', 3)
                ->has('landing.features', 6)
                ->has('landing.faq', 4),
            );
    }

    public function test_saved_copy_replaces_the_defaults(): void
    {
        app(PlatformLanding::class)->save('en', [
            'brand' => ['name' => 'Nama Baru', 'tagline' => 'Tagline baru'],
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('landing.brand.name', 'Nama Baru')
                ->where('landing.brand.tagline', 'Tagline baru')
                // Sections that were not saved still fall back to defaults.
                ->has('landing.features', 6),
            );
    }

    public function test_prices_come_from_the_plan_catalogue(): void
    {
        $this->seed(PlanSeeder::class);

        Plan::query()->where('code', 'plus')->update(['price_monthly' => 399000]);

        $this->get(route('home'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where(
                'plans',
                fn ($plans): bool => collect($plans)->firstWhere('code', 'plus')['priceMonthly'] === 399000,
            ));
    }

    public function test_plans_that_are_no_longer_for_sale_are_hidden(): void
    {
        $this->seed(PlanSeeder::class);

        Plan::query()->where('code', 'basic')->update(['is_active' => false]);

        $this->get(route('home'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('plans', 2)
                ->where(
                    'plans',
                    fn ($plans): bool => collect($plans)->pluck('code')->doesntContain('basic'),
                ),
            );
    }
}
