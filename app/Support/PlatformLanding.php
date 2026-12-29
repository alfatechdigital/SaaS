<?php

namespace App\Support;

use App\Models\PlatformSetting;

/**
 * The public landing page's copy, stored once per installation (tugas 04 Des).
 *
 * Defaults live in code so a fresh installation already has a complete page and
 * so a missing/corrupt row degrades to a working page instead of an empty one.
 * Stored sections replace defaults wholesale: a shorter feature list must not be
 * padded back to six by a merge.
 *
 * Prices are deliberately absent. The landing page reads them from the `plans`
 * table (falling back to `config/billing.php`), so the page can never advertise a
 * price that differs from the one a tenant is invoiced.
 */
final class PlatformLanding
{
    public const KEY = 'landing';

    /**
     * Icon names a feature card may use. The landing page maps them to components.
     *
     * @var array<int, string>
     */
    public const ICONS = ['layout', 'globe', 'users', 'sparkles', 'shield', 'chart', 'zap', 'message'];

    /**
     * @var array<string, mixed>
     */
    public const DEFAULTS = [
        'brand' => [
            'name' => 'Alfatech Office',
            'tagline' => 'Website profesional untuk bisnis, sekolah, dan komunitas',
        ],
        'hero' => [
            'badge' => 'Trial Basic 30 hari',
            'title' => 'Website profesional untuk bisnis, sekolah, dan komunitas',
            'subtitle' => 'Kelola profil, portofolio, dan kontak dalam satu dashboard. Mulai gratis, berlangganan saat sudah cocok.',
            'primary_cta' => 'Coba gratis 30 hari',
            'secondary_cta' => 'Lihat paket',
        ],
        'about' => [
            'title' => 'Satu platform, banyak jenis organisasi',
            'body' => 'Alfatech Office dipakai perusahaan, sekolah, pondok, dan komunitas untuk memiliki halaman publik yang rapi tanpa menyewa tim web. Pilih template universal, isi profil, lalu publikasikan; pekerjaan internal tetap dikelola dari dashboard yang sama.',
        ],
        'features' => [
            [
                'icon' => 'layout',
                'title' => 'Template siap pakai',
                'description' => 'Pilih tampilan yang cocok dan ganti kapan saja tanpa menyusun ulang data.',
            ],
            [
                'icon' => 'globe',
                'title' => 'Halaman publik & SEO',
                'description' => 'Profil, portofolio, sitemap, dan robots.txt untuk setiap tenant.',
            ],
            [
                'icon' => 'users',
                'title' => 'Multi-pengguna sesuai paket',
                'description' => 'Owner, admin, dan member dengan peran yang jelas.',
            ],
            [
                'icon' => 'message',
                'title' => 'Form kontak ke email',
                'description' => 'Pesan pengunjung langsung masuk ke pemilik, tanpa kotak surat yang terlewat.',
            ],
            [
                'icon' => 'chart',
                'title' => 'Kuota yang transparan',
                'description' => 'Pemakaian pengguna dan AI terlihat di halaman Paket saya.',
            ],
            [
                'icon' => 'shield',
                'title' => 'Data terisolasi per tenant',
                'description' => 'Setiap tenant hanya melihat datanya sendiri; operator memakai panel terpisah.',
            ],
        ],
        'faq' => [
            [
                'question' => 'Apa yang saya dapat saat mendaftar?',
                'answer' => 'Akun tenant baru langsung mendapat trial Basic 30 hari: profil perusahaan, portofolio, SEO dasar, dan form kontak. Tanpa kartu kredit.',
            ],
            [
                'question' => 'Bisakah saya mengganti template nanti?',
                'answer' => 'Bisa. Template hanya mengubah tampilan; data profil dan portofolio tetap sama, jadi mengganti template tidak menghapus isi.',
            ],
            [
                'question' => 'Bagaimana cara membayar langganan?',
                'answer' => 'Invoice muncul di halaman Paket saya. Pembayaran dibuka lewat halaman aman Midtrans (transfer bank, QRIS, atau kartu), lalu langganan aktif untuk periode yang ditagih.',
            ],
            [
                'question' => 'Apa yang terjadi setelah langganan berakhir?',
                'answer' => 'Halaman publik dan login dinonaktifkan, data disimpan 30 hari, lalu dihapus permanen sesuai kebijakan retensi.',
            ],
        ],
        'contact' => [
            'email' => '',
            'whatsapp' => '',
            'address' => '',
        ],
        'seo' => [
            'title' => 'Alfatech Office — Website profesional untuk bisnis, sekolah, dan komunitas',
            'description' => 'Platform langganan untuk membuat dan mengelola website profil, portofolio, dan kontak. Trial Basic 30 hari, tiga paket, empat template universal.',
        ],
    ];

    /**
     * The page as it should render: stored sections over the defaults.
     *
     * @return array<string, mixed>
     */
    public function current(): array
    {
        $stored = PlatformSetting::query()->where('key', self::KEY)->value('value');

        if (! is_array($stored)) {
            return self::DEFAULTS;
        }

        // Top-level replacement, not recursive merge: a stored list of three
        // features must stay three.
        return array_replace(self::DEFAULTS, array_intersect_key($stored, self::DEFAULTS));
    }

    /**
     * Persist the whole page and return the row that holds it.
     *
     * @param  array<string, mixed>  $value
     */
    public function save(array $value): PlatformSetting
    {
        /** @var PlatformSetting $setting */
        $setting = PlatformSetting::query()->updateOrCreate(
            ['key' => self::KEY],
            ['value' => array_intersect_key($value, self::DEFAULTS)],
        );

        return $setting;
    }
}
