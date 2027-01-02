<?php

namespace Tests\Feature\Platform;

use App\Models\PlatformSetting;
use App\Support\PlatformLanding;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * The landing page is written once per language (TBU Tahap E5, spec 5.9): an
 * English save never overwrites the Indonesian copy, the public page picks the
 * language of the visit, and a row written before the split is read as `id`.
 */
class PlatformLandingLocaleTest extends TestCase
{
    use RefreshDatabase;

    public function test_saving_one_language_leaves_the_other_alone(): void
    {
        $landing = app(PlatformLanding::class);

        $landing->save('en', ['hero' => ['title' => 'English headline']] + PlatformLanding::DEFAULTS['en']);
        $landing->save('id', ['hero' => ['title' => 'Judul Indonesia']] + PlatformLanding::DEFAULTS['id']);

        $stored = PlatformSetting::query()->where('key', PlatformLanding::KEY)->sole()->value;

        $this->assertSame('English headline', $stored['en']['hero']['title']);
        $this->assertSame('Judul Indonesia', $stored['id']['hero']['title']);
    }

    public function test_a_legacy_flat_row_is_read_as_indonesian(): void
    {
        PlatformSetting::query()->create([
            'key' => PlatformLanding::KEY,
            'value' => ['hero' => ['title' => 'Judul Lama']] + PlatformLanding::DEFAULTS['id'],
        ]);

        $landing = app(PlatformLanding::class);

        $this->assertSame('Judul Lama', $landing->present('id')['hero']['title']);
        // English has no copy of its own yet, so the visitor sees the default rather
        // than the Indonesian sentence.
        $this->assertSame(PlatformLanding::DEFAULTS['en']['hero']['title'], $landing->present('en')['hero']['title']);
    }

    public function test_the_public_page_follows_the_visit_language(): void
    {
        app(PlatformLanding::class)->save('id', ['hero' => ['title' => 'Judul Indonesia']] + PlatformLanding::DEFAULTS['id']);

        $this->withUnencryptedCookie('locale', 'id')
            ->get(route('home'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('landing.hero.title', 'Judul Indonesia'));

        $this->withUnencryptedCookie('locale', 'en')
            ->get(route('home'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('landing.hero.title', PlatformLanding::DEFAULTS['en']['hero']['title']));
    }
}
