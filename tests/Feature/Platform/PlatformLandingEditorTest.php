<?php

namespace Tests\Feature\Platform;

use App\Enums\PlatformAuditAction;
use App\Models\PlatformAuditLog;
use App\Models\PlatformSetting;
use App\Models\User;
use App\Support\PlatformLanding;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * The landing editor in the SaaS dashboard (tugas 04 Des): operator-only, guided
 * sections, and every save leaves an audit trail.
 */
class PlatformLandingEditorTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_and_tenant_users_cannot_open_the_editor(): void
    {
        $this->get(route('platform.landing.edit'))->assertRedirect(route('login'));

        $tenantUser = User::factory()->create();

        $this->actingAs($tenantUser)
            ->get(route('platform.landing.edit'))
            ->assertForbidden();
    }

    public function test_an_operator_sees_the_current_page_and_icon_choices(): void
    {
        $this->actingAs($this->operator())
            ->get(route('platform.landing.edit'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('platform/landing/Edit')
                ->where('landing.en.brand.name', 'Alfatech Office')
                ->where('landing.id.brand.name', 'Alfatech Office')
                ->where('locales', PlatformLanding::LOCALES)
                ->has('icons', count(PlatformLanding::ICONS))
                ->where('previewUrl', route('home')),
            );
    }

    public function test_saving_persists_the_page_and_records_an_audit_entry(): void
    {
        $payload = ['locale' => 'en'] + PlatformLanding::DEFAULTS['en'];
        $payload['hero']['title'] = 'Judul baru dari operator';

        $this->actingAs($this->operator())
            ->put(route('platform.landing.update'), $payload)
            ->assertRedirect(route('platform.landing.edit'));

        $this->assertDatabaseHas('platform_settings', ['key' => PlatformLanding::KEY]);
        $this->assertSame(
            'Judul baru dari operator',
            PlatformSetting::query()->where('key', PlatformLanding::KEY)->sole()->value['en']['hero']['title'],
        );

        $entry = PlatformAuditLog::query()->sole();

        $this->assertSame(PlatformAuditAction::LandingUpdated, $entry->action);
        $this->assertSame((new PlatformSetting)->getMorphClass(), $entry->target_type);
    }

    public function test_validation_rejects_an_unknown_icon_and_missing_hero_title(): void
    {
        $payload = ['locale' => 'en'] + PlatformLanding::DEFAULTS['en'];
        $payload['features'][0]['icon'] = 'tidak-ada';
        unset($payload['hero']['title']);

        $this->actingAs($this->operator())
            ->put(route('platform.landing.update'), $payload)
            ->assertSessionHasErrors(['features.0.icon', 'hero.title']);

        $this->assertDatabaseCount('platform_settings', 0);
    }

    private function operator(): User
    {
        return User::factory()->create(['is_platform_admin' => true]);
    }
}
