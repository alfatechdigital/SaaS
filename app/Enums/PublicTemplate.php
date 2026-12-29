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
            self::Klasik => 'Klasik',
            self::Modern => 'Modern',
            self::Editorial => 'Editorial',
            self::Netral => 'Netral',
        };
    }

    /**
     * A one-line description shown in the tenant's picker.
     */
    public function description(): string
    {
        return match ($this) {
            self::Klasik => 'Header gelap, bagian lengkap, cocok untuk profil perusahaan.',
            self::Modern => 'Bersih dan lapang dengan aksen tegas, fokus pada isi.',
            self::Editorial => 'Banyak teks dan gambar, seperti majalah profil.',
            self::Netral => 'Tata letak netral dan serbaguna untuk berbagai jenis usaha atau organisasi.',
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
