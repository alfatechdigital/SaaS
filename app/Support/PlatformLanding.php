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
        'en' => [
            'brand' => [
                'name' => 'Alfatech Office',
                'tagline' => 'A professional website for businesses, schools and communities',
            ],
            'hero' => [
                'badge' => '30-day Basic trial',
                'title' => 'A professional website for businesses, schools and communities',
                'subtitle' => 'Manage your profile, showcase and contact details in one dashboard. Start free, subscribe when it fits.',
                'primary_cta' => 'Try free for 30 days',
                'secondary_cta' => 'See plans',
            ],
            'about' => [
                'title' => 'One platform, many kinds of organisation',
                'body' => 'Alfatech Office is used by companies, schools, foundations and communities to own a tidy public page without hiring a web team. Pick a universal template, fill in the profile, then publish; internal work stays in the same dashboard.',
            ],
            'features' => [
                [
                    'icon' => 'layout',
                    'title' => 'Ready-made templates',
                    'description' => 'Pick the look that fits and change it any time without rebuilding your data.',
                ],
                [
                    'icon' => 'globe',
                    'title' => 'Public page & SEO',
                    'description' => 'A profile, showcase, sitemap and robots.txt for every tenant.',
                ],
                [
                    'icon' => 'users',
                    'title' => 'Multi-user according to plan',
                    'description' => 'Owner, admin and member with clear roles.',
                ],
                [
                    'icon' => 'message',
                    'title' => 'Contact form to email',
                    'description' => 'Visitor messages land straight in the owner inbox, so nothing is missed.',
                ],
                [
                    'icon' => 'chart',
                    'title' => 'Transparent quotas',
                    'description' => 'User and AI usage is visible on the My plan page.',
                ],
                [
                    'icon' => 'shield',
                    'title' => 'Data isolated per tenant',
                    'description' => 'Each tenant only sees its own data; operators use a separate panel.',
                ],
            ],
            'faq' => [
                [
                    'question' => 'What do I get when I sign up?',
                    'answer' => 'A new tenant account gets a 30-day Basic trial right away: company profile, showcase, basic SEO and a contact form. No credit card.',
                ],
                [
                    'question' => 'Can I change the template later?',
                    'answer' => 'Yes. A template only changes the layout; profile and showcase data stay the same, so switching never deletes content.',
                ],
                [
                    'question' => 'How do I pay for a subscription?',
                    'answer' => 'Invoices appear on the My plan page. Payment opens on Midtrans secure page (bank transfer, QRIS or card), then the subscription is active for the billed period.',
                ],
                [
                    'question' => 'What happens after the subscription ends?',
                    'answer' => 'The public page and sign-in are disabled, data is kept for 30 days, then permanently deleted according to the retention policy.',
                ],
            ],
            'contact' => [
                'email' => '',
                'whatsapp' => '',
                'address' => '',
            ],
            'seo' => [
                'title' => 'Alfatech Office — A professional website for businesses, schools and communities',
                'description' => 'A subscription platform to build and manage a profile, showcase and contact website. 30-day Basic trial, three plans, four universal templates.',
            ],
        ],
        'id' => [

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
        ],
    ];

    /**
     * Locales the landing page can be written in, in product order.
     *
     * @var array<int, string>
     */
    public const LOCALES = ['en', 'id'];

    /**
     * The page as it should render in a locale (TBU 5.9).
     *
     * Resolution: the locale's own stored sections, then English, then the
     * defaults. Sections are replaced wholesale inside the chosen language, so a
     * shorter feature list is never padded back to six.
     *
     * @return array<string, mixed>
     */
    public function present(?string $locale = null): array
    {
        $locale = in_array($locale, self::LOCALES, true) ? (string) $locale : 'en';
        $stored = $this->stored();

        return $this->sections($stored[$locale] ?? null)
            ?? $this->sections($stored['en'] ?? null)
            ?? self::DEFAULTS[$locale];
    }

    /**
     * Every locale as the editor shows it: stored sections over the defaults.
     *
     * @return array<string, array<string, mixed>>
     */
    public function all(): array
    {
        $pages = [];

        foreach (self::LOCALES as $locale) {
            $pages[$locale] = $this->present($locale);
        }

        return $pages;
    }

    /**
     * Persist one locale's page and return the row that holds the whole map.
     *
     * Writing English never touches the Indonesian copy, and the other way round
     * (TBU 5.9): the stored value is a `locale => sections` map.
     *
     * @param  array<string, mixed>  $value
     */
    public function save(string $locale, array $value): PlatformSetting
    {
        $stored = $this->stored();
        $stored[$locale] = array_intersect_key($value, self::DEFAULTS['en']);

        /** @var PlatformSetting $setting */
        $setting = PlatformSetting::query()->updateOrCreate(
            ['key' => self::KEY],
            ['value' => $stored],
        );

        return $setting;
    }

    /**
     * Stored pages, normalised to `locale => sections`.
     *
     * Rows written before the landing page became bilingual hold one flat set of
     * sections (Indonesian). They are read as `id`, so an existing installation
     * keeps its copy and simply gains an English page (TBU 5.9).
     *
     * @return array<string, array<string, mixed>>
     */
    private function stored(): array
    {
        $stored = PlatformSetting::query()->where('key', self::KEY)->value('value');

        if (! is_array($stored)) {
            return [];
        }

        $isLocaleMap = array_intersect_key($stored, array_flip(self::LOCALES)) !== [];

        if (! $isLocaleMap) {
            return ['id' => $stored];
        }

        $pages = [];

        foreach (self::LOCALES as $locale) {
            if (is_array($stored[$locale] ?? null)) {
                $pages[$locale] = $stored[$locale];
            }
        }

        return $pages;
    }

    /**
     * Stored sections trimmed to the known keys, or null when nothing is stored.
     *
     * @return array<string, mixed>|null
     */
    private function sections(mixed $sections): ?array
    {
        if (! is_array($sections) || $sections === []) {
            return null;
        }

        // Top-level replacement, not recursive merge: a stored list of three
        // features must stay three.
        return array_replace(self::DEFAULTS['en'], array_intersect_key($sections, self::DEFAULTS['en']));
    }
}
