<?php

namespace App\Enums;

/**
 * Visual templates a tenant may choose for its public page (tugas 05 Des).
 *
 * Deliberately universal: the names describe presentation, not industry. A
 * school, a software house, and a shop all read the same profile/portfolio data;
 * only the layout changes.
 */
enum PublicTemplate: string
{
    case Klasik = 'klasik';
    case Modern = 'modern';
    case Editorial = 'editorial';
    case Netral = 'netral';

    /**
     * Get the display label.
     */
    public function label(): string
    {
        return match ($this) {
            self::Klasik => __('Classic'),
            self::Modern => __('Modern'),
            self::Editorial => __('Editorial'),
            self::Netral => __('Neutral'),
        };
    }

    /**
     * A one-line description shown in the tenant's picker.
     */
    public function description(): string
    {
        return match ($this) {
            self::Klasik => __('Dark header, complete sections, fits a company profile.'),
            self::Modern => __('Clean and airy with bold accents, focused on the content.'),
            self::Editorial => __('Lots of text and images, like a profile magazine.'),
            self::Netral => __('A neutral, versatile layout for any kind of business or organisation.'),
        };
    }

    /**
     * Templates that are actually built and selectable today.
     *
     * Kept separate from the cases so a template can be staged without offering a
     * choice that would render something else.
     *
     * @return array<int, self>
     */
    public static function available(): array
    {
        return [self::Klasik, self::Modern, self::Editorial, self::Netral];
    }
}
