<?php

namespace Tests\Feature\Platform;

use App\Models\PlatformSetting;
use App\Support\PlatformLanding;
use Database\Seeders\PlatformLandingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The landing seeder must make a fresh clone editable without ever overwriting an
 * operator's copy.
 */
class PlatformLandingSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_seeds_the_default_landing_row(): void
    {
        $this->seed(PlatformLandingSeeder::class);

        $row = PlatformSetting::query()->where('key', PlatformLanding::KEY)->sole();

        $this->assertSame('Alfatech Office', $row->value['id']['brand']['name']);
        $this->assertSame('Alfatech Office', $row->value['en']['brand']['name']);
        $this->assertCount(6, $row->value['id']['features']);
    }

    public function test_it_does_not_overwrite_operator_edits(): void
    {
        app(PlatformLanding::class)->save('id', [
            'brand' => ['name' => 'Nama Operator', 'tagline' => 'Tagline operator'],
        ]);

        $this->seed(PlatformLandingSeeder::class);

        $row = PlatformSetting::query()->where('key', PlatformLanding::KEY)->sole();

        $this->assertSame('Nama Operator', $row->value['id']['brand']['name']);
    }
}
