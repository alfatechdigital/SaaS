<?php

namespace Tests\Feature\Public;

use App\Models\CompanyProfile;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Feature\Domain\DomainTestCase;

/**
 * The public page renders in the tenant's language only, and the SEO metadata
 * follows it (TBU Tahap E1/E8, spec 5.13).
 */
class PublicPageLocaleTest extends DomainTestCase
{
    private function publicRoute(): string
    {
        return route('public.company-profile', ['team' => $this->team->slug]);
    }

    public function test_the_language_tag_follows_the_tenant_language(): void
    {
        CompanyProfile::factory()->create(['team_id' => $this->team->id, 'company_name' => 'Toko Contoh']);

        $this->team->setSetting('locale', 'id');

        $this->get($this->publicRoute())
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('locale', 'id')
                ->where('meta.og.locale', 'id_ID')
                ->where('meta.jsonLd.inLanguage', 'id'));
    }

    public function test_an_english_tenant_gets_the_english_language_tags(): void
    {
        $this->team->setSetting('locale', 'en');

        $this->get($this->publicRoute())
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('locale', 'en')
                ->where('meta.og.locale', 'en_US')
                ->where('meta.jsonLd.inLanguage', 'en'));
    }

    public function test_a_guest_language_cookie_never_changes_the_public_page(): void
    {
        $this->team->setSetting('locale', 'id');

        $this->withUnencryptedCookie('locale', 'en')
            ->get($this->publicRoute())
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('locale', 'id')
                ->where('meta.og.locale', 'id_ID'));
    }
}
