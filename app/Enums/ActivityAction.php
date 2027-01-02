<?php

namespace App\Enums;

/**
 * The kind of mutation an activity log entry recorded.
 *
 * `activity_logs.action` stores a dictionary key (e.g. "Added :entity") that the
 * Resource translates at render time, so a log line follows the reader's locale
 * (TBU D7). Rows written before the migration still hold an Indonesian sentence
 * ("Menambahkan proyek"); the Resource passes them through untouched, and the
 * legacy verbs below keep their badge colour working.
 *
 * This enum is the single source of truth for both directions: the observer
 * writes the template from it, and `ActivityLogResource` reads the kind back.
 */
enum ActivityAction: string
{
    case Created = 'created';
    case Updated = 'updated';
    case Deleted = 'deleted';

    /**
     * Verbs used by rows stored before TBU D7.
     *
     * @var array<string, self>
     */
    private const LEGACY_VERBS = [
        'Menambahkan' => self::Created,
        'Memperbarui' => self::Updated,
        'Menghapus' => self::Deleted,
    ];

    /**
     * Verb that opens the stored action template, e.g. "Added :entity".
     */
    public function verb(): string
    {
        return match ($this) {
            self::Created => 'Added',
            self::Updated => 'Updated',
            self::Deleted => 'Deleted',
        };
    }

    /**
     * State word used by the stored detail template, e.g. ":entity deleted: X".
     */
    public function state(): string
    {
        return match ($this) {
            self::Created => 'created',
            self::Updated => 'updated',
            self::Deleted => 'deleted',
        };
    }

    /**
     * Recover the action from the stored template's leading verb, or from the
     * Indonesian verb of a row written before the migration.
     */
    public static function fromActionString(string $action): ?self
    {
        foreach (self::cases() as $case) {
            if (str_starts_with($action, $case->verb())) {
                return $case;
            }
        }

        foreach (self::LEGACY_VERBS as $verb => $case) {
            if (str_starts_with($action, $verb)) {
                return $case;
            }
        }

        return null;
    }
}
