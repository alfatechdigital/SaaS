# Google Analytics (GA4) — Implementasi & Tindak Lanjut

Status per 2027-01-01. Acuan paket: [IMPLEMENTATION_PLAN.md §B.4.1](../IMPLEMENTATION_PLAN.md) (semua paket — Basic, Plus, Pro — mendapat fitur `google_analytics`; tenant mengisi Measurement ID sendiri).

## 1. Yang sudah berjalan

| Cakupan | ID | Halaman yang ditag |
| --- | --- | --- |
| Platform | env `GOOGLE_ANALYTICS_ID` (`config/services.php`) | Halaman di luar tenant: landing `/`, login/register, konsol operator `/platform/*` |
| Tenant | `teams.settings.google_analytics_id` (diisi di Pengaturan → Google Analytics) | Hanya halaman publik tenant `/p/{slug}` |

Keputusan yang mengikat:

- **Digating `Feature::GoogleAnalytics`.** ID tenant tidak pernah dirender kalau paketnya tidak memuat fitur itu, walaupun nilainya masih tersimpan (downgrade otomatis mematikan tag).
- **Tidak ada fallback lintas tenant.** Halaman tenant tidak pernah memakai ID platform, dan ID tenant A tidak pernah muncul di tenant B.
- **Dashboard internal tidak ditag.** Aktivitas staf tidak boleh tercampur dengan statistik pengunjung website; halaman publik bertoken (`/pay/{token}`) juga tidak ditag karena token tidak boleh masuk ke URL pihak ketiga.
- **SPA page view ditangani GA4 enhanced measurement** (*"Page changes based on browser history events"*, default aktif) karena Inertia memakai `history.pushState`. Tidak ada `page_view` manual di `resources/js/app.ts` — mengirim manual membuat hit dobel, dan listener bawaan GA tidak bisa dimatikan dari sisi klien.
- **Validasi ketat.** Format `G-[A-Z0-9]{6,}`, di-trim + di-uppercase saat disimpan; nilai yang tidak valid diabaikan saat render sehingga tidak pernah masuk ke tag.
- **Event konversi di halaman publik** dikirim dari klien lewat `trackEvent()` (no-op kalau tag tidak ada): `generate_lead` (form kontak sukses, keempat template), `email_click` / `phone_click` / `whatsapp_click` (klik tautan `mailto:`/`tel:`/WhatsApp, dideteksi satu listener terdelegasi di `public/company-profile.vue`). Nama event dibuat spesifik supaya tampil sebagai baris event di GA4 tanpa perlu mendaftarkan custom dimension.

File kunci:

- `app/Support/GoogleAnalytics.php` — resolver ID untuk request berjalan (`tenant → ID tenant`, `tanpa tenant → ID platform`).
- `app/Models/Team.php::googleAnalyticsId()` — gate fitur + validasi format.
- `app/Http/Controllers/SettingsController.php` + `app/Http/Requests/Settings/UpdateGoogleAnalyticsRequest.php` + `app/Rules/GoogleAnalyticsMeasurementId.php` — simpan/hapus ID (Owner/Admin, butuh `Feature::GoogleAnalytics`) dengan pesan validasi yang menuntun.
- `app/Providers/AppServiceProvider.php::configureAnalytics()` — view composer ke root template.
- `resources/views/app.blade.php` — `meta[name="ga-id"]` + `gtag('config')`.
- `resources/js/pages/admin/settings/Index.vue` — kartu Google Analytics + panduan Measurement ID.
- `resources/js/lib/analytics.ts` + `resources/js/pages/public/company-profile.vue` + `resources/js/pages/public/templates/*.vue` — event konversi halaman publik (`generate_lead`, `email_click`, `phone_click`, `whatsapp_click`).
- `app/Http/Middleware/HandleInertiaRequests.php` — `auth.user` dikirim sebagai klon tanpa relasi (tanpa `current_team.settings`).
- `app/Http/Controllers/DashboardController.php` + `resources/js/pages/admin/dashboard/Index.vue` — status `googleAnalytics` (`connected`, `canConfigure`), CTA "Hubungkan Google Analytics" untuk Owner/Admin saat ID kosong, dan pill "Google Analytics aktif" saat terhubung.
- `tests/Feature/GoogleAnalyticsTest.php` — 13 test (tag per tenant, isolasi, gating, validasi, dashboard).

## 2. Cara setup

Platform (sekali):

1. Buat properti GA4 + Web data stream, salin Measurement ID `G-XXXXXXXXXX`.
2. Isi `GOOGLE_ANALYTICS_ID=G-XXXXXXXXXX` di `.env`, lalu `php artisan config:clear` bila config di-cache.

Tenant (self-service):

1. Owner/Admin tenant membuat properti GA4 sendiri, salin Measurement ID.
2. Pengaturan → Google Analytics → tempel ID → Simpan. Panduan langkahnya tersedia di kartu tersebut.
3. Lihat laporan di `analytics.google.com` milik tenant. Laporan standar bisa tertunda 24–48 jam; cek cepat lewat **Realtime** atau **DebugView**.

Catatan lingkungan: stream URL di GA hanya rujukan, bukan whitelist — hit dari `127.0.0.1:8000` tetap diterima. Sebelum rilis, kembalikan URL stream ke domain produksi dan pakai properti produksi.

## 3. Cara verifikasi

- DevTools → Network → filter `collect`: harus ada request ke `https://www.google-analytics.com/g/collect?...&tid=G-...` (status 204).
- GA4 → Reports → **Realtime** (atau Admin → **DebugView**).
- **Jangan pakai browser bawaan VS Code** untuk verifikasi: request ke `google-analytics.com` di-abort di sana (`net::ERR_ABORTED`); pakai Chrome/Edge biasa.
- Test otomatis: `php artisan test --filter=GoogleAnalyticsTest`.
- Status verifikasi per 2027-01-01: targeted suite hijau (`GoogleAnalyticsTest`, `DashboardTest`, `SettingsOverviewTest`, `WhatsAppSettingsTest`, `PublicCompanyProfileTest`, `PublicTemplateTest`, `ProfileUpdateTest`, `AuthenticationTest`, `PublicPageSeoTest`), PHPStan 0 error, Pint bersih, `npm run types:check` & `npm run build` bersih. **Full suite (`php artisan test`) sengaja ditunda** ke akhir sesi berikutnya.

## 4. Tindak lanjut (backlog, hasil diskusi 2027-01-01)

| # | Ide | Dampak | Effort | Status |
| --- | --- | --- | --- | --- |
| 1 | CTA "Hubungkan Google Analytics" di dashboard tenant saat fitur ada tapi ID belum diisi + pill "Google Analytics aktif" saat sudah terhubung | Tinggi (adopsi fitur paket Basic) | Kecil | Selesai 2027-01-01 |
| 2 | Event konversi di halaman publik: `generate_lead` saat form kontak sukses, klik CTA/WhatsApp (`email_click`, `phone_click`, `whatsapp_click`) | Tinggi (data yang berguna untuk tenant) | Sedang | Selesai 2027-01-01 |
| 3 | Guard `GOOGLE_ANALYTICS_ID` invalid (log warning), trim `current_team.settings` dari payload Inertia, checklist deploy GA | Sedang (kualitas & keamanan) | Kecil | Selesai 2027-01-01 |
| 4 | Pesan validasi yang menuntun saat tenant menempel `GT-`/`AW-`/`UA-`, plus hint di kartu Pengaturan | Rendah–sedang | Kecil | Selesai 2027-01-01 |

Detail singkat:

1. **Onboarding GA di dashboard** (selesai). `DashboardController` mengirim `googleAnalytics: { connected, canConfigure }`; dashboard menampilkan banner oranye berisi CTA ke Pengaturan untuk Owner/Admin saat ID kosong, dan pill biru "Google Analytics aktif" di header saat sudah terhubung.
2. **Event konversi** (selesai). `trackEvent()` di `resources/js/lib/analytics.ts` memanggil `gtag('event', …)` hanya bila tag ada. `generate_lead` dikirim dari `onSuccess` form kontak di empat template (Klasik/Modern/Editorial/Netral); klik kanal kontak ditangani satu listener terdelegasi di `company-profile.vue` sehingga semua tautan `mailto:`/`tel:`/WhatsApp ikut terhitung tanpa menyunting belasan anchor. Outbound click & scroll sudah otomatis dari enhanced measurement.
3. **Hardening** (selesai). (a) `GoogleAnalytics::measurementId()` sekarang mencatat `Log::warning` bila `GOOGLE_ANALYTICS_ID` terisi tapi bukan `G-…`, digate `Cache::add(..., now()->addDay())` supaya maksimal sekali sehari (bukan satu baris per page view); nilai di log disamarkan (`Str::mask`). (b) `HandleInertiaRequests` membagikan `auth.user` sebagai klon tanpa relasi (`(clone $user)->withoutRelations()`), sehingga `current_team.settings` — termasuk `google_analytics_id` — tidak lagi ikut ke frontend; frontend memang membaca tenant aktif dari prop `currentTeam`. (c) Langkah GA ditambahkan ke [deployment checklist](../operations/deployment-checklist.md) (baris env, langkah integrasi produksi, smoke test).
4. **Kualitas input** (selesai). Validasi pindah dari `regex` polos ke rule `App\Rules\GoogleAnalyticsMeasurementId` yang menyebut ID yang benar-benar ditempel: `GT-…` → "ID Google Tag, salin Measurement ID `G-` dari Data streams"; `AW-…` → ID Google Ads; `UA-…` → Universal Analytics sudah tidak didukung; selain itu → contoh format `G-ABC123DEF4`. Kartu Pengaturan juga diberi hint agar tidak menempel `GT-`/`AW-`. `GT-` sengaja **tidak** diterima sebagai alias: satu jenis ID (Measurement ID) membuat perilaku tag dan dokumentasi tetap tunggal.

Sengaja **tidak** dikerjakan dulu:

- **Google Tag Manager** — menambah kompleksitas; container per tenant di luar desain sekarang.
- **Server-side Measurement Protocol** — butuh `api_secret` per properti tenant, tidak cocok untuk self-service.
- **Consent mode / cookie banner** — kebutuhan UU PDP tersendiri, lintas aplikasi.
- **Analytics in-app** (dashboard statistik kunjungan di dalam aplikasi) — ditunda; scope 2027-01-01 hanya GA4 per tenant untuk kunjungan halaman publik.

## 5. Terkait

- [basic-readiness-hardening.md](basic-readiness-hardening.md) — Tema 4 / BR-04 (GA per tenant + gating).
- [implementation-schedule.md](implementation-schedule.md) — jadwal & status.
