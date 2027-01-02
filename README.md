# Alfatech Office

Sistem operasional internal **sekaligus** website company profile publik untuk perusahaan jasa pengembangan software. Satu aplikasi, dua wajah:

- **Portal internal** (butuh login) — manajemen proyek, CRM leads, kalender konten media sosial, keuangan, portofolio, profil perusahaan, dan log aktivitas.
- **Website publik** (tanpa login) — halaman profil perusahaan dengan layanan, portofolio, FAQ, dan formulir konsultasi yang langsung masuk ke pipeline CRM sebagai lead baru.

Aplikasi ini **multi-tenant**: satu instalasi bisa melayani banyak tim/perusahaan, dan seluruh data dipisahkan per tim.

> 🧊 **Status rilis: CODE FREEZE — Release Candidate (17 Desember 2026).** Fase coding selesai; deployment, testing, dan UAT berjalan 21–31 Desember 2026 menjelang launching 1 Januari 2027. Lihat [checklist deployment](docs/operations/deployment-checklist.md) dan [jadwal implementasi](docs/implementation/implementation-schedule.md).

---

## Glosarium

| Istilah      | Arti                                                                                                                                                            |
| ------------ | --------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| **Team**     | **Tenant.** Satu perusahaan/organisasi yang berlangganan aplikasi ini. Kata "tim" di UI, rute, dan kode adalah sinonim dari "tenant".                           |
| **Tenant**   | Nama peran untuk sebuah `Team`. Tidak ada tabel `tenants` terpisah dan `team_id` tidak pernah diganti nama ([ADR-02](docs/IMPLEMENTATION_PLAN.md), temuan A-3). |
| **Platform** | Sisi operator lintas tenant: kelola tenant, pratinjau halaman publik, audit log. Bukan milik tenant mana pun, sehingga tidak memakai `team_id`.                 |

---

## Daftar Isi

- [Glosarium](#glosarium)
- [Teknologi](#teknologi)
- [Persyaratan](#persyaratan)
- [Instalasi](#instalasi)
- [Menjalankan Aplikasi](#menjalankan-aplikasi)
- [Cara Mengakses](#cara-mengakses)
- [Akun Demo](#akun-demo)
- [Multi-Tenancy & Hak Akses](#multi-tenancy--hak-akses)
- [Storage Tenant](#storage-tenant)
- [Bahasa & Kosakata Tenant](#bahasa--kosakata-tenant)
- [Perintah Penting](#perintah-penting)
- [Audit Platform & Backup](#audit-platform--backup)
- [Struktur Proyek](#struktur-proyek)
- [Alur Kerja Pengembangan](#alur-kerja-pengembangan)
- [Catatan & Keterbatasan](#catatan--keterbatasan)

---

## Teknologi

| Lapisan             | Teknologi                                                   |
| ------------------- | ----------------------------------------------------------- |
| Backend             | Laravel 13, PHP 8.3+                                        |
| Frontend            | Vue 3.5 (`<script setup lang="ts">`), TypeScript, Inertia 3 |
| Styling             | Tailwind CSS v4                                             |
| Build tool          | Vite 8 (`vite-plus`)                                        |
| Database            | SQLite (lokal & test) · MySQL 8 / PostgreSQL (produksi)     |
| Cache/session/queue | Redis (lokal boleh `database`)                              |
| Autentikasi         | Laravel Fortify (login, 2FA, passkey)                       |
| Routing frontend    | Wayfinder (helper rute di-generate otomatis)                |
| Komponen UI         | reka-ui / shadcn-vue                                        |
| Testing             | PHPUnit + Larastan (PHPStan level 7)                        |

Tidak ada Pinia. State global memakai composable + `provide`/`inject`.

---

## Persyaratan

Pastikan sudah terpasang:

- **PHP 8.3+**
- **Composer 2**
- **Node.js 20+** dan **npm** (proyek ini memakai **npm**, bukan pnpm/yarn)
- **Git**
- **Redis** — hanya bila ingin menjalankan `.env.example` apa adanya (lihat catatan di bawah)

Ekstensi PHP yang dibutuhkan: `pdo_sqlite` (paling sering terlewat), `mbstring`, `openssl`, `ctype`, `dom`, `fileinfo`, `filter`, `hash`, `json`, `session`, `tokenizer`, `xml`. Sebagian besar sudah aktif secara bawaan; yang biasanya perlu diaktifkan manual di `php.ini` adalah `pdo_sqlite` dan `mbstring`.

Untuk menjalankan aplikasi atau test di atas database produksi, tambahkan `pdo_mysql` (MySQL 8) atau `pdo_pgsql` (PostgreSQL) — keduanya juga dipakai CI.

> **Catatan `.env.example`.** Berkas itu adalah **acuan nilai produksi** (Fase 1 tugas 1.4.1), jadi `CACHE_STORE`, `SESSION_DRIVER`, dan `QUEUE_CONNECTION` di dalamnya menunjuk ke `redis`, sedangkan `DB_CONNECTION` tetap `sqlite` untuk lokal. Kalau komputermu tidak menjalankan Redis, ubah ketiga nilai itu menjadi `database` (khusus `SESSION_DRIVER` boleh `file`) di `.env` setelah menyalinnya pada langkah 3. Untuk produksi, set `DB_CONNECTION` ke `mysql` (MySQL 8) atau `pgsql` (PostgreSQL) beserta `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD` — aplikasi menolak boot selama `APP_ENV=production` masih memakai `sqlite`.

Cek cepat:

```bash
php -v
composer -V
node -v
npm -v

# pastikan SQLite & mbstring tersedia (keduanya harus tercetak)
php -m | findstr /I "pdo_sqlite mbstring"     # Windows
php -m | grep -iE "pdo_sqlite|mbstring"       # macOS / Linux
```

---

## Instalasi

### 1. Clone repository

```bash
git clone <URL_REPOSITORY> compro
cd compro
```

> Ganti `<URL_REPOSITORY>` dengan URL repo GitHub-mu, mis. `https://github.com/username/compro.git`.

### 2. Install dependensi PHP

```bash
composer install
```

### 3. Siapkan file environment

```bash
cp .env.example .env      # macOS / Linux
```

```powershell
Copy-Item .env.example .env   # Windows PowerShell
```

Lalu generate application key:

```bash
php artisan key:generate
```

Buka `.env` bila perlu menyesuaikan nama aplikasi, URL, konfigurasi mail, atau bila lokalmu tidak menjalankan Redis (lihat [Persyaratan](#persyaratan)).

### 4. Buat file database SQLite

File database **tidak ikut di repository** (`database/.gitignore` mengecualikan `*.sqlite*`), jadi harus dibuat manual:

```bash
touch database/database.sqlite      # macOS / Linux
```

```powershell
New-Item -ItemType File -Path database/database.sqlite -Force   # Windows PowerShell
```

### 5. Migrasi database + isi data contoh

```bash
php artisan migrate:fresh --seed
```

Perintah ini membuat seluruh tabel dan mengisi **data demo** (1 tim "PT Alfatech Digital Solutions", 6 anggota, 6 proyek, 9 lead, 4 konten, 9 transaksi, portofolio, profil perusahaan, dan log aktivitas).

### 6. Install dependensi frontend & build aset

```bash
npm install
npm run build
```

> `npm run build` wajib dijalankan sebelum `php artisan test`, karena test yang me-render halaman Inertia membutuhkan Vite manifest di `public/build`.

### Shortcut: `composer setup`

Proyek ini menyediakan skrip gabungan untuk langkah 2–3 dan 6:

```bash
composer setup
```

Perintah itu menjalankan: `composer install` → salin `.env` → `key:generate` → `migrate --force` → `npm install` → `npm run build`.

⚠️ **Dua hal yang tidak dilakukan `composer setup`:** membuat file `database/database.sqlite` dan mengisi data contoh. Jadi tetap lakukan langkah 4, lalu `php artisan migrate:fresh --seed`.

---

## Menjalankan Aplikasi

### Cara cepat (satu perintah)

```bash
composer dev
```

Perintah ini menjalankan tiga proses sekaligus dengan `concurrently`:

| Proses                     | Keterangan                                                   |
| -------------------------- | ------------------------------------------------------------ |
| `php artisan serve`        | server Laravel di `http://localhost:8000`                    |
| `php artisan queue:listen` | worker antrian                                               |
| `npm run dev`              | Vite dev server (hot reload, termasuk SSR saat pengembangan) |

### Cara manual (dua terminal)

**Terminal 1:**

```bash
php artisan serve
```

**Terminal 2:**

```bash
npm run dev
```

Untuk melihat versi produksi, gunakan `npm run build` dan akses lewat server Laravel — aset akan dilayani dari `public/build`.

### Tunnel publik (opsional — webhook Midtrans)

Midtrans tidak bisa mengirim notifikasi ke `localhost`, jadi saat menguji pembayaran sandbox
buka tunnel ke server lokal lalu daftarkan URL-nya **sekali** di Midtrans Sandbox →
*Settings → Payment → Payment notification URL*.

```bash
composer run tunnel -- --url=https://<dev-domain>.ngrok-free.app
```

| Hal                | Keterangan                                                                                                                |
| ------------------ | ------------------------------------------------------------------------------------------------------------------------- |
| Prasyarat          | `ngrok` terpasang di `PATH`; `composer dev` (server `:8000`) sudah berjalan                                                |
| Tanpa `--url`      | Memakai dev domain statis milik akun ngrok Anda; subdomain acak hanya bila akun belum punya dev domain                     |
| Melihat URL        | Script memakai `--log=stdout`, jadi URL tercetak di terminal; UI lengkap tetap ada di <http://127.0.0.1:4040>              |
| URL yang didaftar  | `https://<host>/webhooks/midtrans`                                                                                         |
| Biaya              | Dev domain gratis bisa berubah bila dilepas; jangan pakai URL tunnel di konfigurasi produksi                              |
| Tanpa tunnel       | Uji webhook secara lokal dengan POST bertanda tangan — lihat [phase-05 §B-2.5](docs/implementation/phase-05-fitur-masa-depan.md) |

### SSR produksi (server-side rendering)

SSR hanya dibutuhkan agar **halaman publik** terkirim sebagai HTML jadi (SEO). Aplikasi tetap berjalan tanpanya: bila proses Node mati, Inertia _fallback_ ke render di klien.

```bash
npm run build          # aset klien → public/build
npm run build:ssr      # bundle SSR → bootstrap/ssr (di-ignore git)
php artisan inertia:start-ssr   # proses Node di 127.0.0.1:13714
```

| Langkah                    | Keterangan                                                                                                                                               |
| -------------------------- | -------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Menjalankan                | `php artisan inertia:start-ssr` harus **tetap hidup** selama aplikasi melayani permintaan — jalankan lewat supervisor/systemd, bukan terminal interaktif |
| Memeriksa                  | `php artisan inertia:check-ssr` menjawab "Inertia SSR server is running." bila prosesnya sehat                                                           |
| Menghentikan               | `php artisan inertia:stop-ssr`                                                                                                                           |
| Alamat & port              | `config/inertia.php` → `ssr.url` (`http://127.0.0.1:13714`)                                                                                              |
| Rebuild setelah UI berubah | ulangi `npm run build:ssr`, lalu restart prosesnya                                                                                                       |

> Pilihan host, proses manager, dan strategi restart **belum diputuskan** (D-09). Langkah di atas menjelaskan cara menjalankannya, bukan resep deployment.

---

## Cara Mengakses

Setelah aplikasi berjalan di `http://localhost:8000`:

| URL                                        | Untuk                                            |
| ------------------------------------------ | ------------------------------------------------ |
| `http://localhost:8000/`                   | **Landing SaaS** (isi bisa diedit operator)      |
| `http://localhost:8000/register`           | Daftar tenant baru + trial Basic 30 hari         |
| `http://localhost:8000/login`              | Login tenant                                     |
| `http://localhost:8000/platform/login`     | **Login operator** (Dashboard SaaS)              |
| `http://localhost:8000/platform/tenants`   | Dashboard SaaS: tenant, paket, dan landing       |
| `http://localhost:8000/alfatech/dashboard` | Dashboard tenant (area kerja pelanggan)          |
| `http://localhost:8000/p/alfatech`         | **Website publik** milik tenant                  |
| `http://localhost:8000/settings/profile`   | Pengaturan profil akun                           |

### Konten landing page

Isi landing disimpan di tabel `platform_settings` (key `landing`) dan diedit dari **Dashboard SaaS → Landing** (`/platform/landing`). Harga tidak diisi di sana; halaman selalu membaca katalog paket.

- `php artisan migrate --seed` (atau `php artisan db:seed --class=PlatformLandingSeeder`) mengisi baris default bila belum ada.
- **`migrate --seed` / `db:seed` penuh hanya untuk database baru.** Di instalasi yang sudah berisi data, jalankan seeder spesifik: `php artisan db:seed --class=PlatformLandingSeeder` (aman diulang) atau `--class=PlanSeeder`.
- Seeder bersifat **idempoten dan tidak menimpa**: editan operator tetap utuh walau seeder dijalankan ulang.
- Tanpa baris di database pun halaman tetap tampil, karena default-nya ada di kode (`App\Support\PlatformLanding`).

### Template halaman publik

- Template hanya mengubah **tampilan**; konten profil, layanan, portofolio, dan FAQ tetap sama.
- Tersedia **Klasik** (default), **Modern**, **Editorial**, dan **Netral**.
- Pilih di **Pengaturan → Template Halaman Publik** (Owner/Admin). Pilihan disimpan di `teams.settings.public_template` (tanpa migrasi) dan digerbangi entitlement `template_selection` di backend.

### Dua dashboard yang berbeda

| | Dashboard SaaS | Dashboard tenant |
| --- | --- | --- |
| URL | `/platform/...` | `/{slug-tim}/...` |
| Siapa | Operator platform (`is_platform_admin`, tanpa keanggotaan tenant) | Staf tenant (Owner/Admin/Member) |
| Isi | Landing, tenant, paket, billing, audit lintas tenant | Proyek, konten, leads, WhatsApp, billing tenant |

Akun **tidak boleh** dipakai untuk kedua dashboard sekaligus:

- Akun tenant yang membuka `/platform` ditolak (403), termasuk owner tenant `alfatech`.
- Akun operator tidak bisa masuk dashboard tenant (403) dan akun yang masih anggota tenant ditolak saat login operator.
- Membuat tenant dari `/platform/tenants` tidak menjadikan operator sebagai owner; isi email pemilik agar undangan Owner dikirim ke akun tenant yang terpisah.
- Akun operator bawaan seeder adalah `operator@alfatech.id` / `password` (lihat [Akun Demo](#akun-demo)). Untuk membuat operator baru, siapkan akun yang tidak terhubung ke tenant lalu jalankan `php artisan platform:promote <email>` (command menolak akun yang masih anggota tenant).

### URL portal internal selalu berawalan slug tim

Semua halaman internal mengikuti pola **`/{slug-tim}/...`**, contohnya:

```
/alfatech/dashboard
/alfatech/projects
/alfatech/leads
/alfatech/contents
/alfatech/transactions
/alfatech/portfolio
/alfatech/company-profile
/alfatech/activity-logs
/alfatech/team
/alfatech/settings
```

`alfatech` di situ adalah **slug tim**, bukan nama folder. Kalau kamu membuat tim baru, URL-nya ikut berubah sesuai slug tim tersebut.

Tombol **"Buka Website Publik"** di halaman Profil Perusahaan juga langsung mengarah ke `/p/{slug-tim}`.

### Registrasi hanya lewat undangan

Tidak ada pendaftaran mandiri. Halaman `/register` hanya terbuka bila URL-nya membawa kode undangan yang masih berlaku (`/register?invitation={kode}`); tanpa itu pengunjung dialihkan ke `/login` dengan pesan _"Registration is by invitation only."_ Undangan dikirim dari halaman **Tim** (`/{slug-tim}/team`) oleh Owner/Admin, dan tautan di email mengarah ke `/login?invitation={kode}`.

---

## Akun Demo

Hasil `php artisan migrate:fresh --seed` membuat satu tim dengan enam anggota, ditambah satu akun operator platform yang sengaja berada di luar tim. **Semua akun memakai password: `password`**

| Email                       | Jabatan                    | Peran                               |
| --------------------------- | -------------------------- | ----------------------------------- |
| `digitalalfatech@gmail.com` | CEO & Founder              | **Owner** tim `alfatech`            |
| `aditya@alfatech.id`        | Technical Lead             | Member                              |
| `maya@alfatech.id`          | UI/UX & FE Specialist      | Member                              |
| `budi@alfatech.id`          | Senior Fullstack Dev       | Member                              |
| `sarah@alfatech.id`         | Backend & Business Analyst | Member                              |
| `reza@alfatech.id`          | Mobile Developer           | Member                              |
| `operator@alfatech.id`      | Platform Administrator     | **Operator platform** (di luar tim) |

> ⚠️ **Hanya untuk pengembangan lokal.** Akun demo ini berasal dari seeder — jangan pernah dipakai di produksi. Lihat [`database/seeders/AlfatechDemoSeeder.php`](database/seeders/AlfatechDemoSeeder.php).

> Gunakan `operator@alfatech.id` hanya lewat `http://localhost:8000/platform/login` untuk Dashboard SaaS, dan akun tenant (mis. `digitalalfatech@gmail.com`) hanya lewat `http://localhost:8000/login`. Tim demo `alfatech` memakai subscription Pro dari seeder sehingga semua modul tampil untuk Owner.

Gunakan akun **Member** untuk menguji tampilan dengan hak akses terbatas: beberapa menu (Leads/CRM, Keuangan, Log Aktivitas) memang sengaja disembunyikan.

---

## Multi-Tenancy & Hak Akses

Seluruh data domain memiliki kolom `team_id` (lihat [glosarium](#glosarium): tim = tenant). Model memakai trait `App\Concerns\BelongsToTeam`, dan **`App\Scopes\TeamScope` adalah satu-satunya penentu isolasi**: scope itu dipasang global, jadi query otomatis terbatas pada tim yang aktif dan penulis kode tidak perlu menambahkan `->where('team_id', …)` sendiri. Bila konteks tim belum aktif, scope **melempar error** alih-alih mengembalikan baris lintas tim — kebocoran ketahuan lebih awal. Query lintas tenant hanya boleh lewat `withoutTeamScope()` yang ditulis eksplisit, dan pemakaiannya dijaga oleh test.

**Peran tim** (`App\Enums\TeamRole`):

| Peran    | Akses                                                     |
| -------- | --------------------------------------------------------- |
| `Owner`  | Semua permission, termasuk menghapus tim                  |
| `Admin`  | Semua modul domain + kelola anggota (tanpa menghapus tim) |
| `Member` | Proyek, Konten Medsos, Profil Perusahaan, Portofolio      |

**Permission** (`App\Enums\TeamPermission`) memakai format `modul:aksi`, mis. `project:manage`, `lead:manage`, `finance:manage`, `activity-log:view`.

Di sisi frontend, permission dibagikan lewat prop `teamPermissions` dan dibaca dengan:

```ts
const { can } = usePermission();

if (can('canManageLeads')) {
    // ...
}
```

Cara ini dipakai menu Sidebar untuk menyembunyikan item yang tidak boleh diakses.

---

## Storage Tenant

Belum ada fitur upload di aplikasi ini, tetapi **jalur penyimpanannya sudah dipasang** supaya penulis kode berikutnya tidak mengambil jalan pintas. Semua berkas tenant **wajib** lewat disk `tenants` (`config/filesystems.php`) dan helper `App\Support\TenantStorage` — jangan memanggil `Storage::disk(...)` dengan path buatan sendiri, dan jangan menyusun path dari `storage_path()`.

**Konvensi path:** `tenants/{team_id}/{kategori}/{file}`, misalnya `tenants/7/portfolio/hero.jpg`. Prefix memakai `team_id` (bukan slug) agar tetap sama walau slug berubah.

```php
$storage = app(TenantStorage::class);

$storage->put('portfolio', 'hero.jpg', $contents); // tenants/{id}/portfolio/hero.jpg
$storage->path('portfolio', 'hero.jpg');
$storage->exists('portfolio', 'hero.jpg');
```

Helper mengambil tenant aktif dari `App\Support\TenantContext`. Tanpa konteks tenant ia **melempar** `MissingTenantContext` alih-alih menulis ke folder default; di job/command bungkus pekerjaannya dengan `TenantContext::runFor()`. Path absolut, separator `\`, segmen `..`/`.`, segmen kosong, dan null byte ditolak dengan `InvalidArgumentException`, sehingga `../../.env` tidak pernah bisa keluar dari folder tenant.

**Root disk** bisa diarahkan ke volume terpisah lewat `TENANT_STORAGE_ROOT` (default `storage/app`, sehingga path final menjadi `{root}/tenants/{team_id}/…`). Karena helper hanya memakai Flysystem, pindah ke S3 nanti cukup mengganti konfigurasi disk `tenants` tanpa menyentuh kode pemanggil.

**Aturan validasi upload (untuk pemakaian mendatang):** whitelist mime, batas ukuran, sanitasi nama file dan simpan nama acak (bukan nama asli), jangan simpan di `public/` langsung, dan hapus berkas lewat job terpisah saat tenant dihapus. Detail keputusan: [ADR-05](docs/IMPLEMENTATION_PLAN.md#92-foundation--konvensi--seam-adr-05).

---

## Cache, Log, dan Preferensi Tenant

Tiga jalur yang harus tetap sadar tenant di luar database:

- **Cache** wajib lewat `App\Support\TenantCache`. Setiap kunci diawali `tenant:{team_id}:` (misalnya `tenant:7:dashboard.stats`) dan id-nya diambil dari konteks tenant, sehingga tidak ada cara "lupa prefix". Tanpa tenant aktif helper melempar `MissingTenantContext`.

    ```php
    $cache = app(TenantCache::class);

    $cache->remember('dashboard.stats', 300, fn () => $stats);
    $cache->forget('dashboard.stats');
    ```

- **Log** otomatis membawa `team_id` selama tenant aktif. `TenantContext::forget()` — dipanggil middleware per request dan listener per job — membersihkannya lagi, jadi baris log job berikutnya tidak salah tenant.
- **Preferensi tenant** dibaca lewat `$team->setting('timezone')`, bukan dari JSON mentah. Urutan nilainya: nilai tersimpan → default yang dikirim pemanggil → `config('tenancy.defaults.*')` (`locale` `en`, `industry` `general`, `timezone` `Asia/Jakarta`, `currency` `IDR`). Menulis memakai `$team->setSetting('locale', 'en')`.

**Job latar belakang** harus `extends App\Jobs\TenantJob`, bukan `implements ShouldQueue` langsung. Job seperti itu membawa `team_id` di payload dan `handle()`-nya (sudah `final`) memasang konteks tenant sebelum pekerjaan dimulai, jadi query ber-scope, `TenantCache`, dan `TenantStorage` bekerja seperti di dalam request:

```php
final class PruneTenantFiles extends TenantJob
{
    protected function handleForTenant(Team $team): void
    {
        // query tenant-scoped, cache, dan storage aman di sini
    }
}

PruneTenantFiles::dispatch($team->id);
```

Job untuk tenant yang sudah dihapus dilewati dengan satu baris log, bukan digagalkan. Tugas terjadwal yang menyentuh model tenant-scoped wajib iterasi tenant dengan `TenantContext::runFor()` — atau dispatch `TenantJob`.

---

## Bahasa & Kosakata Tenant

Aplikasi ini dwibahasa: **Inggris (`en`, default) dan Indonesia (`id`)**. Semua teks UI, pesan validasi, email, dan halaman publik lewat kamus `lang/*.json`; tidak ada string yang ditempel langsung di template atau controller. Desain lengkap ada di [spec TBU](docs/implementation/tenant-backend-generalisasi.md) dan [runbook](docs/implementation/tenant-backend-runbook.md).

- **Bahasa ditentukan server.** `App\Support\Locale` memilih locale per request lalu mengirimnya sebagai prop `locale`, sehingga render SSR dan browser memakai kamus yang sama.
- **Urutan resolusi.** Dengan tenant: `users.locale` → `teams.settings.locale` → `config('tenancy.defaults.locale')`. Tanpa tenant (landing, halaman auth, login operator): `users.locale` → cookie `locale` → default. Cookie tamu **tidak pernah** mengalahkan bahasa tenant di halaman publik.
- **Siapa yang bisa mengganti.** Anggota mengganti bahasanya sendiri lewat menu akun (`PATCH /settings/profile/locale`); Owner/Admin mengganti bahasa bawaan tenant di **Pengaturan → Bahasa** (`PUT /{team}/settings/locale`); tamu memakai switcher di landing/auth/`/platform/login` (`POST /locale` → cookie 1 tahun).
- **Saklar rilis.** `TENANCY_LOCALES` (default `en,id`) adalah daftar bahasa **sekaligus** saklar rilis: nilai pertama = default, kode yang tidak ada di daftar diabaikan saat resolusi. Set `TENANCY_LOCALES=id` + `php artisan config:clear` untuk membekukan UI ke Bahasa Indonesia tanpa deploy dan tanpa menyentuh data (rollback). Bila daftar hanya satu bahasa, switcher otomatis tidak tampil.
- **Mata uang dikunci `IDR`** dan `teams.settings.timezone` (default `Asia/Jakarta`) dibaca untuk format tanggal; angka dan tanggal diformat lewat `Intl` sesuai locale (`useFormat()` di frontend, `Locale::forTenant()` di server).
- **Kosakata modul (preset industri).** `teams.settings.industry` memilih preset di `config/industry_presets.php` (mis. `general`, `software_house`, `agency`, `retail_umkm`, `school`). Preset hanya mengganti **kata** (menu + judul modul, mis. "Projects" → "Work"); ia tidak pernah menambah fitur, mengubah izin, atau menyentuh data. Istilah preset disimpan sebagai kalimat Inggris dan diterjemahkan kamus, jadi satu preset berlaku di semua bahasa.
- **Teks tersimpan.** `activity_logs.action`/`details` untuk entri baru ditulis sebagai kunci Inggris lalu diterjemahkan saat render; baris lama berbahasa Indonesia tetap tampil apa adanya. Landing platform disimpan per bahasa (`platform_settings['landing'] = { "en": {…}, "id": {…} }`); baris datar lama dibaca sebagai `id`.
- **Tenant lama.** Sebelum `TENANCY_LOCALES=en,id` dinyalakan, jalankan `php artisan tenancy:backfill-localization` (idempoten): tenant yang ada mendapat `locale = id` + `industry = software_house`, tenant yang sudah memilih tidak disentuh. Tenant baru mengikuti bahasa yang sedang aktif saat mendaftar dan pilihan "jenis usaha" di formulir pendaftaran.

Cara menambah bahasa atau preset: [runbook TBU](docs/implementation/tenant-backend-runbook.md) (bagian 1 dan 2). Glosarium istilah Inggris–Indonesia: [runbook TBU](docs/implementation/tenant-backend-runbook.md) bagian 6.

---

## SEO Halaman Publik

Halaman publik `p/{slug}` membawa meta yang seluruhnya berasal dari profil tenant (nama, deskripsi, telepon, email, alamat) — tidak ada copy marketing bersama. Semuanya dibangun di `App\Support\PublicPageSeo`, bukan di controller, supaya sitemap nanti memakai URL kanonik yang sama:

| Tag                                            | Sumber                                                                               |
| ---------------------------------------------- | ------------------------------------------------------------------------------------ |
| `<title>`, `og:title`                          | `company_profiles.company_name` → nama tim                                           |
| `meta[name=description]`, `og:description`     | `description` → `about` (teks polos, 160 karakter) → kalimat netral bernama tenant   |
| `link[rel=canonical]`, `og:url`, JSON-LD `url` | `route('public.company-profile')` tenant itu                                         |
| `og:image`, `twitter:image`                    | Portofolio **terbit** pertama yang URL-nya absolut `http(s)`                         |
| `twitter:card`                                 | `summary_large_image` bila ada gambar, `summary` bila tidak                          |
| JSON-LD `LocalBusiness`                        | Nama, deskripsi, URL, telepon, email, alamat (`PostalAddress.streetAddress`), gambar |

**JSON-LD bukan bagian dari `<Head>` Vue.** Template Vue menolak `<script>` ("tags with side effect are ignored"), jadi controller mengirim HTML jadi di prop `seoHead` dan Inertia memasukkannya lewat opsi `serverHead` (lihat `resources/js/app.ts` dan `resources/js/ssr.ts`). JSON di-encode dengan `JSON_HEX_TAG`, sehingga nama perusahaan berisi `</script>` tidak bisa keluar dari blok tersebut.

Saat domain primer tersedia (gelombang 2), satu-satunya tempat yang perlu berubah adalah `PublicPageSeo::canonical()` — canonical, `og:url`, JSON-LD, dan sitemap membaca dari situ.

**Berkas SEO per tenant** (tugas 3.5.7–3.5.9):

| URL                    | Isi                                                                                                                                  |
| ---------------------- | ------------------------------------------------------------------------------------------------------------------------------------ |
| `p/{slug}/robots.txt`  | `Allow: /` + baris `Sitemap:` untuk tenant yang tampil; `Disallow: /` bila halaman dimoderasi atau tenant disuspend                  |
| `p/{slug}/sitemap.xml` | Satu `<url>` (canonical tenant) + `<lastmod>` dari perubahan terbaru profil atau portofolio terbit; **404** untuk tenant tersembunyi |

Halaman publik, robots, dan sitemap memakai satu predicate yang sama — `Team::isPublicPageVisible()` — sehingga moderasi dan suspensi tidak bisa berbeda jawaban antar-jalur. Halaman yang tersembunyi menjawab **404** dengan header `X-Robots-Tag: noindex`.

> **Catatan path-based tenancy:** crawler hanya membaca `/robots.txt` di root host, jadi `p/{slug}/robots.txt` belum diambil otomatis; berkas itu menjadi otoritatif setelah domain tenant aktif (gelombang 2). Root `public/robots.txt` dibiarkan allow-all.

---

## Perintah Penting

### Pengembangan

| Perintah                           | Fungsi                                    |
| ---------------------------------- | ----------------------------------------- |
| `composer dev`                     | Jalankan server + queue + Vite sekaligus  |
| `php artisan serve`                | Server Laravel saja                       |
| `npm run dev`                      | Vite dev server saja (hot reload)         |
| `npm run build`                    | Build aset produksi → `public/build`      |
| `npm run build:ssr`                | Build aset + bundle SSR → `bootstrap/ssr` |
| `php artisan migrate:fresh --seed` | Reset database + isi data demo            |
| `php artisan db:backup`            | Dump database ke `storage/app/backups`    |
| `php artisan db:restore <dump>`    | Pulihkan database dari dump (menimpa)     |

### Kualitas kode & test

| Perintah                             | Fungsi                                                 |
| ------------------------------------ | ------------------------------------------------------ |
| `composer test`                      | **Rangkaian lengkap**: pint --test → phpstan → phpunit |
| `php artisan test`                   | Test saja                                              |
| `php artisan test --filter=NamaTest` | Jalankan satu test tertentu                            |
| `vendor/bin/phpstan analyse`         | Analisis statis, level 7                               |
| `vendor/bin/pint`                    | Rapikan format kode                                    |
| `vendor/bin/pint --test`             | Cek format tanpa mengubah file                         |
| `npm run types:check`                | Cek tipe TypeScript (`vue-tsc`)                        |
| `npm run check`                      | Lint + format frontend                                 |

> **Jalankan `npm run build` sebelum `php artisan test`** bila `public/build` belum ada, agar test yang me-render halaman Inertia tidak gagal.

### Billing & langganan

| Perintah                           | Fungsi                                                              |
| ---------------------------------- | ------------------------------------------------------------------- |
| `php artisan subscriptions:check-period` | Tutup periode, terbitkan invoice, `past_due`, `expired`, dunning |
| `php artisan billing:reconcile`    | Tarik status transaksi untuk invoice yang webhook-nya terlewat      |
| `php artisan tenants:prune-expired` | Hapus permanen tenant setelah retensi 30 hari                      |
| `php artisan customer-invoices:remind` | Kirim pengingat invoice pelanggan tenant (Payment Lite)       |
| `php artisan db:seed --class=PlatformLandingSeeder` | Isi awal konten landing (tidak menimpa editan operator) |
| `php artisan platform:promote <email>` | Jadikan akun sebagai operator Dashboard SaaS                    |

Perintah berjadwal di atas berjalan harian lewat penjadwal. Prosedur pemulihan (webhook hilang, nominal tidak cocok, refund, checklist sandbox → produksi) ada di [runbook billing](docs/operations/billing-runbook.md) dan [runbook Payment Lite](docs/operations/payment-runbook.md).

---

## Audit Platform & Backup

### Audit aksi platform

Aksi operator yang menyentuh lintas tenant dicatat ke tabel `platform_audit_logs`: membuat tenant, menghapus tenant, menyuspend/mengaktifkan tenant, dan mengubah status halaman publik tenant. Tabel ini sengaja **tanpa** `team_id` — isinya memang bukan milik satu tenant — dan hanya ditulis lewat satu jalur, `App\Actions\Platform\RecordPlatformAudit`, supaya setiap aksi destruktif punya jejak "siapa, apa, kapan".

```bash
php artisan platform:audit-log                          # 20 catatan terbaru
php artisan platform:audit-log --limit=50
php artisan platform:audit-log --action=tenant.deleted
```

### Suspend tenant

Operator platform bisa menyuspend tenant dari halaman **Tenant** (`/platform/tenants`) lewat tombol jeda, lalu mengaktifkannya kembali kapan saja. Suspend **tidak menghapus data apa pun**:

| Jalur                        | Perilaku saat tenant disuspend                                                                                     |
| ---------------------------- | ------------------------------------------------------------------------------------------------------------------ |
| Shell tenant (`/{slug}/...`) | `403` dengan pesan bahwa tenant sedang disuspend — anggota tetap login, tetapi tidak bisa membuka satu halaman pun |
| Halaman publik (`/p/{slug}`) | `404` — tenant tampak tidak ada                                                                                    |
| Form konsultasi publik       | `404`, tidak ada lead yang dibuat                                                                                  |

Setiap tenant diperlakukan sama — tidak ada lagi konsep "tim personal" bawaan starter kit. Setiap suspend/aktivasi tercatat sebagai `tenant.suspended` / `tenant.activated`.

### Backup & restore

Seluruh tenant berbagi satu database, jadi satu backup yang tidak bisa dipulihkan berdampak ke **semua** pelanggan sekaligus. Backup harian sudah terdaftar di penjadwal (`routes/console.php`, pukul 02:00) dan menyimpan dump di `storage/app/backups`.

```bash
php artisan db:backup                                        # dump + hapus dump kedaluwarsa
php artisan db:backup --keep-days=30
php artisan db:restore storage/app/backups/backup-sqlite-2026-10-15_02-00-00.sqlite
```

- Lokasi dan masa simpan diatur lewat `BACKUP_PATH` dan `BACKUP_KEEP_DAYS` (default `storage/app/backups` dan 7 hari).
- Jadwal hanya berjalan bila cron memanggil `php artisan schedule:run` setiap menit.
- `db:restore` **menimpa** isi database, sehingga saat `APP_ENV=production` ia meminta konfirmasi; tambahkan `--force` untuk menjalankannya non-interaktif dari runbook.
- SQLite dipulihkan dengan menyalin berkas; MySQL/MariaDB dan PostgreSQL memakai `mysqldump`/`mysql` serta `pg_dump`/`psql`, jadi biner klien itu harus tersedia di server.
- Restore hanya bisa diuji otomatis untuk SQLite ([`tests/Feature/Backup/DatabaseBackupTest.php`](tests/Feature/Backup/DatabaseBackupTest.php)). Untuk MySQL/PostgreSQL prosedurnya diuji manual di server tujuan — jangan anggap sebuah backup "berhasil" sebelum restore-nya pernah dicoba.

---

## Struktur Proyek

```
app/
├── Concerns/           Trait lintas model (BelongsToTeam, AuthorizesTeamModule)
├── Enums/              Enum domain (status, permission, role, kategori)
├── Http/
│   ├── Controllers/    Controller per modul
│   ├── Middleware/     Termasuk HandleInertiaRequests
│   ├── Requests/       Validasi + otorisasi (base: TeamRequest)
│   └── Resources/      Pemetaan snake_case → camelCase untuk frontend
├── Models/             Model Eloquent (+ trait BelongsToTeam)
├── Observers/          ActivityObserver — mencatat log aktivitas otomatis
└── Support/            Helper (CurrentTeam, TeamMembers)

database/
├── factories/          Factory untuk data uji
├── migrations/         Skema tabel
└── seeders/            AlfatechDemoSeeder — data demo

docs/
└── IMPLEMENTATION_PLAN.md   Dokumen rencana & keputusan arsitektur

resources/js/
├── components/         Komponen bersama (Sidebar, TopNavbar, Modal, dll.)
├── composables/        usePermission, useAppearance, useToast
├── layouts/            AdminLayout (shell portal internal) & layout starter kit
├── pages/
│   ├── admin/          Halaman portal internal
│   ├── public/         Website publik
│   ├── auth/           Halaman autentikasi
│   └── settings/       Pengaturan akun
├── routes/             Helper rute Wayfinder (di-generate, jangan diedit)
├── types/              Tipe TypeScript
└── utils/              formatters (rupiah, tanggal, badge status)
```

---

## Alur Kerja Pengembangan

1. **Baca dulu** [`docs/IMPLEMENTATION_PLAN.md`](docs/IMPLEMENTATION_PLAN.md). Dokumen itu adalah sumber kebenaran tunggal untuk proyek ini — berisi keputusan arsitektur (ADR), peta model data, progres pengerjaan, dan catatan jebakan yang sudah pernah ditemui.
2. Jalankan `npm run dev` **dan** `php artisan serve` saat mengerjakan UI. `npm run dev` juga merender halaman di server (SSR), sehingga error SSR muncul di terminal — type-check saja tidak cukup untuk menangkap masalah UI.
3. Sebelum commit, jalankan `composer test` (sudah mencakup pint, phpstan, dan phpunit). Untuk perubahan pada dokumen, jalankan juga `npm run check` — pemeriksaannya mencakup format tabel Markdown, dan itu ikut berjalan di CI.
4. Setiap push dijalankan di CI ([`.github/workflows/tests.yml`](.github/workflows/tests.yml)): job `ci` = jalur cepat (pint + phpstan + phpunit di SQLite in-memory), lalu job `database` mengulang **migrasi + seluruh suite** di **MySQL 8** dan **PostgreSQL 16**.
5. File di `resources/js/routes/` dan `resources/js/actions/` **di-generate Wayfinder** — jangan diedit manual; keduanya juga diabaikan git.

---

## Catatan & Keterbatasan

- **SSR produksi belum dijalankan.** Bundle `bootstrap/ssr` sekarang bisa dibangun (`npm run build:ssr`) dan sudah diuji sehat lewat `php artisan inertia:check-ssr`, tetapi **belum ada proses Node yang di-deploy** — Inertia _fallback_ ke rendering klien, sehingga SEO halaman publik belum optimal. Cara menjalankannya ada di [SSR produksi](#ssr-produksi-server-side-rendering); keputusan host/proses manager menunggu D-09. Saat pengembangan (`npm run dev`), SSR **sudah** aktif lewat plugin Vite.
- **Halaman `/settings/profile`, `/settings/security`, dan `/settings/appearance`** masih memakai layout bawaan starter kit, sehingga sidebar-nya berbeda dari sidebar utama aplikasi. Ini keputusan yang disengaja (ADR-16). Halaman tim starter kit (`/settings/teams`) sudah dihapus; pengelolaan anggota pindah ke `/{slug-tim}/team` di shell tenant.
- **SQLite dilarang di produksi.** `App\Providers\ProductionConfigServiceProvider` menolak boot ketika `APP_ENV=production` masih memakai `sqlite`, karena SQLite mengunci seluruh berkas saat menulis dan tidak bisa dipakai beberapa app-server (ADR-13). Pesannya menyebut koneksi yang salah, jadi penyebabnya langsung terlihat di log.
- **Data uang disimpan sebagai integer rupiah** (SQLite tidak punya tipe desimal). Formatting hanya dilakukan di frontend lewat `resources/js/utils/formatters.ts`.
- **Tidak ada real-time push.** Perubahan data diterapkan lewat kunjungan Inertia biasa, bukan WebSocket (ADR-07).

---

## Lisensi

Proyek ini dibangun di atas [Laravel](https://laravel.com) dan [Laravel Vue Starter Kit](https://github.com/laravel/vue-starter-kit), keduanya berlisensi MIT.
