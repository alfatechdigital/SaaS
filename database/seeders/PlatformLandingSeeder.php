<?php

namespace Database\Seeders;

use App\Models\PlatformSetting;
use App\Support\PlatformLanding;
use Illuminate\Database\Seeder;

/**
 * Puts the landing page's defaults into `platform_settings` (tugas 04 Des).
 *
 * The page already falls back to {@see PlatformLanding::DEFAULTS}, so an empty
 * database still renders. Seeding makes the row exist and editable from the SaaS
 * dashboard right after a clone.
 *
 * Idempotent and **non-destructive**: an existing row is never touched, because it
 * may contain an operator's edits. Running it again is how a fresh environment
 * gets the row without wiping a live installation's copy.
 */
class PlatformLandingSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        PlatformSetting::query()->firstOrCreate(
            ['key' => PlatformLanding::KEY],
            ['value' => PlatformLanding::DEFAULTS],
        );
    }
}
