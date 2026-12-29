<?php

namespace Tests\Feature\Domain;

use App\Enums\Feature;
use App\Models\PortfolioItem;
use App\Support\TenantStorage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class PortfolioItemTest extends DomainTestCase
{
    public function test_owner_can_create_a_portfolio_item(): void
    {
        $this->actingAs($this->owner)
            ->post($this->teamRoute('portfolio.store'), $this->payload())
            ->assertRedirect();

        $this->assertDatabaseHas('portfolio_items', [
            'team_id' => $this->team->id,
            'title' => 'Portfolio Baru',
            'featured' => true,
            'published' => true,
        ]);
    }

    public function test_owner_can_update_a_portfolio_item(): void
    {
        $item = PortfolioItem::factory()->create(['team_id' => $this->team->id]);

        $this->actingAs($this->owner)
            ->put($this->teamRoute('portfolio.update', ['portfolioItem' => $item->id]), $this->payload(['published' => false]))
            ->assertRedirect();

        $this->assertFalse($item->fresh()?->published);
    }

    public function test_owner_can_delete_a_portfolio_item(): void
    {
        $item = PortfolioItem::factory()->create(['team_id' => $this->team->id]);

        $this->actingAs($this->owner)
            ->delete($this->teamRoute('portfolio.destroy', ['portfolioItem' => $item->id]))
            ->assertRedirect();

        $this->assertDatabaseMissing('portfolio_items', ['id' => $item->id]);
    }

    public function test_technologies_are_stored_as_an_array(): void
    {
        $this->actingAs($this->owner)
            ->post($this->teamRoute('portfolio.store'), $this->payload(['technologies' => ['Vue.js', 'Laravel']]))
            ->assertSessionDoesntHaveErrors();

        $item = PortfolioItem::query()->where('team_id', $this->team->id)->firstOrFail();

        $this->assertSame(['Vue.js', 'Laravel'], $item->technologies);
    }

    public function test_title_is_required(): void
    {
        $this->actingAs($this->owner)
            ->post($this->teamRoute('portfolio.store'), $this->payload(['title' => '']))
            ->assertSessionHasErrors('title');
    }

    public function test_links_must_use_http_or_https(): void
    {
        foreach (['image_url', 'project_url'] as $field) {
            $this->actingAs($this->owner)
                ->post($this->teamRoute('portfolio.store'), $this->payload([$field => 'javascript:alert(1)']))
                ->assertSessionHasErrors($field);
        }

        $this->actingAs($this->owner)
            ->post($this->teamRoute('portfolio.store'), $this->payload([
                'image_url' => 'https://example.com/image.jpg',
                'project_url' => 'https://example.com/case-study',
            ]))
            ->assertSessionDoesntHaveErrors(['image_url', 'project_url']);
    }

    public function test_owner_can_upload_a_portfolio_image_and_it_is_served_publicly(): void
    {
        Storage::fake(TenantStorage::DISK);

        $this->actingAs($this->owner)
            ->post($this->teamRoute('portfolio.store'), $this->payload([
                'image' => UploadedFile::fake()->image('hero.jpg', 800, 600),
            ]))
            ->assertSessionDoesntHaveErrors();

        $item = PortfolioItem::query()->where('team_id', $this->team->id)->firstOrFail();
        $filename = basename((string) parse_url((string) $item->image_url, PHP_URL_PATH));

        $this->assertStringContainsString("/media/tenants/{$this->team->id}/portfolio/{$filename}", (string) $item->image_url);
        Storage::disk(TenantStorage::DISK)->assertExists("tenants/{$this->team->id}/portfolio/{$filename}");

        $response = $this->get(route('public.tenant-media', [
            'teamId' => $this->team->id,
            'file' => $filename,
        ]));

        $response->assertOk();
        $this->assertStringStartsWith('image/', (string) $response->headers->get('Content-Type'));
    }

    public function test_uploaded_image_must_be_an_allowed_image_type_and_size(): void
    {
        Storage::fake(TenantStorage::DISK);

        $this->actingAs($this->owner)
            ->post($this->teamRoute('portfolio.store'), $this->payload([
                'image' => UploadedFile::fake()->create('script.php', 1, 'application/x-httpd-php'),
            ]))
            ->assertSessionHasErrors('image');

        $this->actingAs($this->owner)
            ->post($this->teamRoute('portfolio.store'), $this->payload([
                'image' => UploadedFile::fake()->image('huge.jpg')->size(3000),
            ]))
            ->assertSessionHasErrors('image');

        $this->assertDatabaseCount('portfolio_items', 0);
    }

    public function test_replacing_or_deleting_a_portfolio_removes_the_old_uploaded_file(): void
    {
        Storage::fake(TenantStorage::DISK);

        $this->actingAs($this->owner)
            ->post($this->teamRoute('portfolio.store'), $this->payload([
                'image' => UploadedFile::fake()->image('first.jpg'),
            ]))
            ->assertSessionDoesntHaveErrors();

        $item = PortfolioItem::query()->where('team_id', $this->team->id)->firstOrFail();
        $firstFile = basename((string) parse_url((string) $item->image_url, PHP_URL_PATH));

        $this->actingAs($this->owner)
            ->post($this->teamRoute('portfolio.update', ['portfolioItem' => $item->id]), $this->payload([
                '_method' => 'put',
                'image' => UploadedFile::fake()->image('second.png'),
            ]))
            ->assertRedirect();

        $item->refresh();
        $secondFile = basename((string) parse_url((string) $item->image_url, PHP_URL_PATH));

        Storage::disk(TenantStorage::DISK)->assertMissing("tenants/{$this->team->id}/portfolio/{$firstFile}");
        Storage::disk(TenantStorage::DISK)->assertExists("tenants/{$this->team->id}/portfolio/{$secondFile}");

        $this->actingAs($this->owner)
            ->delete($this->teamRoute('portfolio.destroy', ['portfolioItem' => $item->id]))
            ->assertRedirect();

        Storage::disk(TenantStorage::DISK)->assertMissing("tenants/{$this->team->id}/portfolio/{$secondFile}");
    }

    public function test_upload_requires_the_file_upload_feature(): void
    {
        Storage::fake(TenantStorage::DISK);

        config([
            'plans.plans.pro.features' => array_values(array_diff(
                config('plans.plans.pro.features'),
                [Feature::FileUpload->value],
            )),
        ]);

        $this->actingAs($this->owner)
            ->post($this->teamRoute('portfolio.store'), $this->payload([
                'image' => UploadedFile::fake()->image('hero.jpg'),
            ]))
            ->assertForbidden();

        $this->assertDatabaseCount('portfolio_items', 0);

        // The external URL path still works without the upload entitlement.
        $this->actingAs($this->owner)
            ->post($this->teamRoute('portfolio.store'), $this->payload())
            ->assertSessionDoesntHaveErrors();
    }

    public function test_hidden_tenant_media_is_not_served(): void
    {
        Storage::fake(TenantStorage::DISK);

        $this->actingAs($this->owner)
            ->post($this->teamRoute('portfolio.store'), $this->payload([
                'image' => UploadedFile::fake()->image('hero.jpg'),
            ]))
            ->assertSessionDoesntHaveErrors();

        $item = PortfolioItem::query()->where('team_id', $this->team->id)->firstOrFail();
        $filename = basename((string) parse_url((string) $item->image_url, PHP_URL_PATH));
        $url = route('public.tenant-media', ['teamId' => $this->team->id, 'file' => $filename]);

        $this->get($url)->assertOk();

        $this->team->update(['public_page_enabled' => false]);

        $this->get($url)->assertNotFound();
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return [
            'title' => 'Portfolio Baru',
            'client' => 'PT Klien',
            'category' => 'Web & E-Commerce',
            'description' => 'Deskripsi portfolio',
            'technologies' => ['Vue.js'],
            'image_url' => 'https://example.com/image.jpg',
            'project_url' => 'https://example.com',
            'completion_date' => '2025-01-10',
            'featured' => true,
            'published' => true,
            ...$overrides,
        ];
    }
}
