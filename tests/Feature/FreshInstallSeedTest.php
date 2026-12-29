<?php

namespace Tests\Feature;

use App\Models\Plan;
use App\Models\Team;
use App\Models\User;
use App\Support\PlatformLanding;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * A fresh clone must become usable with one command: `php artisan migrate --seed`.
 *
 * This runs the whole {@see DatabaseSeeder} chain on an empty
 * schema, so a seeder that only works on a partially populated database is caught
 * here instead of on a teammate's machine.
 */
class FreshInstallSeedTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_full_seeder_builds_a_working_fresh_installation(): void
    {
        $this->seed();

        $this->assertSame('alfatech', Team::query()->sole()->slug);
        $this->assertSame(7, User::query()->count());
        $this->assertSame(1, User::query()->where('is_platform_admin', true)->count());
        $this->assertDatabaseHas('users', [
            'email' => 'operator@alfatech.id',
            'is_platform_admin' => true,
            'current_team_id' => null,
        ]);
        $this->assertDatabaseHas('users', [
            'email' => 'digitalalfatech@gmail.com',
            'is_platform_admin' => false,
        ]);
        $this->assertSame(3, Plan::query()->count());
        $this->assertDatabaseHas('platform_settings', ['key' => PlatformLanding::KEY]);
    }
}
