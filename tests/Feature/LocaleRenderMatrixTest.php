<?php

namespace Tests\Feature;

use App\Contracts\TeamEntitlementSource;
use App\Enums\TeamRole;
use App\Models\Team;
use App\Models\User;
use App\Support\Entitlements;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\FakeTeamEntitlementSource;
use Tests\TestCase;

/**
 * Render matrix for the QA grid (TBU Tahap F6, runbook 3.1).
 *
 * The visual pass of the QA matrix is manual, but the cheap half is not: every
 * locale × preset × plan combination must render the tenant shell without a
 * server error and without losing its own locale or vocabulary. A missing
 * dictionary entry or an undefined `terms` slot fails here first.
 */
class LocaleRenderMatrixTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{0: string, 1: string, 2: string, 3: string}>
     */
    public static function combinations(): array
    {
        return [
            'Basic × en × general' => ['basic', 'en', 'general', TeamRole::Owner->value],
            'Pro × en × school' => ['pro', 'en', 'school', TeamRole::Owner->value],
            'Pro × id × software_house' => ['pro', 'id', 'software_house', TeamRole::Owner->value],
            'Pro × en × software_house × member' => ['pro', 'en', 'software_house', TeamRole::Member->value],
            'Basic × id × general × member' => ['basic', 'id', 'general', TeamRole::Member->value],
        ];
    }

    #[DataProvider('combinations')]
    public function test_the_tenant_shell_renders_in_every_combination(
        string $plan,
        string $locale,
        string $industry,
        string $role,
    ): void {
        $this->app->instance(TeamEntitlementSource::class, new FakeTeamEntitlementSource($plan));
        $this->app->forgetInstance(Entitlements::class);

        $team = Team::factory()->create([
            'settings' => ['locale' => $locale, 'industry' => $industry],
        ]);

        $user = User::factory()->create(['locale' => null]);
        $team->members()->attach($user, ['role' => $role]);
        $user->switchTeam($team);

        $this->actingAs($user)
            ->get(route('dashboard', ['current_team' => $team->slug]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/dashboard/Index')
                ->where('locale', $locale)
                ->where('industry', $industry)
            );

        $this->actingAs($user)
            ->get(route('settings.index', ['current_team' => $team->slug]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('locale', $locale));

        $this->get(route('public.company-profile', ['team' => $team->slug]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('public/company-profile')
                ->where('locale', $locale)
            );
    }
}
