<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * One installation-wide setting (tugas 04 Des).
 *
 * Not tenant-owned on purpose: the landing page belongs to the platform, and a
 * `team_id` here would let one tenant rewrite the page every tenant sees.
 *
 * @property int $id
 * @property string $key
 * @property array<string, mixed>|null $value
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['key', 'value'])]
class PlatformSetting extends Model
{
    /**
     * Eloquent would pluralise the class name to `platform_settings`, which is
     * right; declared anyway so a rename cannot silently repoint it.
     *
     * @var string
     */
    protected $table = 'platform_settings';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'value' => 'array',
        ];
    }
}
