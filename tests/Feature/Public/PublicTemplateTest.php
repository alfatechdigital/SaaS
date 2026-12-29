<?php

namespace Tests\Feature\Public;

use App\Models\Team;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * The public page's template is a presentation choice (tugas 05 Des): the same
 * controller, props, and SEO, with the chosen layout passed to the shell.
 */
class PublicTemplateTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_tenant_without_a_choice_gets_the_default_template(): void
    {
        $team = Team::factory()->create();

        $this->get(route('public.company-profile', ['team' => $team->slug]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('template', 'klasik')
                ->component('public/company-profile'),
            );
    }

    public function test_the_chosen_template_is_passed_to_the_page(): void
    {
        $team = Team::factory()->create();
        $team->setSetting('public_template', 'modern');

        $this->get(route('public.company-profile', ['team' => $team->slug]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('template', 'modern'));
    }

    public function test_the_editorial_template_is_passed_to_the_page(): void
    {
        $team = Team::factory()->create();
        $team->setSetting('public_template', 'editorial');

        $this->get(route('public.company-profile', ['team' => $team->slug]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('template', 'editorial'));
    }

    public function test_an_unknown_stored_value_falls_back_to_the_default(): void
    {
        $team = Team::factory()->create();
        $team->setSetting('public_template', 'tidak-ada');

        $this->get(route('public.company-profile', ['team' => $team->slug]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('template', 'klasik'));
    }

    public function test_the_netral_template_is_passed_to_the_page(): void
    {
        $team = Team::factory()->create();
        $team->setSetting('public_template', 'netral');

        $this->get(route('public.company-profile', ['team' => $team->slug]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('template', 'netral'));
    }
}
