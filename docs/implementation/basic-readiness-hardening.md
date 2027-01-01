# Basic Readiness & Hardening — Rencana Kerja per Tema

> **Tanggal audit:** 2026-12-29
> **Status:** 📋 Rencana aktif — dikerjakan bertahap per tema, dimulai dari Tema 1.
> **Konteks:** pasca CODE FREEZE 17 Des 2026 dan pekerjaan 29 Des (pemisahan operator platform, panel SaaS, template `Netral`, generalisasi `Klasik`, pemindahan pemilih template ke Pengaturan).
> **Baseline verifikasi:** `php artisan test` 778 test / 3824 assertion hijau, PHPStan 0 error, Pint bersih, `npm run types:check` & `npm run build` bersih.

---

## 1. Tujuan

1. Memastikan **paket Basic benar-benar memenuhi janjinya**: fitur yang ditampilkan di landing/paket dapat dipakai tenant, bukan hanya ada di `config/plans.php`.
2. Menutup celah produk yang paling terasa bagi tenant Basic (terutama hasil onboarding self-service).
3. Melakukan hardening cepat (validasi input, RBAC/entitlement, smoke test alur Basic) tanpa membuka pekerjaan gelombang 2.
4. Menjaga biaya token AI tetap kecil: satu tema = satu commit yang fokus + test/verifikasi terkait.

### Kontrak paket Basic saat ini

Sumber: `config/plans.php`.

| Jenis | Isi |
| --- | --- |
| Fitur | `company_profile`, `template_selection`, `subdomain`, `seo_basic`, `google_analytics`, `file_upload`, `contact_form` |
| Kuota | `users: 1`, `ai_generations_per_month: 0`, `whatsapp_messages_per_month: 0` |
| Tidak termasuk | `lead_management`, `payment_gateway`, `project_management`, `task_management`, `content_planner`, `finance`, `role_management`, dll. |

---

## 2. Temuan Audit (29 Des 2026)

| ID | Temuan | Dampak ke paket Basic | Tema | Prioritas |
| --- | --- | --- | --- | --- |
| BR-01 | `Feature::Subdomain` berlabel **“Subdomain Gratis”** dan masuk semua paket, tetapi belum ada implementasi routing subdomain. Halaman publik masih path `/p/{slug}`. | Tenant melihat janji fitur yang tidak bisa dipakai; kredibilitas paket turun. | Tema 1 | P0 |
| BR-02 | CMS Profil Perusahaan belum punya input untuk `description`, `contact`, `products`, dan sebagian `social_links` (Instagram/LinkedIn/GitHub), padahal nilainya ikut disubmit dan template publik `Klasik`/`Netral` menampilkannya. | Tenant Basic hasil self-service tidak bisa mengisi produk/deskripsi/narahubung dari UI. | Tema 2 | P0 |
| BR-03 | Dashboard Basic menyembunyikan KPI modul Pro lewat `v-if`, tetapi area lain berpotensi kosong dan belum ada panduan onboarding Basic. | Tenant Basic baru melihat dashboard yang terasa kosong setelah mendaftar. | Tema 3 | P1 |
| BR-04 | Integrasi Google Analytics dari `Yuda` (`d52617e`) awalnya **global via env `GOOGLE_ANALYTICS_ID`** (`config/services.php` + `app.blade.php`), belum per-tenant dan belum digating `Feature::GoogleAnalytics`. **Selesai 2027-01-01:** Measurement ID diisi tenant di Pengaturan > Google Analytics (validasi `G-XXXXXXXXXX`, disimpan di `teams.settings.google_analytics_id`), tag dirender per tenant oleh `App\Support\GoogleAnalytics` (view composer) dan digating `Feature::GoogleAnalytics`; env `GOOGLE_ANALYTICS_ID` kini hanya untuk halaman platform. | Fitur `google_analytics` di paket Basic belum benar-benar tenant-scoped; satu ID dipakai semua tenant. | Tema 4 (Yuda) | P1 |
| BR-05 | Beberapa URL dari input tenant (`social_links`, `project_url`) belum dibatasi ke skema `http`/`https`; verifikasi upload & smoke test alur Basic belum terdokumentasi sebagai satu paket audit. | Risiko link `javascript:`/input tidak konsisten dan regresi alur Basic tidak ketahuan lebih awal. | Tema 5 | P1 |
| BR-06 | Pekerjaan 29 Des sudah di `syahrul-dev` tetapi belum di-PR/merge ke `dev`; dokumen dan checklist rilis perlu disinkronkan. | Integrasi tim dan rilis berisiko tertinggal. | Tema 6 | P2 |
| BR-07 | `file_upload` (“Upload Gambar & File”) dijanjikan di paket Basic, tetapi belum ada endpoint upload HTTP — gambar portofolio/profil masih berupa URL eksternal. **Selesai 2026-12-29:** upload gambar portofolio via `TenantStorage` + route media publik terbatas (`/media/tenants/{teamId}/portfolio/{file}`), validasi JPG/PNG/WebP maks 2MB, cleanup file lama, gating `file_upload`; label kembali “Upload Gambar & File”. | Tenant melihat janji fitur yang belum bisa dipakai. | Tema 5 / tindak lanjut | P1 |

---

## 3. Tema Pekerjaan (dikerjakan satu per satu)

### Tema 1 — Kejujuran klaim paket Basic (BR-01)

**Tujuan:** tidak menjanjikan subdomain sebelum implementasinya ada.

**Keputusan 2026-12-29:** label fitur diganti menjadi **“Subdomain (segera hadir)”**; key `subdomain` di `config/plans.php` dipertahankan untuk kompatibilitas sampai implementasi gelombang 2 (G-3). Temuan terkait **BR-07 (`file_upload`)**: label juga diberi “(segera hadir)” sampai ada unggahan HTTP nyata.

- [x] Putuskan copy produk: ganti label `Subdomain` / deskripsi landing / kartu paket menjadi path publik `/p/{slug}` **atau** beri penanda “segera hadir” yang jujur.
- [x] Pastikan perubahan label tidak mengubah key fitur `subdomain` di `config/plans.php` (key tetap untuk kompatibilitas sampai gelombang 2/G-3).
- [x] Perbarui `README.md` dan teks landing/plan bila menyebut subdomain.
- [x] Tambah/ubah test bila ada assertion label fitur paket.

**Acceptance criteria:**

- Tidak ada teks publik (landing, halaman paket, README) yang menjanjikan subdomain aktif tanpa catatan belum tersedia.
- `config/plans.php`, `Feature` enum, dan test paket tetap konsisten.

**Area terdampak:** `config/plans.php`, `app/Enums/Feature.php`, `resources/js/pages/Welcome.vue`, `resources/js/components/platform/PlanCard.vue`, `app/Support/PlatformLanding.php`, `README.md`.

---

### Tema 2 — CMS Profil Perusahaan untuk Basic (BR-02)

**Tujuan:** semua data yang tampil di halaman publik bisa diisi tenant Basic dari UI.

- [x] Tambahkan input **Deskripsi Singkat** (`description`) di CMS.
- [x] Tambahkan input **Narahubung** (`contact`) di CMS.
- [x] Tambahkan CRUD **Produk** (`products`: nama + deskripsi) di CMS.
- [x] Lengkapi input sosial link: Instagram, LinkedIn, GitHub (website sudah ada).
- [x] Pastikan `UpdateCompanyProfileRequest` tetap memvalidasi semua field dan tidak menghapus nilai lama.
- [x] Test: owner Basic bisa simpan seluruh field baru; halaman publik menerima nilainya; member tetap sesuai permission.

**Acceptance criteria:**

- Semua field yang dibaca template publik (`company_name`, `description`, `about`, `contact`, `email`, `phone`, `address`, `services`, `products`, `social_links`, `faq`) dapat diubah dari CMS.
- Test baru gagal bila salah satu field dihapus dari payload CMS.

**Area terdampak:** `resources/js/pages/admin/company-profile/Edit.vue`, `app/Http/Requests/CompanyProfile/UpdateCompanyProfileRequest.php`, `tests/Feature/Domain/CompanyProfileTest.php` (atau test terkait).

---

### Tema 3 — Dashboard & onboarding Basic (BR-03)

**Tujuan:** tenant Basic baru langsung tahu langkah berikutnya dan tidak melihat area kosong yang membingungkan.

- [x] Sembunyikan section dashboard yang hanya bermakna untuk modul Pro (funnel/leads, konten terjadwal, transaksi, proyek) bila fitur/plan tidak memilikinya.
- [x] Tambahkan kartu **Onboarding Basic**: checklist “Lengkapi profil → Pilih template → Buka website publik” dengan CTA ke halaman terkait.
- [x] Pastikan tombol “Unduh Laporan” tidak menampilkan CSV kosong yang membingungkan untuk Basic (atau tampilkan empty state yang jelas).
- [x] Test/verifikasi: render dashboard Basic tidak error; prop dashboard tetap sesuai `DashboardController`.

**Acceptance criteria:**

- Dashboard Basic hanya menampilkan informasi yang relevan + panduan onboarding.
- Tidak ada regresi untuk dashboard Plus/Pro (KPI & funnel tetap tampil).

**Area terdampak:** `resources/js/pages/admin/dashboard/Index.vue`, `app/Http/Controllers/DashboardController.php` (bila perlu prop baru).

---

### Tema 4 — Google Analytics per tenant + gating (BR-04) — **Selesai 2027-01-01**

> **Keputusan 2026-12-29:** Google Analytics dipegang Yuda, jadi tema ini tidak dikerjakan di workstream `syahrul-dev` saat itu. **2027-01-01:** sisa pekerjaan (per tenant + gating) dikerjakan dan ditutup.

**Tujuan:** fitur `google_analytics` di paket Basic menjadi benar-benar milik tenant dan digating.

- [x] Storage: `teams.settings.google_analytics_id` (tanpa migrasi) — preferensi, bukan record domain.
- [x] Field **Google Analytics Measurement ID** di halaman Pengaturan (validasi `G-XXXXXXXXXX`, boleh kosong untuk mematikan tag), hanya untuk Owner/Admin dengan fitur `google_analytics`.
- [x] Tag GA dirender berdasarkan tenant aktif **dan** `$team->can(Feature::GoogleAnalytics)` — `App\Support\GoogleAnalytics` dipublikasikan ke root template lewat view composer (`AppServiceProvider::configureAnalytics()`), khusus halaman publik `/p/{slug}` (dashboard internal tidak ditag, jadi aktivitas staf tidak tercampur traffic pengunjung).
- [x] Page view saat pindah route SPA (Inertia) ditangani enhanced measurement GA4 — *"Page changes based on browser history events"* (default aktif); tidak ada `page_view` manual di `resources/js/app.ts` supaya tidak dobel.
- [x] Env global `GOOGLE_ANALYTICS_ID` hanya dipakai halaman di luar tenant (landing, login, konsol operator); halaman tenant **tidak** pernah fallback ke ID platform.
- [x] Test: `tests/Feature/GoogleAnalyticsTest.php` — tenant ber-ID dapat tag, tenant tanpa fitur/ID tidak, ID tenant lain tidak bocor, validasi menolak format salah, member tanpa izin dan tenant tanpa fitur ditolak 403.
- [x] Dokumentasi konfigurasi GA diperbarui (`config/services.php`, `.env.example`).

**Acceptance criteria:**

- Satu tenant dengan `google_analytics` + ID valid menyuntikkan GA di halaman publik `/p/{slug}` miliknya (dashboard internal tidak).
- Tenant tanpa fitur atau tanpa ID tidak menyuntikkan script GA.
- Tidak ada kebocoran ID lintas tenant (diuji dengan dua tenant).

**Area terdampak:** `app/Support/GoogleAnalytics.php`, `app/Models/Team.php`, `app/Http/Controllers/SettingsController.php`, `app/Http/Requests/Settings/UpdateGoogleAnalyticsRequest.php`, `app/Providers/AppServiceProvider.php`, `resources/views/app.blade.php`, `resources/js/pages/admin/settings/Index.vue`, `config/services.php`, `tests/Feature/GoogleAnalyticsTest.php`.

---

### Tema 5 — Hardening & audit cepat (BR-05)

**Tujuan:** audit kecil berdampak tinggi tanpa full security audit.

- [x] Batasi URL input tenant (`social_links.*`, `portfolio.project_url`) ke `http://`/`https://` (tolak `javascript:`/`data:`); test validasi.
- [x] Verifikasi/tambah test upload gambar: tipe MIME, ukuran maksimal, path tenant, tidak bisa traversal. **Catatan:** belum ada endpoint upload HTTP; `TenantStorageTest` sudah menutup path traversal, dan label `file_upload` kini “segera hadir” (BR-07).
- [x] Smoke test alur Basic end-to-end: registrasi/trial Basic → isi profil → pilih template → buka `/p/{slug}` → kirim form kontak.
- [x] Cek perhitungan/ekspor CSV dashboard untuk Basic (tombol ekspor disembunyikan tanpa fitur `finance`, dashboard onboarding sudah diuji).
- [x] Catat temuan yang belum diperbaiki ke dokumen ini (jangan diam-diam diabaikan).

**Acceptance criteria:**

- Validasi URL menolak skema berbahaya dan test menutupnya.
- Ada minimal satu test alur Basic lengkap yang membuktikan paket Basic usable.

**Area terdampak:** `app/Http/Requests/CompanyProfile/UpdateCompanyProfileRequest.php`, request portfolio, storage/upload test, test alur Basic.

---

### Tema 6 — Rilis & dokumentasi (BR-06)

**Tujuan:** hasil kerja masuk jalur integrasi dan dokumentasi sinkron.

- [x] Jalankan `composer test` (Pint, PHPStan, phpunit), `npm run types:check`, `npm run build`.
- [x] Update `README.md`, dokumen ini (centang item selesai), dan `docs/implementation/implementation-schedule.md`.
- [x] PR / merge `syahrul-dev` → `dev` setelah semua tema P0/P1 selesai atau sesuai kesepakatan tim.
- [x] Pastikan tidak ada commit dengan co-author asing dan working tree bersih.

**Acceptance criteria:**

- Semua check hijau; status tiap tema tercatat di dokumen ini.
- Perubahan sudah ter-push ke branch yang disepakati dan tercatat di changelog jadwal.

---

## 4. Urutan & Batas Token

| Urutan | Tema | Estimasi token | Catatan |
| --- | --- | --- | --- |
| 1 | Tema 1 — Klaim Basic | rendah | Perubahan copy/label + test kecil |
| 2 | Tema 2 — CMS Profil Basic | sedang | Paling terasa bagi tenant Basic |
| 3 | Tema 3 — Dashboard Basic | sedang | UI + empty state |
| — | Tema 4 — GA per tenant | — | Selesai 2027-01-01 (dulu dialihkan ke Yuda) |
| 5 | Tema 5 — Hardening cepat | rendah-sedang | Validasi URL + smoke test |
| 6 | Tema 6 — Rilis & dokumentasi | rendah | PR/merge + checklist |

**Aturan kerja hemat token:**

- Satu tema = satu sesi kerja + satu commit.
- Jangan menyentuh pekerjaan gelombang 2 (subdomain routing penuh, billing upgrade UI, cashflow, e-commerce).
- Test yang ditambah harus fokus pada perilaku yang berubah, bukan mengejar coverage.
- Bila tema butuh perubahan arsitektur besar, catat sebagai temuan baru dan lanjut ke tema berikutnya.

---

## 5. Status

- [x] Tema 1 — Kejujuran klaim paket Basic
- [x] Tema 2 — CMS Profil Perusahaan untuk Basic
- [x] Tema 3 — Dashboard & onboarding Basic
- [x] Tema 4 — Google Analytics per tenant + gating (2027-01-01)
- [x] Tema 5 — Hardening & audit cepat
- [x] Tindak lanjut BR-07 — Upload gambar portofolio (2026-12-29)
- [x] Tema 6 — Rilis & dokumentasi

**Hasil 2026-12-29:** Tema 1, 2, 3, 5, 6 selesai; Tema 4 dialihkan ke Yuda. Verifikasi akhir: **782 test / 3897 assertion** hijau, PHPStan 0 error, Pint bersih, `npm run types:check` dan `npm run build` bersih. `syahrul-dev` sudah di-merge ke `dev`.

**Hasil 2027-01-01:** Tema 4 (GA per tenant + gating) selesai — 12 test baru di `tests/Feature/GoogleAnalyticsTest.php` hijau, PHPStan 0 error, Pint bersih, `npm run types:check` dan `npm run build` bersih. Semua tema tuntas.

> **Tindak lanjut GA (2027-01-01):** status, cara setup, dan backlog ada di [google-analytics.md](google-analytics.md).
