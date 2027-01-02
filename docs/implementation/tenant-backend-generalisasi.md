# Generalisasi Backend Tenant (TBU) — Spesifikasi & Rencana Bertahap

> **Tanggal spec:** 2027-01-01
> **Status:** ✅ **Tahap A–F selesai (2027-01-02).** Seluruh permukaan (13 halaman modul, invoice publik, auth/akun, panel platform, template publik, email/notifikasi, landing dwibahasa, SEO dwibahasa) memakai kamus; helper format lama dihapus; command backfill, dokumentasi, dan latihan rollback tersedia.
> **Kode pekerjaan:** `TBU` (Tenant Backend untuk Umum)
> **Konteks:** pasca launching 2027-01-01, masuk **gelombang 2** (lihat [implementation-schedule.md](implementation-schedule.md)).
> **Inventaris teks & temuan audit pendamping:** [tenant-backend-inventaris-teks.md](tenant-backend-inventaris-teks.md)

---

## 1. Ringkasan Keputusan (2027-01-01)

Dijawab pemilik produk saat penyusunan spec ini. Semua butir di bawah **mengikat** implementasi; bila berubah, ubah tabel ini dulu.

| Kode | Keputusan | Nilai | Catatan |
| --- | --- | --- | --- |
| **TBU-PDR-01** | Tingkat perubahan | **Copy/label saja** | Rute, model, enum, nama tabel, dan nama kolom **tidak** di-rename. Satu-satunya perubahan skema: kolom baru `users.locale` (aditif). |
| **TBU-PDR-02** | Bahasa produk | **English (default) + Indonesia** | Keduanya didukung penuh. Menambah bahasa lain nanti = menambah berkas kamus, bukan mengubah kode. |
| **TBU-PDR-03** | Sumber pilihan bahasa | **Default per tenant, pengguna boleh override** | Urutan resolusi di [§5.2](#52-resolusi-locale). |
| **TBU-PDR-04** | Terminologi modul | **Preset industri** | Label & istilah modul mengikuti "jenis usaha" tenant. Modul, entitlement, permission, dan data **tidak** berubah. |
| **TBU-PDR-05** | Permukaan | Tenant backend, halaman publik, email/notifikasi, panel platform, landing & harga | Dikerjakan bertahap di [§6](#6-tahap--langkah). Ditambah halaman auth/guest di butir 06. |
| **TBU-PDR-06** | Bahasa guest (belum login) | Default **English** + switcher di landing & halaman auth; pilihan guest disimpan di cookie `locale` | Cookie hanya untuk guest; pengguna yang login memakai `users.locale` ([§5.12](#512-halaman-auth-bahasa-guest-dan-email-ke-non-pengguna)) |
| **TBU-PDR-07** | Preset dipilih saat registrasi | Field **"jenis usaha"** opsional di form daftar (kosong → `general`), bisa diubah di Pengaturan | Registrasi self-service sudah berjalan (`CreateNewUser`), jadi valuenya diisi di sana |
| **TBU-PDR-08** | Istilah tenant & anggota | Slot `tenant` + `member` masuk preset | "Tim" tidak cocok untuk sekolah/toko/organisasi |
| **TBU-PDR-09** | Mata uang | **Dikunci `IDR`**, tidak diekspos di Pengaturan tenant | ADR-07: uang disimpan integer rupiah tanpa subunit — pilihan mata uang lain belum didukung ([§5.14](#514-mata-uang-zona-waktu-dan-angka)) |
| **TBU-PDR-10** | Urutan gelombang 2 | `G-6` dikerjakan **sebelum** `G-2` (Billing UI) dan `G-1` (e-commerce) | Supaya layar baru tidak perlu diterjemahkan dua kali |

Keputusan ini **menutup D-12** (bahasa & lokalisasi) di [IMPLEMENTATION_PLAN.md §21](../IMPLEMENTATION_PLAN.md) dan pertanyaan terbuka **B.4.5 no. 6**.

---

## 2. Masalah

Backend tenant hari ini dirancang untuk satu jenis bisnis (software house) dan hanya bisa dibaca dalam satu bahasa. Tenant dari pasar lain — sekolah, toko, klinik, katering, yayasan — melihat menu dan metrik yang tidak berbicara tentang usahanya.

Ringkasan temuan (bukti lengkap: [inventaris teks](tenant-backend-inventaris-teks.md)):

| ID | Temuan | Bukti ringkas |
| --- | --- | --- |
| **TBU-01** | Menu tenant memakai kosakata software house | `Project`, `Lead`, `ContentItem`, `Transaction`, `CustomerInvoice`, `PortfolioItem` di menu; dashboard menampilkan "Pipeline Leads & CRM", "Win Rate Closing", "Proyek Aktif" |
| **TBU-02** | Label modul didefinisikan **tiga kali** dengan isi berbeda | `components/Sidebar.vue`, `components/TopNavbar.vue` ("Kelola Tim" vs "Tim"), `layouts/AdminLayout.vue` (`MODULE_NAMES`) |
| **TBU-03** | Tidak ada infrastruktur i18n | `lang/` belum ada; `resources/js` **0** panggilan `__()`; tidak ada `vue-i18n` di `package.json`; seluruh teks UI literal di template |
| **TBU-04** | `__()` di backend memakai kalimat **Indonesia sebagai key**, tanpa kamus | 122 panggilan `__()` di 37 berkas `app/`; tidak ada `lang/*.json` sehingga key dikembalikan apa adanya — tidak ada bahasa kedua yang mungkin |
| **TBU-05** | `APP_LOCALE=en` tapi seluruh copy Indonesia | `translatedFormat('j F Y')` di notifikasi mengirim nama bulan Inggris ke kalimat Indonesia; pesan validasi/auth framework (`vendor` `lang/en`) berbahasa Inggris di UI yang berbahasa Indonesia |
| **TBU-06** | Preferensi `locale`/`timezone`/`currency` tenant ada tapi **tidak ada yang membaca** | `config/tenancy.php` `defaults`; satu-satunya key `teams.settings` yang dipakai: `public_template`, `google_analytics_id` |
| **TBU-07** | Label status punya **dua sumber** dan sudah saling menyimpang | `app/Enums/*::label()` vs `resources/js/utils/formatters.ts` (`get*StatusBadge`): `Terjadwal` vs `Dijadwalkan`, `Terbit` vs `Tayang`, `Menang` vs `Deal / Menang`, `Lead` vs `Lead / Inkuiri` |
| **TBU-08** | Format uang & tanggal terkunci ke `id-ID` / `IDR` / `Asia/Jakarta` | `formatters.ts` (`formatRupiah`, `formatRupiahShort` "Jt"/"Rb", `formatDateId`, `formatTimeAgo`), `settings/Billing.vue`, `customer-invoices/Index.vue` |
| **TBU-09** | Kosakata industri juga ada di **lapisan data** (tidak diubah di TBU, tapi harus disadari) | `projects.client_name`, `project_value`, `technologies`, `ProjectStatus::Development/Review`; `leads.potential_project`; `content_items.platform` (IG/FB/TikTok/LinkedIn); `transactions.category=project_income/project_expense` |
| **TBU-10** | Halaman publik memakai kosakata yang sama | Template `Klasik/Modern/Editorial/Netral`: "Layanan", "Produk", "Portofolio"; `PublicPageSeo` meta default "Profil :name: layanan, portofolio, dan formulir kontak." |
| **TBU-11** | Landing & harga teksnya data, satu bahasa | `App\Support\PlatformLanding::DEFAULTS` (satu JSON Indonesia) disimpan di `platform_settings` |
| **TBU-12** | Notifikasi & bot WhatsApp Indonesia + locale penerima tidak pernah diatur | `app/Notifications/**` memakai `__()`; `App\Support\WhatsApp\WhatsAppBot` menanam kalimat Indonesia; tidak ada `HasLocalePreference` |
| **TBU-13** | Campur ID/EN di lapisan label | `TeamRole::label()` = `ucfirst('owner')`; `TaskStatus::Todo` "To Do"; `Feature::label()` mencampur ("Google Sheet Sync", "Manajemen Proyek", "Automation Lanjutan") |
| **TBU-14** | 34 dari 112 berkas test memuat string Indonesia | ±985 kecocokan (termasuk komentar) — assertion teks akan ikut berubah saat copy dimigrasi |

**Yang harus dipertahankan:** isolasi tenant, entitlement (`Feature`/`Entitlements`), permission (`TeamPermission`/`TeamRole`), payload `*Label` dari enum (kontrak warisan ADR-05 lama), dan perilaku SSR-deterministik (ADR-19 nomor lama).

---

## 3. Tujuan & Non-Tujuan

### Tujuan

1. Tenant dari industri mana pun bisa memakai backend **tanpa membaca istilah software house** — baik dari label menu, metrik dashboard, kategori, maupun pesan.
2. Semua teks yang tampil ke pengguna berasal dari **satu kamus per bahasa**, bukan literal di komponen.
3. Bahasa tampilan bisa diatur **per tenant** (default) dan **per pengguna** (override), dengan default produk **English** dan Indonesia tersedia penuh.
4. Istilah modul mengikuti **preset industri** tenant tanpa mengubah modul, entitlement, izin, atau data.
5. Tidak ada breaking change: data lama tetap valid, tidak ada rename domain, migrasi hanya aditif.

### Non-tujuan (eksplisit)

- Rename `Project`/`Lead`/`ContentItem`/`Transaction` (route, model, enum, tabel, kolom) — tetap seperti sekarang. Semangat ADR-02: manfaatnya bagi pengguna nol, risikonya tinggi.
- Menambah modul baru per industri (mis. inventory, jadwal pelajaran, rekam medis). Preset hanya mengganti **kata**.
- Menerjemahkan **konten buatan tenant** (profil, portofolio, produk, FAQ) — konten tetap apa adanya.
- Deteksi bahasa otomatis dari browser (`navigator.language`) atau penerjemahan mesin.
- Menambah bahasa ketiga di luar EN/ID sebelum ada permintaan nyata.

---

## 4. Keputusan Arsitektur

### ADR-18 (usulan) — Bahasa & lokalisasi

**Status:** ⚠️ perlu persetujuan Tech Lead (rekomendasi di dokumen ini). Dicatat sebagai **ADR-18** di [IMPLEMENTATION_PLAN.md Lampiran B.1](../IMPLEMENTATION_PLAN.md); nomor `ADR-19` di komentar kode adalah **nomor lama** (pola SSR-safe) — lihat Lampiran C.

Isi usulan:

1. **Satu kamus, dua pemakai.** `lang/en.json` + `lang/id.json` di root proyek adalah satu-satunya sumber teks. Backend membacanya lewat `__()`; frontend mengimpor berkas yang sama lewat alias `@lang`.
2. **Key = kalimat Inggris.** `__('Public template updated.')` / `t('Public template updated.')`. Translasi Indonesia ada di `lang/id.json`. Key yang tidak ditemukan **dikembalikan apa adanya** (jadi English = key, tidak pernah kosong/error).
3. **Locale ditentukan server, deterministik.** Urutan `user → tenant → config`. Klien tidak pernah menebak dari `navigator`.
4. **Locale & istilah dikirim sebagai prop Inertia**, bukan dibaca dari cookie/localStorage, supaya render SSR dan render klien identik (ADR-19 nomor lama).

### Keputusan pendukung (bukan ADR)

| # | Keputusan | Alasan |
| --- | --- | --- |
| K-1 | **Tidak menambah `vue-i18n`** | Kebutuhan sekarang hanya substitusi string + `:placeholder`. Menambah dependensi berarti menyentuh build, SSR, dan `types:check` tanpa manfaat. Bila nanti butuh plural/ICU, evaluasi ulang di dokumen ini. |
| K-2 | **Preset industri menyimpan slot → kalimat Inggris**, bukan teks bebas | Preset jadi tidak peka bahasa: `general` memilih `project => "Work"`, `software_house` memilih `project => "Projects"`. Terjemahannya datang dari kamus yang sama. |
| K-3 | **Perubahan skema hanya `users.locale`** | Diperlukan karena notifikasi queued dan email dirender di luar request (tidak bisa dibaca dari sesi). `teams.settings` sudah ada (D-04). |
| K-4 | **Preferensi tampilan dikirim sebagai prop `prefs`** | `current_team.settings` sengaja sudah tidak dikirim ke frontend (lihat `docs/implementation/google-analytics.md` §4 butir 3b). Jangan buka kembali JSON itu; kirim `prefs: { locale, currency, timezone }` terpilih. |

---

## 5. Desain Target

### 5.1 Kamus tunggal

Berkas & isi:

| Berkas | Isi | Contoh |
| --- | --- | --- |
| `lang/en.json` | kanonik, key = kalimat Inggris | `{ "Public template updated.": "Public template updated." }` |
| `lang/id.json` | terjemahan Indonesia | `{ "Public template updated.": "Template halaman publik diperbarui." }` |
| `lang/id/validation.php` + `auth.php`, `passwords.php`, `pagination.php` | pesan framework, dipublikasikan dari Laravel lalu diterjemahkan | `validation.required` → "Kolom :attribute wajib diisi." |

Aturan key:

- Kalimat Inggris, huruf besar di awal, diakhiri titik bila kalimat penuh; placeholder `:name`.
- **Bukan key bergaya namespace** (mis. `modules.project`). Laravel mencari key JSON sebagai string utuh, jadi titik tidak merusak — tetapi kalimat sebagai key membuat kamus bisa dibaca manusia dan memaksa terjemahan Inggris sebagai default yang wajar. Dijaga `DictionaryTest`.
- Tidak ada HTML di dalam string.
- Nilai tidak boleh kosong; key yang ada di `en.json` wajib ada di `id.json`.

Pemakaian:

- Backend: `__('Project updated.')`, `trans_choice('...', $count)`; `Carbon::translatedFormat()` setelah `App::setLocale()`.
- Frontend: `t('Project updated.')` dari `useTranslations()` (§5.3).
- Enum: `label()` mengembalikan `__('...')` sehingga payload `*Label` tetap sama bentuknya, tapi sudah terlokalisasi.
- **Plural:** bentuk jamak memakai pemisah `|` — server `trans_choice('1 project|:count projects', $n)`, klien `t('1 project|:count projects', { count: n })`. Teks tanpa angka tidak perlu bentuk jamak; jangan menulis "projects" untuk hitungan 1 tanpa aturan ini.
- **Log & exception internal tidak diterjemahkan.** Pesan `Log::*`, nama exception, dan pesan untuk developer tetap Inggris dan **tidak** lewat kamus; hanya teks yang dibaca pengguna yang masuk kamus. `__()` di `abort_unless()`/`ValidationException` tetap dipakai karena pesannya tampil ke pengguna.

### 5.2 Resolusi locale

`App\Support\Locale::resolve(Request $request): string` — dua konteks, karena cookie guest **tidak boleh** mengalahkan bahasa tenant di halaman publik:

**Ada tenant di request** (route `{current_team}`, `p/{team}`, `pay/{token}`):

1. `users.locale` (override per pengguna, hanya bila pengguna login di tenant itu)
2. `teams.settings.locale`
3. `config('tenancy.defaults.locale')` → `en`
4. `config('app.fallback_locale')` → `en`

**Tanpa tenant** (landing `Welcome`, halaman auth, `/platform/login`):

1. `users.locale` (operator platform yang sedang login)
2. `cookie('locale')` (pilihan guest, §5.12)
3. `config('tenancy.defaults.locale')` → `en`
4. `config('app.fallback_locale')` → `en`

Aturan:

- Nilai divalidasi terhadap daftar `config('tenancy.locales')` (`['en','id']`); nilai `.env`/DB/cookie yang tidak dikenal jatuh ke default, bukan error.
- **`config/tenancy.php`** ditambah `'locales'` (dibaca dari `TENANCY_LOCALES`, sekaligus saklar rilis — §5.15) dan `defaults.locale` berubah dari `id` → `en`. `timezone`/`currency`: lihat §5.14.
- Middleware `SetLocale`: `App::setLocale($locale)` + `Carbon::setLocale($locale)`. Dijalankan setelah resolusi tenant (route `{current_team}`) dan setelah resolusi tenant untuk route publik (`p/{team}`, `pay/{token}`).
- `App\Models\User` **mengimplementasikan** `Illuminate\Contracts\Translation\HasLocalePreference` → `preferredLocale()` = `$this->locale`. Notifikasi queued lalu dirender dalam bahasa penerima.
- Halaman publik (tanpa pengguna) memakai locale **tenant** — switcher bahasa pengunjung tidak ada di fase ini (OQ-TBU-02).
- Panel platform memakai locale operator (pengguna), fallback default.

Prop Inertia baru di `HandleInertiaRequests`:

| Prop | Ke isi | Kapan |
| --- | --- | --- |
| `locale` | locale aktif (`en`/`id`) | selalu (termasuk halaman publik) |
| `locales` | `[{value:'en',label:'English'}, {value:'id',label:'Bahasa Indonesia'}]` | selalu — daftar bahasa publik, dipakai switcher guest (§5.12) dan menu pengguna |
| `prefs` | `{ locale, currency, timezone }` dari tenant | hanya pengguna terautentikasi |
| `terms` | `{ project: "Work", lead: "Inquiries", … }` — English dictionary keys | setiap request yang punya tenant (dashboard **dan** halaman publik) |
| `industry` | preset aktif (`general`, `school`, …) atau `null` | request dengan tenant |
| `industries` | `[{value:'general',label:'General'}, …]` | selalu — daftar publik, dipakai form registrasi (§5.12) dan pemilih di Pengaturan |

### 5.3 Helper frontend

`resources/js/composables/useTranslations.ts`:

```ts
const { t, locale } = useTranslations();
t('Public template updated.');
t('Profile :name published.', { name: team.name });
```

- Kamus diimpor statis: `import en from '@lang/en.json'; import id from '@lang/id.json'` (alias `@lang` di `vite.config.ts` + `tsconfig.json`, `resolveJsonModule` sudah aktif).
- `locale` diambil dari `usePage().props.locale` — **tidak pernah** dari `navigator`.
- `t()` mengembalikan key bila entri tidak ada (jangan pernah `undefined` di template).
- Untuk kode non-komponen (`utils/formatters.ts`) tersedia `translate(key, locale, replace?)` murni.

### 5.4 Preset industri (label modul)

`config/industry_presets.php`:

```php
return [
    'slots' => ['project', 'lead', 'content', 'finance', 'invoice', 'portfolio', 'profile', 'task', 'tenant', 'member'],
    'presets' => [
        'general' => [
            'label' => 'General',
            'terms' => ['project' => 'Work', 'lead' => 'Inquiries', 'content' => 'Content', 'finance' => 'Finance',
                        'invoice' => 'Invoices', 'portfolio' => 'Showcase', 'profile' => 'Business profile', 'task' => 'Tasks',
                        'tenant' => 'Organization', 'member' => 'Members'],
        ],
        'software_house' => [ 'label' => 'Software house', 'terms' => [/* "Projects", "Leads / CRM", "Social content", … */] ],
        // agency, retail_umkm, school
    ],
];
```

Preset default **tidak** disimpan di berkas ini: satu sumbernya `config('tenancy.defaults.industry')` (`general`), dibaca `IndustryPreset::default()`.

Slot awal & usulan istilah (kata final = keputusan copy produk, lihat OQ-TBU-05):

| Slot | `general` (EN / ID) | `software_house` (EN / ID) | `agency` (EN / ID) | `retail_umkm` (EN / ID) | `school` (EN / ID) |
| --- | --- | --- | --- | --- | --- |
| `project` | Work / Pekerjaan | Projects / Proyek | Projects / Proyek | Work / Pekerjaan | Programs / Program |
| `lead` | Inquiries / Inquiry | Leads / CRM | Inquiries / Inquiry | Buyers / Calon Pembeli | Admissions / Pendaftaran |
| `content` | Content / Konten | Social Content / Konten Medsos | Content / Konten | Promotions / Promosi | Announcements / Pengumuman |
| `finance` | Finance / Keuangan | Finance / Keuangan | Finance / Keuangan | Cashflow / Kas | Finance / Keuangan |
| `invoice` | Invoices / Invoice | Invoices / Invoice | Invoices / Invoice | Invoices / Invoice | Invoices / Invoice |
| `portfolio` | Showcase / Galeri | Portfolio / Portofolio | Portfolio / Portofolio | Products / Produk | Gallery / Galeri |
| `profile` | Business Profile / Profil Usaha | Company Profile / Profil Perusahaan | Company Profile / Profil Perusahaan | Store Profile / Profil Toko | School Profile / Profil Sekolah |
| `task` | Tasks / Tugas | Tasks / Tugas | Tasks / Tugas | Tasks / Tugas | Tasks / Tugas |
| `tenant` | Organization / Organisasi | Company / Perusahaan | Agency / Agensi | Store / Toko | School / Sekolah |
| `member` | Members / Anggota | Team / Tim | Team / Tim | Staff / Staf | Staff / Staf |

Catatan slot `tenant`/`member` (TBU-PDR-08): dipakai untuk menu "Tim", judul halaman tim, sapaan email undangan, dan label peran. **`Team` di kode tetap `Team`** (ADR-02); yang berubah hanya kata yang tampil. `TeamRole::label()` tetap lewat kamus (Owner/Admin/Member → Pemilik/Admin/Anggota untuk ID, OQ-TBU-07), bukan lewat slot.

Catatan brand: header `Sidebar.vue` masih hardcoded `"Alfatech Office"` dan `"PT Alfatech Digital Solutions"` (baris ±228–233), dan pil status "OPERATIONAL PORTAL". Ketiganya **bukan** teks tenant: nama produk diambil dari `config('app.name')` (frontend: `app-config.ts` / prop `name` yang sudah dibagikan), nama tenant dari `currentTeam.name` (sudah ada), dan "Operational Portal" masuk kamus sebagai label produk. Tidak ada nama produk yang boleh di-hardcode di komponen tenant.

`App\Support\IndustryPreset`:

- `key(Team $team): string` → `teams.settings.industry` (tidak dikenal/kosong → default).
- `terms(Team $team): array<string,string>` → slot → kalimat Inggris terpilih (diterjemahkan pemanggil lewat `__()`/`t()`).
- `slots(): array` → daftar slot sah (dipakai test & validasi).

Aturan keras:

- Preset **tidak pernah** mengubah `features`, `limits`, `TeamPermission`, route, atau data.
- Slot yang tidak dikenal diabaikan, bukan error.
- Nilai disimpan di `teams.settings.industry` (tanpa migrasi).
- Pengaturan: route `PUT {current_team}/settings/industry`, butuh `TeamPermission::UpdateTeam` (sama seperti template & GA).

### 5.5 Registry menu tunggal

`resources/js/lib/modules.ts` — satu definisi modul:

```ts
export interface ModuleDefinition {
  key: 'dashboard' | 'projects' | 'leads' | 'profile' | 'portfolio' | 'contents'
     | 'finance' | 'invoices' | 'activity' | 'team' | 'settings' | 'billing' | 'whatsapp';
  icon: string;
  href: (slug: string) => string;
  feature?: string;          // entitlement key
  permission?: PermissionKey;
  requiresMultiUser?: boolean;
  termSlot?: string;         // label diambil dari terms[termSlot]
  labelKey?: string;         // atau dari kamus
}
```

`Sidebar.vue`, `TopNavbar.vue` (quick-nav + pencarian modul), dan `AdminLayout.vue` (`MODULE_NAMES`) membaca daftar ini — tiga definisi paralel hari ini dihapus (TBU-01/TBU-02).

### 5.6 Status, angka, dan tanggal

- `app/Enums/*::label()` → `__('...')`. Kontrak payload `statusLabel`/`roleLabel` tetap.
- `resources/js/utils/formatters.ts`:
  - `get*StatusBadge` → **hanya kelas warna** (`badgeClass('projectStatus', value)`); label dihapus dari sini (sumber tunggal: enum + kamus).
  - `formatMoney(amount, { locale, currency })`, `formatDate(iso, { locale, timeZone })`, `formatRelativeTime(iso, locale)`.
  - `formatRupiahShort` (satuan "Jt"/"Rb") hanya sah untuk `IDR`; untuk mata uang lain pakai `Intl.NumberFormat(locale, { notation: 'compact' })`.
- `timeZone` **wajib** dioper eksplisit (sudah begitu sekarang) supaya render Node SSR dan browser tidak berbeda.
- Nilai `locale`/`currency`/`timeZone` berasal dari prop `prefs` — bukan `Intl` default lingkungan.

### 5.7 Email, notifikasi, WhatsApp

- `User implements HasLocalePreference` (§5.2) mencakup `TeamInvitation`, `ContactMessageReceived`, `SubscriptionPaymentReminder`, `CustomerInvoiceReminder`.
- `translatedFormat('j F Y')` sekarang mengikuti locale penerima (hari ini menghasilkan bulan Inggris di kalimat Indonesia — TBU-05).
- `App\Support\WhatsApp\WhatsAppBot`: seluruh balasan lewat `__()` dengan **locale tenant** (bukan locale kontak). Template WhatsApp Meta tetap memakai `config('whatsapp.template.language')`.
- Subjek, sapaan, dan tautan aksi memakai kamus yang sama.

### 5.8 Halaman publik

- Locale = locale tenant.
- Template `Klasik`/`Modern`/`Editorial`/`Netral`, `company-profile.vue`, `invoice*.vue`, `PublicPageSeo`, `PublicSitemap` memakai kamus; label bagian ("Layanan", "Produk", "Galeri") memakai `terms` tenant.
- Switcher bahasa untuk **pengunjung** tidak dibuat di fase ini (OQ-TBU-02).

### 5.9 Panel platform, landing & harga

- Panel platform (5 halaman `pages/platform/**`): locale operator; default English.
- Landing & harga: konten berasal dari `platform_settings['landing']` (satu JSON, Indonesia). Supaya bisa dua bahasa **tanpa mengganggu data yang sudah diisi operator**:
  - `value` disimpan per locale: `{ "en": {…}, "id": {…} }`; `PlatformLanding::present($locale)` memilih locale aktif lalu fallback ke `en`, lalu ke `DEFAULTS`.
  - Nilai lama (satu bahasa, tanpa pembungkus locale) dibaca sebagai `id` (migrasi data sekali jalan, tanpa migrasi skema).
  - `DEFAULTS` disusun per locale.
- Harga & nama paket di `plans`/`config/billing.php` tidak diterjemahkan (nama produk + angka).

### 5.10 Perubahan skema (semua aditif)

| Perubahan | Jenis | Alasan |
| --- | --- | --- |
| `users.locale` `string(5)` nullable | kolom baru | override per pengguna; dibutuhkan notifikasi queued |
| `teams.settings.locale` | key JSON (sudah ada default-nya) | default tenant |
| `teams.settings.industry` | key JSON baru | preset label modul |
| `platform_settings.value` (landing) | perubahan **bentuk data**, bukan skema | konten dua bahasa (§5.9) |

Tidak ada rename, tidak ada drop (ADR-17).

### 5.11 Peta kosakata: nama internal vs label tampilan

Karena label modul berubah mengikuti preset, **nama internal tidak akan pernah cocok dengan label untuk semua tenant**. Preset `software_house` menampilkan "Projects", `school` menampilkan "Programs", `general` menampilkan "Work" — ketiganya membaca model `Project` yang sama. Jadi yang dibuang bukan nama internalnya, melainkan **anggapan bahwa nama internal adalah teks tampilan**.

Peta resmi (juga ditempel di [inventaris teks](tenant-backend-inventaris-teks.md) §9.4 dan glosarium README saat Tahap F):

| Slot `terms` | Nama internal (tetap) | Model / tabel | Route & nama route | Contoh label `general` / `software_house` / `school` |
| --- | --- | --- | --- | --- |
| `project` | Project | `Project` / `projects` | `/{team}/projects` (`projects.index`) | Work / Projects / Programs |
| `lead` | Lead | `Lead` / `leads` | `/{team}/leads` (`leads.index`) | Inquiries / Leads / Admissions |
| `content` | Content | `ContentItem` / `content_items` | `/{team}/contents` (`contents.index`) | Content / Social Content / Announcements |
| `finance` | Transaction | `Transaction` / `transactions` | `/{team}/transactions` (`transactions.index`) | Finance / Finance / Finance |
| `invoice` | CustomerInvoice | `CustomerInvoice` / `customer_invoices` | `/{team}/customer-invoices` | Invoices / Invoices / Invoices |
| `portfolio` | Portfolio | `PortfolioItem` / `portfolio_items` | `/{team}/portfolio` (`portfolio.index`) | Showcase / Portfolio / Gallery |
| `profile` | CompanyProfile | `CompanyProfile` / `company_profiles` | `/{team}/company-profile` | Business Profile / Company Profile / School Profile |
| `task` | Task | `Task` / `tasks` | `/{team}/tasks` (`tasks.index`) | Tasks / Tasks / Tasks |

Aturan yang membuat peta ini bekerja (supaya developer lain tidak tersesat):

1. **Nama internal tidak pernah muncul sebagai teks tampilan.** Tidak ada template yang menulis `{model}`/`{{ project }}` untuk label; semuanya `terms[slot]` atau kunci kamus.
2. **Jalur pencarian searah dan cepat:** lihat label di UI → cari kalimat itu di `config/industry_presets.php` → dapat slot (`project`) → cari slot itu di `resources/js/lib/modules.ts` (`termSlot`, `feature`, `permission`) atau di `Project` (`app/Models/Project.php`) / `config/plans.php` (`project_management`). Tidak perlu menebak.
3. **Satu komentar penunjuk, bukan penjelasan panjang.** Di model yang punya slot istilah cukup satu baris: `// Label UI: terms['project'] — lihat config/industry_presets.php`. Jangan menyalin daftar label ke komentar (akan basi).
4. **Test memakai nama internal.** Nama test & helper tetap `ProjectTest`, `projects.index`; assertion memakai `__('Projects')`/`terms` sehingga tidak ada kosakata kedua di test.
5. **Dilarang menyamakan nama internal dengan salah satu preset.** Rename ke "Proyek" sama salahnya dengan rename ke "Program"; keduanya mengunci kode ke satu industri.
6. **Kosakata kontrak data tidak disentuh:** `Feature` key (`project_management`, `lead_management`) tersimpan di `tenant_addons.feature`, `activity_logs.entity_type` (`project`, `lead`), dan nilai enum di kolom (`development`, `project_income`) — semuanya tetap. Label boleh berubah; nilai tersimpan tidak.

**Kebocoran yang tetap diterima** (bukan bug, catat di peta di atas):

- **URL admin** `/{team}/projects` masih memakai nama internal dan terlihat di address bar. Diputuskan diterima: URL hanya untuk staf tenant, halaman publik tidak memuat nama modul (`/p/{team}`), dan mengubah path berarti di luar `copy-only` + merusak bookmark member (OQ-TBU-08).
- **`activity_logs.action`** baris lama tersimpan sebagai kalimat Indonesia dan tetap tampil apa adanya; entri baru ditulis sebagai kunci Inggris (§9.3 inventaris).
- **Nama berkas ekspor** (`laporan-<bulan>.csv`) dan judul kolomnya ikut kamus di Tahap D — slug nama berkas boleh tetap generik.

### 5.12 Halaman auth, bahasa guest, dan email ke non-pengguna

**Guest (belum login).** Default produk `en` sementara pasar utama Indonesia, jadi harus ada jalan keluar sebelum login (TBU-PDR-06):

- Switcher bahasa tampil di landing (`resources/js/pages/Welcome.vue`), semua layout auth (`resources/js/layouts/auth/*`), dan `/platform/login`.
- Pilihan dikirim ke route `POST /locale` (tanpa auth, di-throttle) → set cookie `locale` (1 tahun, same-origin) → redirect kembali.
- Cookie **tidak pernah** mengalahkan bahasa tenant di halaman publik (§5.2).
- Registrasi self-service yang berhasil: tenant baru menyimpan `teams.settings.locale` = locale yang sedang aktif (bahasa yang dilihat saat mendaftar berlanjut ke dashboard), `users.locale = null`, `teams.settings.industry` = field "jenis usaha" (kosong → `general`) (TBU-PDR-07).
- Tidak ada deteksi otomatis `Accept-Language` (non-tujuan).

**Halaman auth.** 7 halaman `pages/auth/*` (Login, Register, ForgotPassword, ResetPassword, ConfirmPassword, TwoFactorChallenge, VerifyEmail) + `pages/platform/auth/Login.vue` + 3 layout auth: semua teks masuk kamus; tombol/pesan Fortify yang tampil ikut kamus.

**Pesan framework.** `lang/id/auth.php`, `passwords.php`, `validation.php`, `pagination.php`. Notifikasi framework (reset password, verifikasi email) memakai locale penerima karena `User implements HasLocalePreference`.

**Email ke non-pengguna.** `CustomerInvoiceReminder` dikirim ke `customer_email` milik pelanggan tenant lewat `Notification::route('mail', $email)` — bukan model `User`, jadi `HasLocalePreference` **tidak berlaku**. Locale wajib di-set eksplisit dari tenant (`->locale()` / `App::setLocale()` sebelum render). Aturan umum:

| Penerima | Contoh | Locale |
| --- | --- | --- |
| Pengguna berakun | `TeamInvitation`, `ContactMessageReceived`, `SubscriptionPaymentReminder`, reset password | `users.locale` → tenant → default (otomatis) |
| Penerima tanpa akun (pelanggan tenant, kontak) | `CustomerInvoiceReminder` ke `customer_email`, balasan bot WhatsApp | **locale tenant**, di-set eksplisit |
| Pengunjung halaman publik | halaman `p/{team}`, `pay/{token}` | **locale tenant** |

### 5.13 SEO dwibahasa dan atribut bahasa dokumen

- `<html lang>` di `resources/views/app.blade.php` sudah membaca `app()->getLocale()` → benar saat SSR setelah `SetLocale`. Saat pengguna mengganti bahasa tanpa reload, klien wajib memperbarui `document.documentElement.lang` dari prop `locale`.
- `PublicPageSeo` ditambah `og:locale` (`en_US` / `id_ID`) dan JSON-LD `inLanguage` yang sama dengan locale tenant.
- Halaman publik tetap **satu bahasa per render** (bahasa tenant); tidak ada URL berbahasa atau `hreflang` di fase ini (OQ-TBU-03).
- Bahasa konten (profil, portofolio, produk) tetap milik tenant dan **tidak** diterjemahkan — meta description yang dibangun dari isi tenant memakai teks tenant apa adanya; hanya kalimat bawaan sistem yang lewat kamus.

### 5.14 Mata uang, zona waktu, dan angka

- **Mata uang dikunci `IDR`** (TBU-PDR-09): ADR-07 menyimpan uang sebagai integer rupiah tanpa subunit, sehingga pilihan mata uang lain belum bisa dibenarkan. Setting `currency` tidak ditampilkan di UI; nilainya tetap dari `config('tenancy.defaults.currency')`.
- **Zona waktu**: `teams.settings.timezone` mulai dibaca di Tahap D8 bersama `locale` (format tanggal di tabel & dashboard memakai `prefs.timezone`), default `Asia/Jakarta`. Nilai harus termasuk daftar zona waktu valid PHP; tidak ada pemilih zona waktu di UI sampai OQ-TBU-06 diputuskan.
- **Angka**: pemisah ribuan & desimal mengikuti locale lewat `Intl.NumberFormat` (Indonesia `1.000`, Inggris `1,000`); jangan hardcode `.` atau `,`. `formatRupiah` tetap ada sebagai nama domain uang rupiah, tetapi menerima `locale`.
- `formatRupiahShort` ("Jt"/"Rb") hanya untuk `IDR` dan hanya cocok untuk locale Indonesia; gunakan `Intl` `notation: 'compact'` untuk locale lain.

### 5.15 Saklar rilis dan rollback

- `config/tenancy.php` mendapat `'locales'` dari env `TENANCY_LOCALES` (default `en,id`). Daftar ini **sekaligus saklar rilis**: nilai pertama = default, lokale yang tidak ada di daftar tidak bisa dipilih dan diabaikan saat resolusi.
- Urutan rilis: (1) mulai `TENANCY_LOCALES=id` (perilaku sama seperti sekarang, switcher disembunyikan), (2) setelah Tahap D selesai ubah ke `en,id` dan tampilkan switcher, (3) Tahap F menjalankan backfill (§13).
- Rollback = ubah `TENANCY_LOCALES` kembali ke `id` lalu `php artisan config:clear` — tidak perlu deploy ulang kode dan tidak menyentuh data.
- Konsekuensi: jangan menaruh nilai locale di cache yang tidak sadar-tenant (`TenantCache`) dan jangan cache halaman respons yang bergantung cookie `locale` (belum ada page cache; jangan ditambahkan tanpa variasi cookie).

---

## 6. Tahap & Langkah

Urutan wajib: **A → B → C → D → E → F**. Setiap tahap = satu PR fokus; jangan mencampur dengan rename domain atau pekerjaan gelombang 2 lain.

### Tahap A — Fondasi bahasa di server (±1 hari AI) — **Selesai 2027-01-02**

**Tujuan:** locale bisa ditentukan, disimpan, dan dipakai di backend — tanpa mengubah tampilan.

- [x] A1. Migrasi aditif: `users.locale` nullable + cast/fillable di `User`. (`2027_01_02_000001_add_locale_to_users_table.php`, `User::$locale`, `#[Fillable]`)
- [x] A2. `App\Support\Locale` (resolusi dua konteks — ada tenant / tanpa tenant termasuk cookie guest, memvalidasi terhadap `config('tenancy.locales')`, §5.2).
- [x] A3. `config/tenancy.php`: tambah `locales` (env `TENANCY_LOCALES`, §5.15), ubah `defaults.locale` → `en`, tambah `defaults.industry` → `general`; label switcher di `tenancy.locale_labels`. `.env.example` mendokumentasikan `TENANCY_LOCALES=en,id`.
- [x] A4. Middleware `SetLocale` di grup `web` (mencakup route tenant, publik, guest/platform); `Carbon::setLocale()` ikut diset. Cookie `locale` dikecualikan dari enkripsi seperti `appearance`/`sidebar_state`.
- [x] A5. `User implements HasLocalePreference` → `preferredLocale()` (nilai tak dikenal → `null`, jatuh ke locale request).
- [x] A6. Prop Inertia `locale`, `locales`, `prefs` di `HandleInertiaRequests`; `prefs` = `{locale, currency, timezone}` tenant (bukan `current_team.settings`).
- [x] A7. `lang/en.json` + `lang/id.json` (kosong) dan `lang/id/{validation,auth,passwords,pagination}.php` (pesan framework Indonesia).
- [x] A8. Alias `@lang` (Vite + tsconfig) + `useTranslations()` + `translate()`, termasuk bentuk jamak `1 project|:count projects` (§5.1).
- [x] A9. `tests/Unit/DictionaryTest.php`: paritas `en`↔`id`, nilai tidak kosong, key bukan gaya namespace, bentuk jamak seimbang, literal `__(`/`t(` wajib terdaftar (allowlist awal: `tests/Fixtures/legacy-translation-keys.json`, 118 key Indonesia lama; entri yang sudah diterjemahkan wajib dihapus).
- [x] A10. Test saklar rilis ada di `LocaleResolutionTest::test_the_release_switch_limits_the_allowed_locales` (+ normalisasi daftar locale).

**Acceptance:** request tenant dengan `users.locale='id'` menghasilkan `app()->getLocale() === 'id'` dan `lang/id.json` terbaca; tanpa kolom terisi jatuh ke default `en`; SSR dan klien menerima `locale` yang sama; `php artisan test --filter=Locale` hijau.

**Catatan implementasi:** test baru `tests/Feature/Locale/LocaleResolutionTest.php` dan `LocaleSharedPropsTest.php`. Test regresi yang disesuaikan: `TenantSettingsTest` (default `locale` kini `en`). Verifikasi Tahap A: `php artisan test --filter='Locale|Dictionary'` hijau (18 test), regresi terarah 67 test hijau, PHPStan 0 error, Pint bersih, `npm run types:check`, `npm run build`, `npm run build:ssr` bersih. **Full suite** dijalankan terpisah di akhir sesi (permintaan pemilik produk).

### Tahap B — Kamus frontend & shell tenant (±2 hari) — **Selesai 2027-01-02**

**Tujuan:** kerangka aplikasi tenant (sidebar, topbar, layout, menu pengguna) dwibahasa dan definisi menunya satu.

- [x] B1. `resources/js/lib/modules.ts` — registry tunggal `MODULES` + `moduleLabel()` + `moduleForPath()` (longest-prefix, jadi `/settings/billing` terbaca "Paket saya").
- [x] B2. `Sidebar.vue`, `TopNavbar.vue`, `AdminLayout.vue` membaca registry + `t()`; tiga definisi lama (`navItems`, `modules`, `MODULE_NAMES`) dihapus. `terms` belum ada — parameter itu baru diisi di Tahap C.
- [x] B3. `UserMenuPanel.vue` → `t()`. `Modal.vue` dan `Breadcrumbs.vue` tidak memuat teks tampil (hanya aria/isi dari props) → tidak ada perubahan; `AppHeader.vue` tidak dipakai shell tenant.
- [x] B4. Route `PATCH /settings/profile/locale` (`Settings\LocaleController`, `profile.locale.update`) + `PUT {current_team}/settings/locale` (`SettingsController::updateLocale` + `UpdateTenantLocaleRequest`, permission `UpdateTeam`, nama `settings.locale`). Nilai `null` menghapus override pengguna.
- [x] B5. Switcher bahasa di `UserMenuPanel.vue` (per pengguna + opsi "Pakai bahasa tenant") dan kartu **Bahasa** di `admin/settings/Index.vue` (default tenant, props `tenantLocale` + `canUpdateLocale`).
- [x] B6. Test: `tests/Feature/Locale/LocalePreferenceTest.php` (set/clear override, nilai asing ditolak, guest ditolak, cookie guest) dan `TenantLocaleSettingTest.php` (owner boleh, member 403, nilai asing ditolak, props kartu). `LocaleSharedPropsTest` disesuaikan: `locales` kini juga dikirim ke guest.
- [x] B7. Route `POST /locale` (`App\Http\Controllers\LocaleController`, throttle 30/menit) + cookie `locale` (dikecualikan dari enkripsi) + `components/LanguageSwitcher.vue` dipasang di landing (`Welcome.vue`), `layouts/auth/AuthSimpleLayout.vue`, dan `pages/platform/auth/Login.vue`.

**Acceptance:** mengganti bahasa di menu pengguna mengubah seluruh shell tanpa reload penuh dan tersimpan di `users.locale`; menghapus override mengembalikan ke default tenant; tidak ada lagi label modul yang didefinisikan di dua tempat.

**Catatan implementasi:**
- `locales` (daftar bahasa) di-share ke semua pengunjung — bukan hanya pengguna login — karena switcher guest membutuhkannya; `prefs` tetap hanya untuk pengguna dengan tenant (§5.2).
- Brand hardcoded `Sidebar.vue` ikut diselesaikan di sini (nama produk dari prop `name`, nama tenant dari `currentTeam`, "Operational Portal" dari kamus) — bagian brand dari C7.
- `phpunit.xml` mem-pin `TENANCY_LOCALES=en,id` supaya suite tidak bergantung pada `.env` developer (`.env` lokal berisi `en,id`; produksi tetap `id` selama Tahap A–D, §13).
- Kamus bertambah 36 entri (label 14 modul + teks shell + 3 pesan controller). Verifikasi: test Locale/Dictionary/regresi terarah hijau, PHPStan 0 error, Pint bersih, `npm run types:check`, `npm run build`, `npm run build:ssr` bersih, `vp check` bersih untuk `resources/js`, `lang`, `tests/Fixtures`.
- **Full suite** tetap ditunda ke akhir sesi.

### Tahap C — Preset industri & istilah modul (±2 hari) — **Selesai 2027-01-02**

- [x] C1. `config/industry_presets.php` (`slots` + 5 preset: `general`, `software_house`, `agency`, `retail_umkm`, `school`) + `App\Support\IndustryPreset` (`key()`, `default()`, `terms()`, `slots()`, `keys()`, `options()`, `isValid()`).
- [x] C2. Prop bersama `terms` (English dictionary keys) + `industry` + `industries` di `HandleInertiaRequests`; `terms` dikirim ke setiap request yang punya tenant — dashboard **dan** halaman publik.
- [x] C3. Route `PUT {current_team}/settings/industry` (`settings.industry`, `UpdateTenantIndustryRequest`, permission `UpdateTeam`) + kartu **Jenis usaha** di Pengaturan + pemilih ringkas di langkah onboarding Basic pada dashboard (hanya bila `canUpdateTeam`).
- [x] C4. Menu (sidebar + quick-nav), breadcrumb/judul layout (`AdminLayout`) dan tautan "Tim" di menu akun memakai `terms`. **Judul & metrik di dalam halaman modul tetap dikerjakan di Tahap D (D1–D7)** — file halamannya belum dimigrasi.
- [x] C5. `AlfatechDemoSeeder`: tenant `alfatech` → `software_house` + `locale: id`. Dua tenant demo lain tidak dibuat (tidak ada seeder tenant lain); preset lain diuji lewat `IndustryPresetSettingsTest`/`RegistrationPresetTest`, dan bisa dipilih dari Pengaturan.
- [x] C6. Test: `tests/Unit/IndustryPresetTest.php` (fallback preset, semua slot terisi, slot asing diabaikan, **setiap label & istilah ada di kamus**) + `tests/Feature/IndustryPreset/IndustryPresetSettingsTest.php` (owner boleh, member 403, nilai asing ditolak, `features`/`permissions`/data tidak berubah, props `terms` di dashboard & halaman publik) + `RegistrationPresetTest.php`.
- [x] C7. Slot `tenant` & `member` ada di config dan terisi di semua preset; **`member` sudah dipakai** (menu "Tim" + tautan menu akun). `tenant` & `task` disiapkan untuk dipakai di Tahap D7 (judul halaman tim) dan E3 (sapaan undangan/email). _(Brand hardcoded `Sidebar.vue` sudah selesai di Tahap B.)_
- [x] C8. Field **Business type** (opsional) di `pages/auth/Register.vue` + `CreateNewUser`: menyimpan `teams.settings.industry` **dan** `teams.settings.locale` = bahasa halaman saat mendaftar (§5.12).

**Acceptance:** tenant `general` tidak melihat kata "Proyek", "Leads / CRM", "Portofolio", "Konten Medsos" di menu/breadcrumb; tenant `software_house` tetap melihat kosakata lamanya. Judul di dalam halaman modul menyusul di Tahap D.

**Catatan implementasi:**
- Kamus bertambah 31 entri (5 label preset + 20 istilah slot + 6 teks UI). `IndustryPresetTest` menjaga agar label/istilah preset tidak pernah lolos dari kamus.
- `industry_presets.php` tidak menyimpan `default`; satu sumbernya `config('tenancy.defaults.industry')` (§5.4 diperbarui).
- `industries` di-share ke semua pengunjung (form registrasi butuh), sama seperti `locales`; `industry` dan `terms` hanya terisi bila ada tenant.
- Verifikasi: `php artisan test --filter='IndustryPreset|Dictionary|Locale|RegistrationTest'` hijau (53 test, 1705 assertion), regresi seeder/shell 55 test hijau, PHPStan 0 error, Pint bersih, `npm run types:check`, `npm run build` bersih, `vp check` bersih untuk `resources/js`, `lang`, `tests/Fixtures`.

### Tahap D — Migrasi teks 13 halaman modul (±3 hari)

Per halaman: pindahkan literal ke kamus, ganti label status ke `*Label` dari resource, selesaikan `id` + `en`.

- [x] D1. Dashboard (`admin/dashboard/Index.vue`, 2027-01-02): seluruh teks tampil lewat `t()` (80+ string), metrik memakai `terms` (`Active :project`, `Pipeline :lead`, `:content schedule`, `Running :project…`, nama kolom ekspor), nama bulan memakai `Intl.DateTimeFormat(locale)` (array `MONTH_NAMES` Indonesia dihapus), nominal/tanggal/relatif memakai `useFormat()`, header + ringkasan + nama berkas CSV ikut kamus. `DashboardController` tidak berubah (props `*Label` sudah dari enum).
- [x] D2. Profil Perusahaan (`admin/company-profile/Edit.vue`, 2027-01-02): seluruh teks lewat `t()`, judul memakai `terms.profile` (`CMS :profile`, `:profile Resmi`), placeholder/label/aria ikut kamus; pesan flash `CompanyProfileController` pindah ke key Inggris (`Company profile updated.`) dan dihapus dari allowlist legacy.
- [x] D3. Portofolio (`admin/portfolio/Index.vue`) dan Proyek + Tugas (`admin/projects/Index.vue`, `TaskController`). **Portofolio selesai 2027-01-02** (`:portfolio` + `terms.portfolio` di judul/katalog/tombol/konfirmasi/ekspor; default form `category`/`technologies` dikosongkan agar tidak memihak software house; flash `PortfolioItemController` → `Portfolio added/updated/deleted.`). **Proyek + Tugas selesai 2027-01-02**: seluruh teks halaman lewat `t()` (tab status, opsi urut, opsi status, modal, ekspor CSV, pesan WhatsApp), `terms.project` dipakai di judul/label/konfirmasi hapus, default form `project_value`/`technologies` dinolkan/dikosongkan; `ProjectStatus`/`TaskStatus`/`TaskPriority` `label()` → `__()` (key Inggris) dan flash `TaskController` → `Task added/updated/deleted.`.
- [x] D4. Leads/CRM (`admin/leads/Index.vue` + dialog konversi + pesan flash `LeadController`). **Selesai 2027-01-02**: seluruh teks papan Kanban & tabel lewat `t()` (`terms.lead` di judul/label/tombol/konfirmasi, `terms.project` di tombol konversi), kolom Kanban dan opsi status jadi `computed` agar ikut bahasa aktif, `LeadStatus::label()` → `__()`, flash `LeadController` → key Inggris, default form (`estimated_value` 30 juta → 0, `next_follow_up` 'Besok' → kosong, sumber 'Website Alfatech' → kosong) dan `technologies` proyek hasil konversi (`['React','Node.js','PostgreSQL']` → `[]`) dibersihkan. Helper baru `IndustryPreset::label($team, $slot, $fallback)` menerjemahkan istilah preset untuk pesan/record yang dibuat server; nama proyek hasil konversi kini `:project :company` mengikuti kosakata tenant.
- [x] D5. Konten (`admin/content/Index.vue` + `ContentItemController` + `ContentStatus`). **Selesai 2027-01-02**: seluruh teks kalender/kanban/daftar/modal lewat `t()` dengan `terms.content` di judul, tombol, konfirmasi hapus dan pencarian; `ContentStatus::label()` → `__()` (ID: `Ide/Draft/Review/Disetujui/Terjadwal/Terbit`), flash `ContentItemController` → `Content added/updated/deleted.`; default form (`content_type` 'Carousel Infografis'/'Reels / Video Singkat', `scheduled_at` 'Besok, 10:00 WIB') dikosongkan. `ContentPlatform::label()` tetap nama merek (tidak perlu kamus).
- [x] D6. Keuangan (`admin/finance/Index.vue`) + Invoice pelanggan (`admin/customer-invoices/Index.vue`). **Selesai 2027-01-02**: kedua halaman memakai `t()` + `useFormat()` (`terms.finance`/`terms.invoice`/`terms.project` di judul, tab, tabel, modal, konfirmasi); `TransactionCategory`/`TransactionType`/`CustomerInvoiceStatus` `label()` → `__()`; flash `TransactionController`/`CustomerInvoiceController` → key Inggris; helper `formatDateId` lokal di halaman invoice (locale `id-ID` hardcoded) dihapus dan diganti `date()` dari `useFormat()`; default nominal form (`15/10 juta`, `1 juta`) dinolkan.
- [x] D7. Tim, Pengaturan, Paket saya, WhatsApp, Log Aktivitas (`admin/team`, `admin/settings/*`, `admin/activity-logs`). **Selesai 2027-01-02**: keempat halaman + 4 komponen modal tim (`InviteMemberModal`, `RemoveMemberModal`, `EditMemberProfileModal`, `CancelInvitationModal`) lewat `t()` dengan `terms.member`/`terms.tenant`/`terms.lead`; `ActivityEntityType`, `Feature`, `PublicTemplate`, `SubscriptionStatus`, `BillingInterval`, `InvoiceStatus`, `PaymentStatus` `label()` → `__()`; helper format lokal (`formatRupiah`/`formatDate` di `Billing.vue`, `formatDateId`/`formatTimeAgo` di `activity-logs`) diganti `useFormat()`.
- [x] D7a. **Log aktivitas dwibahasa**: `ActivityObserver` kini menulis template kunci Inggris (`action` = `Added :entity`, `details` = `:entity created: <nama>`) dan `ActivityLogResource` menerjemahkannya saat render (`ActivityEntityType::label()` + kamus `:entity created/updated/deleted`); baris lama berbahasa Indonesia tampil apa adanya karena kunci yang tidak ada di kamus dikembalikan utuh, dan `ActivityAction::fromActionString()` tetap mengenali kata kerja lama (`Menambahkan/Memperbarui/Menghapus`) sehingga warna badge tidak hilang.
- [x] D8. `utils/formatters.ts` (2027-01-02): peta label duplikat **dihapus** — helper status sekarang hanya kelas (`projectStatusClass`, `contentStatusClass`, `customerInvoiceStatusClass`, `leadStatusClass`, `activityActionClass`), label diambil dari `statusLabel` server. Fungsi format baru menerima `locale`/`currency`/`timeZone` (`formatMoney`, `formatMoneyShort`, `formatDate`, `formatDateTime`, `formatRelativeTime`) + composable `useFormat()` yang membaca `locale` dan `prefs`. Helper lama (`formatRupiah`, `formatDateId`, `formatTimeAgo`, …) ditandai `@deprecated`; **penghapusannya digeser ke Tahap E** karena `public/invoice*.vue` (E2) dan halaman panel platform (E4) masih memakainya.

**Catatan D8:** 8 berkas ikut menyesuaikan ke helper kelas saja (dashboard, projects, leads, content, customer-invoices, activity-logs, `public/invoice.vue`, `public/invoice-status.vue`); `customer-invoices` memakai `invoice.statusLabel` dari resource. Verifikasi: `npm run types:check`, `npm run build`, `vp check` hijau.

**Catatan D1:** kamus bertambah 82 entri (total 149). Verifikasi: `DictionaryTest` hijau (memastikan semua literal `t()` dashboard terdaftar di `lang/en.json`), `npm run types:check`, `npm run build`, `vp check` bersih, pemindai teks Indonesia di template dashboard = 0 baris.

**Catatan D2 + D3 (portofolio):** kamus kini 240 entri; allowlist legacy turun dari 118 → 114 key (4 pesan flash controller dipindah ke key Inggris). Verifikasi: `php artisan test --filter='Dictionary|PortfolioItem|CompanyProfile'` hijau (55 test, 5.349 assertion), `npm run types:check`, `npm run build`, `vp check` bersih, pemindai sisa teks Indonesia di kedua halaman = 0 baris.

**Catatan D3 (proyek + tugas):** kamus 240 → 305 entri; allowlist legacy 114 → 111 key (`Tugas ditambahkan/diperbarui/dihapus.` pindah ke key Inggris). Label enum `ProjectStatus`, `TaskStatus`, `TaskPriority` kini lewat `__()` sehingga `statusLabel`/`priorityLabel` dari resource otomatis ikut bahasa aktif (ID: `Lead/Negosiasi/Deal/Pengembangan/Review/Selesai/Dibatalkan`, `Belum dikerjakan/Dikerjakan/Review/Selesai`, `Rendah/Sedang/Tinggi`). Default form proyek (`project_value` 35 juta → 0, `technologies` 'React, TypeScript, Tailwind CSS' → kosong) menghilangkan bias software house; nama berkas ekspor jadi `project-export-<tanggal>.csv`. Verifikasi: `php artisan test --filter='Dictionary|Project|Task|PortfolioItem|CompanyProfile'` hijau (83 test, 6.856 assertion), `npm run types:check`, `npm run build`, `vp check resources/js lang tests/Fixtures` bersih, `pint --dirty` lolos, pemindai sisa teks Indonesia di halaman proyek = 0 baris.

**Catatan D4 (leads/CRM):** kamus 305 → 378 entri; allowlist legacy 111 → 101 key (10 key `LeadController` pindah ke key Inggris). Verifikasi: `php artisan test --filter='Dictionary|Lead|Project|Task|PortfolioItem|CompanyProfile|IndustryPreset'` hijau (122 test, 8.572 assertion), `npm run types:check`, `npm run build`, `vp check resources/js lang tests/Fixtures` bersih, `pint --dirty` lolos, pemindai sisa teks Indonesia di halaman leads = 0 baris.

**Catatan D5 (konten):** kamus 378 → 411 entri; allowlist legacy 101 → 98 key. Verifikasi: `php artisan test --filter='Dictionary|Content|Project|Lead'` hijau (65 test, 8.986 assertion), `npm run types:check`, `npm run build`, `vp check resources/js lang tests/Fixtures` bersih, `pint --dirty` lolos, pemindai sisa teks Indonesia di halaman konten = 0 baris.

**Catatan D6 (keuangan + invoice pelanggan):** kamus 411 → 518 entri; allowlist legacy 98 → 83 key (3 flash transaksi + 12 pesan invoice). Verifikasi: `php artisan test --filter='Dictionary|Transaction|CustomerInvoice|Invoice|Finance'` hijau (144 test, 11.938 assertion), `npm run types:check`, `npm run build`, `vp check resources/js lang tests/Fixtures` bersih, `pint --dirty` lolos, pemindai sisa teks Indonesia di kedua halaman = 0 baris.

**Catatan D7 (tim, pengaturan, paket, WhatsApp, log aktivitas):** kamus 518 → 708 entri; allowlist legacy 83 → 73 key (`ProjectController`, `SettingsController`, `TenantTeamController`, `WhatsAppSettingsController` ikut pindah); `DictionaryTest` hijau. Tiga hal yang perlu diketahui reviewer: (1) `activity_logs.action`/`details` berubah bentuk untuk baris **baru** (template kunci Inggris) — baris lama tidak dimigrasikan dan tetap tampil seperti dulu (§5.11); (2) `Feature`/`SubscriptionStatus`/`InvoiceStatus`/`BillingInterval`/`PublicTemplate`/`PaymentStatus` dipakai bersama panel platform, jadi label panel platform sementara tampil Inggris sampai E4 menambahkannya ke kamus; (3) seeder demo (`AlfatechDemoSeeder::seedActivityLogs`) tetap menulis kalimat Indonesia sebagai data contoh — tenant demo memakai locale `id` sehingga konsisten, dan backfill tenant lama memang Tahap F4. Test yang menyesuaikan ekspektasi label: `DashboardTest`, `BasicPlanJourneyTest`, `PlatformTenantTest`, `ActivityLogTest`, `ActivityActionTest`. Verifikasi: `php artisan test --filter='Dictionary|Team|Settings|ActivityLog|Billing|Locale|IndustryPreset|WhatsAppOptOut'` hijau (321 test, 16.239 assertion), `npm run types:check`, `npm run build`, `vp check resources/js lang tests/Fixtures` bersih, `pint --dirty` lolos.

**Catatan D — ringkasan Tahap D:** 13 halaman modul, 4 modal tim, 9 enum, 12 controller/observer/resource; kamus 240 → 708 entri; allowlist legacy 114 → 73 key. Helper format lama masih ada (dipakai halaman publik & platform) dan dihapus di Tahap E.

**Catatan E2 + E7:** kamus 708 → 875 entri; allowlist legacy 72 → 71 key. Verifikasi tiap batch: `php artisan test --filter='Dictionary|PublicCustomerInvoice|Invoice'` (129 test) dan `--filter='Dictionary|Auth|Password|TwoFactor|Passkey|Login|Registration|TeamInvitation'`/`…|Profile|Security|Appearance|Settings'` hijau, `npm run types:check`, `npm run build`, `vp check resources/js lang tests/Fixtures` bersih, `pint --dirty` lolos.

**Catatan E4 (panel platform):** kamus 875 → 992 entri; allowlist legacy 71 → 57 key. Karena label `Feature`/`SubscriptionStatus`/`InvoiceStatus`/`BillingInterval` sudah lewat kamus sejak D7, panel platform kini menampilkan label sesuai bahasa aktif (ID tetap seperti sebelumnya). Verifikasi: `php artisan test --filter='Dictionary|Platform'` hijau (84 test, 21.328 assertion), `npm run types:check`, `npm run build`, `vp check resources/js lang tests/Fixtures` bersih, `pint --dirty` lolos.

**Catatan E1 + E8 (halaman publik & SEO):** kamus 992 → 1.057 entri; allowlist legacy 57 → 56 key. Teks template publik yang dulunya ditulis untuk software house dinetralkan memakai kamus (mis. `Karya & Proyek` → `Work & projects`, `Masuk Admin` → `Admin login`) tanpa mengubah data tenant. Satu ekspektasi test menyesuaikan kalimat fallback meta description: `PublicCompanyProfileTest`. Verifikasi: `php artisan test --filter='Dictionary|Public|Seo|Contact'` hijau (102 test, 23.147 assertion), `npm run types:check`, `npm run build`, `vp check resources/js lang tests/Fixtures` bersih, `pint --dirty` lolos.

**Catatan E3 + E5 + E6:** kamus 1.057 → 1.107 entri; allowlist legacy 56 → 36 key. Test yang menyesuaikan: `WhatsAppBotTest` (balasan bot kini lewat kamus; `next_follow_up` null), `PlatformLandingSeederTest` + `PlatformLandingEditorTest` (payload `{locale, …}`), `LandingPageTest` (`save('en', …)`). Verifikasi akhir Tahap E: `php artisan test` penuh **862 test / 27.603 assertion hijau**, PHPStan **0 error**, Pint bersih, `npm run types:check` bersih, `npm run build` bersih, `vp check resources/js lang tests/Fixtures` bersih (markdown `docs/**` masih baseline lama).

**Catatan Tahap F:** `TeamRole::label()` akhirnya lewat kamus (OQ-TBU-07) sehingga `role_label` di halaman Tim dan badge peran di Pengaturan ikut bahasa aktif; key `Owner` dipakai khusus untuk peran (ID `Pemilik`), sedangkan kolom "penanggung jawab" di halaman konten memakai key baru `Person in charge`. Kamus 1.107 → 1.110 entri. Verifikasi: `php artisan test` penuh **872 test hijau**, PHPStan 0 error, Pint bersih, `npm run types:check`, `npm run build`, `npm run build:ssr`, `vp check resources/js lang tests/Fixtures` bersih.

**Acceptance (per halaman):** `grep` template tidak menemukan teks tampil literal; kedua bahasa lengkap; `npm run types:check` & `npm run build` bersih; test halaman terkait hijau setelah assertion disesuaikan.

### Tahap E — Halaman publik, auth, email, panel platform, landing (±3 hari)

- [x] E1. Template publik (`pages/public/templates/*.vue`, `company-profile.vue`) + `PublicPageSeo` + `PublicSitemap` + form kontak. **Selesai 2027-01-02**: keempat template (`Klasik`, `Netral`, `Modern`, `Editorial`) memakai `t()` untuk seluruh teks antarmuka (nav, seksi, tombol, aria-label, placeholder, pesan terkirim, dialog); label nav dari `const` di script memakai `t()`, nama sosial & kategori milik tenant tidak diterjemahkan; fallback meta description `PublicPageSeo` → key Inggris; flash `PublicContactController` → key Inggris. `PublicSitemap` hanya berisi URL, tidak ada teks.
- [x] E2. Halaman invoice publik (`invoice.vue`, `invoice-status.vue`, `invoice-receipt.vue`) + `PublicCustomerInvoiceController`. **Selesai 2027-01-02**: ketiga halaman memakai `t()` + `useFormat()` (`money`/`date`) sehingga `formatRupiah`/`formatDateId` tidak lagi dipakai di sini; bahasa mengikuti `teams.settings.locale` karena `Locale::team()` sudah membaca `invoiceToken`; flash gagal-buat-link → key Inggris. **Helper lama belum dihapus** karena panel platform (E4) masih memakainya.
- [x] E3. Notifikasi (4 kelas: pengguna berakun memakai `HasLocalePreference`; `CustomerInvoiceReminder` ke `customer_email` wajib di-set eksplisit dari tenant) + `WhatsAppBot` + `ContactMessageReceived` (§5.7, §5.12). **Selesai 2027-01-02**: 3 notifikasi berbahasa Indonesia (`SubscriptionPaymentReminder`, `CustomerInvoiceReminder`, `ContactMessageReceived`) → key Inggris; helper baru `Locale::forTenant($team)` + `Locale::using($locale, $callback)`; email ke non-pengguna menyetel bahasanya sendiri (`->locale(Locale::forTenant($team))`) untuk invoice pelanggan dan undangan tim (owner tenant & panel platform); balasan `WhatsAppBot` ditulis dalam bahasa tenant (dibungkus `Locale::using`, locale request dipulihkan setelahnya) dan `next_follow_up` lead hasil bot tidak lagi diisi 'Besok'.
- [x] E4. Panel platform (`pages/platform/**`, `PlatformLayout.vue`, `PlanCard.vue`) + pesan flash controller platform. **Selesai 2027-01-02**: `PlatformLayout`, `plans/Index`, `tenants/Index`, `tenants/Billing`, `PlanCard` memakai `t()` + `useFormat()` (helper `formatRupiah`/`formatDate`/`formatDateTime` lokal ber-`id-ID` dihapus); `PlatformAuditAction::label()` → `__()`; 4 controller platform (`PlatformTenantController`, `Platform/LandingController`, `Platform/PlanController`, `Platform/TenantBillingController`) → key Inggris. **`pages/platform/landing/Edit.vue` sengaja dikerjakan di E5** karena halamannya dibongkar untuk tab bahasa. Catatan: `PlatformTenantTest` menyesuaikan `activities.0.actionLabel` → `Tenant created`.
- [x] E5. Landing & harga per locale (§5.9): `PlatformLanding` per-locale, `PlatformLandingSeeder`, editor `pages/platform/landing/Edit.vue` (tab bahasa), pembacaan data lama sebagai `id`. **Selesai 2027-01-02**: nilai `platform_settings['landing']` kini `{ "en": {…}, "id": {…} }`; `PlatformLanding::present($locale)` memilih locale → `en` → default, `all()` untuk tab editor, `save($locale, …)` hanya menimpa satu bahasa, dan baris datar lama dibaca sebagai `id`; `DEFAULTS` menjadi peta per locale (ID tetap, EN baru) sehingga `PlatformLandingSeeder` tetap benar tanpa perubahan; `UpdateLandingRequest` mewajibkan field `locale`; `HomeController` merender landing sesuai locale kunjungan; editor landing diterjemahkan + tab bahasa yang memuat ulang field per bahasa.
- [x] E6. Test: email memakai locale penerima; halaman publik memakai locale tenant; landing EN/ID tidak saling menimpa. **Selesai 2027-01-02**: `tests/Feature/Public/PublicPageLocaleTest.php` (locale tenant → `meta.og.locale`/`inLanguage`, cookie guest tidak menimpa halaman publik), `tests/Feature/Notifications/NotificationLocaleTest.php` (reminder invoice pelanggan memakai bahasa tenant), `tests/Feature/Platform/PlatformLandingLocaleTest.php` (EN/ID tidak saling menimpa + baris lama dibaca sebagai `id`), dan satu test `WhatsAppBotTest` untuk balasan berbahasa tenant saat locale request berbeda.
- [x] E7. 7 halaman `pages/auth/*` + `layouts/auth/*` + `pages/platform/auth/Login.vue` → kamus; tombol & pesan Fortify yang tampil ikut kamus (§5.12). **Selesai 2027-01-02**: judul/deskripsi layout tetap dikirim sebagai **kunci** dari `defineOptions({ layout })` lalu diterjemahkan di `AuthSimpleLayout`/`AuthCardLayout`/`AuthSplitLayout` (begitu juga `AlertError` dan `Breadcrumbs`); `PasswordInput`, `PasskeyVerify`, `TeamInvitationAlert` ikut memakai kamus; 4 pesan error Fortify (`The provided password…`, `…two factor authentication code was invalid.`, `…recovery code was invalid.`) masuk kamus. **Cakupan tambahan (ditemukan saat menyisir permukaan akun):** 3 halaman `pages/settings/{Profile,Security,Appearance}.vue` + `layouts/settings/Layout.vue` + komponen starter-kit `DeleteUser`, `AppearanceTabs`, `ManagePasskeys`, `ManageTwoFactor`, `PasskeyItem`, `PasskeyRegister`, `TwoFactorRecoveryCodes`, `TwoFactorSetupModal`, `PendingInvitationsModal` — semuanya masih Inggris dan tampil di area akun tenant, jadi ikut diterjemahkan di batch ini.
- [x] E8. SEO dwibahasa: `og:locale` + JSON-LD `inLanguage` di `PublicPageSeo`, dan pembaruan `document.documentElement.lang` di klien saat locale berubah (§5.13). **Selesai 2027-01-02**: `PublicPageSeo::ogLocale()` memetakan `en` → `en_US`, `id` → `id_ID` dan dikirim di `meta.og.locale` (meta `og:locale` di `company-profile.vue`, tipe `PublicPageMeta` ikut diperbarui); JSON-LD `LocalBusiness` mendapat `inLanguage` = locale render; `app.ts` mendaftarkan `router.on('success')` yang menyetel `document.documentElement.lang` dari prop `locale` setelah pergantian bahasa tanpa reload. Halaman publik tetap satu bahasa per render, tanpa `hreflang` (OQ-TBU-03).

**Acceptance:** satu tenant `id` + satu tenant `en` menghasilkan halaman publik dan email berbeda bahasa; tidak ada permintaan "translate" pada data konten tenant.

### Tahap F — Hardening, dokumentasi, rollout (±1,5 hari)

- [x] F1. Full suite (`php artisan test`), PHPStan, Pint, `npm run types:check`, `npm run build`, `npm run build:ssr`. **Selesai 2027-01-02**: `formatRupiah`, `formatRupiahShort`, `formatDateId`, `formatDateTimeId`, `formatTimeAgo` dihapus dari `utils/formatters.ts` (tidak ada pemakai lagi); seluruh gate hijau.
- [x] F2. Smoke test dwibahasa untuk jalur Basic (onboarding → profil → publik → form kontak → email). **Selesai 2027-01-02**: `tests/Feature/BilingualBasicJourneyTest.php` — pendaftaran dari halaman `id` menetapkan `teams.settings.locale = id` + preset pilihan, dashboard & halaman publik (`og:locale` `id_ID`, `inLanguage` `id`) tetap Indonesia, form kontak mengirim email berbahasa Indonesia; jalur `en` mendapat `locale = en` + preset `general`.
- [x] F3. Dokumentasi: `README.md` (§Preferensi Tenant, §Cara Mengakses), [deployment checklist](../operations/deployment-checklist.md) (env `APP_LOCALE`, langkah migrasi), glosarium istilah EN/ID. **Selesai 2027-01-02**: README mendapat bagian **Bahasa & Kosakata Tenant** (resolusi locale, siapa boleh mengganti, saklar rilis, preset, teks tersimpan, tenant lama) dan kalimat default `config('tenancy.defaults.*')` diperbarui (`locale` `en`, `industry` `general`); checklist deployment menambah baris `APP_LOCALE`/`TENANCY_LOCALES`, langkah backfill sebelum switcher dinyalakan, dan langkah rollback khusus bahasa; runbook mendapat **§5 Glosarium istilah (EN ↔ ID)**; `TeamRole::label()` ikut lewat kamus (OQ-TBU-07).
- [x] F4. Rollout: backfill `teams.settings.locale`/`industry` untuk tenant lama (lihat §13), lalu nyalakan default `en` untuk tenant baru. **Selesai 2027-01-02**: command `tenancy:backfill-localization` (opsi `--dry-run`) mengisi `locale = id` + `industry = software_house` hanya untuk tenant yang belum punya nilai sah, idempoten, tidak menyentuh `users.locale`; test `tests/Feature/Configuration/BackfillTenantLocalizationTest.php`. Default `en` untuk tenant baru sudah aktif sejak Tahap A.
- [x] F5. Latihan rollback lewat `TENANCY_LOCALES=id` + `config:clear` (§5.15) — pastikan switcher hilang dan tidak ada error. **Dilatih 2027-01-02**: `TENANCY_LOCALES=id` → `config('tenancy.locales')` = `['id']`, `Locale::options()` tinggal satu opsi (switcher disembunyikan oleh `locales.length > 1`), `Locale::isAllowed('en')` = false, default = `id`, 28 test locale/landing hijau; `.env` dikembalikan ke `en,id` + `config:clear` dan diverifikasi kembali.
- [x] F6. QA matrix locale × preset × paket + cek pemotongan teks ([runbook](tenant-backend-runbook.md#3-qa-matrix--cek-panjang-teks)). **Sisi otomatis selesai 2027-01-02** lewat `tests/Feature/LocaleRenderMatrixTest.php` (5 kombinasi runbook 3.1: dashboard, Pengaturan, dan halaman publik selalu render 200 dengan `locale` + `industry` yang benar). **Sisa manual:** pemeriksaan visual potongan teks di sidebar/tabel/modal pada desktop & mobile (runbook §3.2–3.3) — tidak bisa diverifikasi tanpa peramban sungguhan.

---

## 7. Urutan, Estimasi & Batas Token

| Tahap | Isi | Hari (AI) |
| --- | --- | --- |
| A | Fondasi locale server + kamus + helper | 1 |
| B | Shell tenant dwibahasa + registry menu + switcher (pengguna + guest) | 2 |
| C | Preset industri + istilah modul + brand header | 2 |
| D | 13 halaman modul + formatter | 3 |
| E | Publik, auth, email, platform, landing, SEO dwibahasa | 3 |
| F | Hardening, QA matrix, dokumen, rollout & rollback | 1,5 |
| | **Total** | **±12,5 hari** |

Aturan pengerjaan:

- Satu tahap = satu PR. Jangan menggabungkan tahap dengan perbaikan lain.
- Tahap D boleh dipecah per modul (satu modul = satu commit) supaya review tetap kecil.
- **Jangan** menyentuh nama model/rute/enum saat migrasi teks — kalau tergoda, itu pekerjaan lain dengan ADR sendiri.
- Kamus bertambah di setiap tahap; jangan menunda pengisian `lang/id.json` sampai akhir (kamus setengah jadi = UI campur bahasa).

---

## 8. Peta Berkas Terdampak

| Area | Berkas kunci | Sifat perubahan |
| --- | --- | --- |
| Konfigurasi | `config/tenancy.php`, `config/app.php`, `config/industry_presets.php` (baru) | tambah key, ubah default |
| Kamus | `lang/en.json`, `lang/id.json`, `lang/id/*.php` (baru) | baru |
| Lokalisasi | `app/Support/Locale.php`, `app/Support/IndustryPreset.php`, `app/Http/Middleware/SetLocale.php`, `app/Models/User.php` | baru + implement `HasLocalePreference` |
| Prop bersama | `app/Http/Middleware/HandleInertiaRequests.php` | tambah `locale`, `locales`, `prefs`, `terms` |
| Pengaturan | `app/Http/Controllers/SettingsController.php`, route `routes/web.php` + `routes/settings.php`, `resources/js/pages/admin/settings/Index.vue` | route + kartu baru |
| Guest & auth | route `POST /locale`, `resources/js/pages/Welcome.vue`, `resources/js/pages/auth/*` (7), `resources/js/layouts/auth/*` (3), `resources/js/pages/platform/auth/Login.vue` | switcher guest + kamus |
| Registrasi | `app/Actions/Fortify/CreateNewUser.php`, `resources/js/pages/auth/Register.vue` | field "jenis usaha" → `teams.settings.industry`; locale aktif → `teams.settings.locale` |
| Brand | `resources/js/components/Sidebar.vue` (baris ±228–246), `resources/js/app-config.ts` | hapus nama produk hardcoded |
| Enum | `app/Enums/*::label()` (Feature, ProjectStatus, LeadStatus, ContentStatus, TaskStatus, TransactionCategory, CustomerInvoiceStatus, TeamRole, PublicTemplate, …) | `label()` → `__()` |
| Resource | `app/Http/Resources/*` (bila ada label yang belum lewat enum) | pakai `__()` |
| Frontend inti | `resources/js/lib/modules.ts` (baru), `composables/useTranslations.ts` (baru), `utils/formatters.ts` | registry + helper + hapus label duplikat |
| Shell tenant | `components/Sidebar.vue`, `TopNavbar.vue`, `UserMenuPanel.vue`, `layouts/AdminLayout.vue` | registry + `t()` |
| 13 halaman modul | `resources/js/pages/admin/**` | literal → kamus |
| Halaman publik | `resources/js/pages/public/**`, `app/Support/PublicPageSeo.php`, `PublicSitemap.php`, `app/Http/Controllers/Public*.php`, `resources/views/app.blade.php` | literal → kamus + `terms`; `og:locale`; `<html lang>` |
| Notifikasi | `app/Notifications/**`, `app/Support/WhatsApp/WhatsAppBot.php`, `app/Support/Payment/CustomerInvoiceReminder.php` | `__()` + locale penerima (termasuk penerima tanpa akun) |
| Platform & landing | `resources/js/pages/platform/**`, `app/Support/PlatformLanding.php`, `app/Http/Controllers/Platform/*`, `database/seeders/PlatformLandingSeeder.php` | per-locale |
| Build | `vite.config.ts`, `tsconfig.json` | alias `@lang` |
| Test | `tests/Feature/**`, `tests/Unit/**` (34 berkas memuat teks Indonesia) | assertion teks disesuaikan + test baru |

---

## 9. Rencana Pengujian

| Jenis | Test | Isi |
| --- | --- | --- |
| Unit | `LocaleTest` | urutan resolusi (konteks ada tenant vs tanpa tenant); cookie guest tidak mengalahkan bahasa tenant; nilai tak dikenal → default; saklar `TENANCY_LOCALES` |
| Unit | `IndustryPresetTest` | preset tak dikenal → `general`; `terms()` lengkap untuk semua slot (termasuk `tenant`, `member`); slot tak dikenal diabaikan |
| Unit | `DictionaryTest` | paritas `en`↔`id`; nilai tidak kosong; key bukan gaya namespace; literal `__(`/`t(` terdaftar (allowlist eksplisit); bentuk jamak `|` seimbang; allowlist tidak basi |
| Feature | `LocaleMiddlewareTest` | `app()->getLocale()` pada route tenant, halaman publik, panel platform, landing & auth |
| Feature | `LocalePreferenceTest` | pengguna boleh override; member tidak boleh mengubah default tenant; validasi nilai |
| Feature | `GuestLocaleTest` | `POST /locale` menyetel cookie; tidak butuh auth; di-throttle; tidak mengubah `users.locale` |
| Feature | `AuthPagesLocaleTest` | halaman auth & pesan framework mengikuti cookie/locale aktif |
| Feature | `IndustryPresetSettingsTest` | ganti preset via route; label menu berubah; entitlement/permission tetap; registrasi menyimpan industry |
| Feature | `LocalizedEmailTest` | notifikasi memakai locale penerima; `translatedFormat` mengikuti locale; pengingat invoice ke `customer_email` memakai locale tenant |
| Feature | `PublicPageLocaleTest` | halaman publik tenant `id` vs `en`; `og:locale` + `inLanguage` mengikuti locale tenant |
| Feature | `PlatformLandingLocaleTest` | data lama dibaca sebagai `id`; fallback `en`; tidak saling menimpa |
| Feature | `SharedPropsTest` (perluas yang ada) | `locale`, `locales`, `prefs`, `terms` ada dan tidak membocorkan `current_team.settings` |
| Feature | `BrandConfigTest` | tidak ada nama produk hardcoded di shell tenant (nama dari config, tenant dari `currentTeam`) |
| Frontend | — | tidak ada test runner JS di repo ini. Verifikasi lewat `npm run types:check`, `npm run build`, `npm run build:ssr`, lalu smoke test manual dwibahasa (Playwright opsional) |
| Regresi | suite yang ada | 765+ test; assertion yang memuat teks Indonesia disesuaikan ke `__('…')` atau ke nilai kamus |

Catatan SSR: setiap test payload halaman publik juga harus memeriksa bahwa `locale`/`prefs` berasal dari server (bukan hasil deteksi klien), karena itu syarat tidak adanya hydration mismatch.

---

## 10. Risiko & Mitigasi

| ID | Risiko | Dampak | Mitigasi |
| --- | --- | --- | --- |
| R-TBU-01 | Pergantian default ke `en` mengubah UI tenant lama secara mendadak | Tinggi | Backfill `teams.settings.locale='id'` untuk tenant yang sudah ada sebelum default dipakai (§13); demo tenant `alfatech` juga `id` + `software_house` |
| R-TBU-02 | Migrasi teks setengah jalan → UI campur bahasa | Tinggi | Kamus diisi per tahap; jangan rilis `locale` switcher sebelum Tahap B selesai; feature flag `locale` hanya untuk internal sampai Tahap D selesai |
| R-TBU-03 | Assertion test pecah massal (34 berkas) | Sedang | Ganti assertion ke `__()`/nilai kamus per modul, bukan sekaligus; jangan `assertSee` teks literal baru |
| R-TBU-04 | Label status kembali punya dua sumber | Sedang | Hapus peta label di `formatters.ts` pada D8; test `DictionaryTest` + review PR |
| R-TBU-05 | Ukuran bundel kamus membesar | Rendah | Kamus diimpor sekali per locale; pantau ukuran chunk; kata yang hanya dipakai server tidak diimpor ke frontend bila nanti perlu dipecah |
| R-TBU-06 | Preset ditafsirkan sebagai "modul per industri" lalu membengkak | Sedang | Tegaskan non-tujuan; preset hanya memilih kalimat dari kamus; maksimum 5 preset awal |
| R-TBU-07 | Key JSON bertitik tidak terbaca oleh translator | Rendah | Dilarang di konvensi (§5.1) dan dijaga `DictionaryTest` |
| R-TBU-08 | Landing dua bahasa merusak konten yang sudah diisi operator | Sedang | Baca data lama sebagai `id`; tulis hanya key yang diedit; test round-trip |
| R-TBU-09 | Hydration mismatch karena tanggal/angka memakai locale klien | Sedang | Locale & `timeZone` selalu dari prop server (ADR-19 nomor lama) |
| R-TBU-10 | Label enum berubah → ekspektasi pelanggan/operator berubah | Rendah | Catat di rilis; sediakan preset `software_house` untuk kosakata lama |
| R-TBU-11 | Developer bingung karena label UI ("Programs") berbeda dari nama internal (`Project`) | Sedang | Peta kosakata resmi (§5.11) + jalur pencarian searah (label → `config/industry_presets.php` → slot → `termSlot`/model), satu komentar penunjuk di model, larangan nama internal jadi teks tampilan; ditinjau saat onboarding developer baru |
| R-TBU-12 | Pengunjung Indonesia tersangkut di UI Inggris (default `en`) | Sedang | Switcher guest terlihat di landing & halaman auth + cookie `locale` (§5.12); banner/teks Indonesia di halaman pendaftaran bila perlu; pantau setelah rilis |
| R-TBU-13 | Cookie `locale` mengubah isi halaman publik/tenant | Sedang | Urutan resolusi dua konteks (§5.2) + test `LocaleTest`; jangan pernah menambah page cache yang tidak memvariasikan cookie |
| R-TBU-14 | Tenant melihat pilihan mata uang yang tidak didukung | Rendah | Currency dikunci `IDR` dan tidak diekspos (§5.14, TBU-PDR-09) |
| R-TBU-15 | Rollback menyisakan UI setengah berbahasa | Rendah | Saklar `TENANCY_LOCALES` + latihan rollback di F5; switcher disembunyikan saat daftar locale hanya satu |

---

## 11. Keputusan yang Masih Terbuka

| ID | Pertanyaan | Rekomendasi | Menghambat |
| --- | --- | --- | --- |
| **OQ-TBU-01** | Tenant lama ikut default `en`, atau di-backfill `id`? | **Backfill `id`** untuk tenant yang sudah punya data; tenant baru dapat `en` | Tahap F4 |
| **OQ-TBU-02** | Perlu switcher bahasa untuk **pengunjung** halaman publik? | Belum; ikuti locale tenant dulu | Tahap E1 |
| **OQ-TBU-03** | URL bahasa untuk landing/publik (`/en/...`, `/id/...`, hreflang)? | Ditunda bersama pekerjaan domain/subdomain (G-3); sekarang cukup satu locale aktif per render | Tahap E5 |
| **OQ-TBU-04** | Bahasa ketiga? | Arsitektur siap; isi kamus menyusul bila ada permintaan | — |
| **OQ-TBU-05** | Kata final tiap preset (tabel §5.4 masih usulan) | Product copy review sebelum Tahap C dimulai | Tahap C1 |
| **OQ-TBU-06** | `timezone`/`currency` tenant mulai dipakai frontend (bukan hanya `locale`)? | Ya, sekalian di D8 — tetapi default tetap `Asia/Jakarta`/`IDR` sampai ada permintaan lain | Tahap D8 |
| **OQ-TBU-07** | Label peran (`Owner/Admin/Member`) diterjemahkan jadi `Pemilik/Admin/Anggota`? | Terjemahkan (ID), pertahankan EN | Tahap D7 |
| **OQ-TBU-08** | URL admin `/{team}/projects` memakai nama internal — digeneralkan (mis. `/{team}/m/project`) supaya netral? | **Tidak** — di luar `copy-only`, merusak bookmark member, dan halaman publik tidak memuat nama modul; terima dan catat di §5.11 | — |
| **OQ-TBU-09** | Default bahasa guest: `en` (mengikuti default produk) atau `id` (pasar utama)? | **`en`** sesuai TBU-PDR-06, dengan switcher yang terlihat; tinjau ulang setelah ada data pengunjung nyata | Tahap B7 |
| **OQ-TBU-10** | Pemilih zona waktu untuk tenant di UI, atau tetap default `Asia/Jakarta`? | Biarkan default + baca nilainya saja (§5.14); pemilih UI menyusul bila diminta | Tahap D8 |

---

## 12. Yang Sengaja Tidak Dikerjakan

- Rename route/model/enum/tabel/kolom (`projects`, `leads`, `content_items`, `transactions`, `portfolio_items`, `ProjectStatus::Development`, …).
- Menyamakan nama internal dengan label tampilan. Label berubah mengikuti preset, nama internal harus stabil — lihat §5.11 untuk peta & mitigasi kebingungan developer.
- Modul baru per industri, atau pemetaan industri → fitur/entitlement.
- Menerjemahkan konten buatan tenant dan nama produk/paket.
- Switcher bahasa pengunjung di **halaman publik tenant**, URL berbahasa, hreflang (OQ-TBU-02/03). (Switcher guest di landing & halaman auth justru **termasuk** — §5.12.)
- Machine translation, deteksi bahasa browser, RTL.
- `vue-i18n` (dievaluasi ulang hanya bila butuh plural/ICU).

---

## 13. Rollout & Kompatibilitas

1. **Selama Tahap A–D (internal):** `users.locale` dan `teams.settings.locale` boleh diisi, tetapi produksi berjalan dengan `TENANCY_LOCALES=id` (§5.15) sehingga UI tidak berubah tanpa pemberitahuan.
2. **Sebelum Tahap F:** jalankan backfill satu kali (mis. command `tenancy:backfill-localization`):
   - semua tenant yang ada → `teams.settings.locale = 'id'`, `teams.settings.industry = 'software_house'` (kecuali sudah diisi);
   - pengguna tanpa preferensi → `users.locale = null` (mengikuti tenant).
3. **Tahap F:** `TENANCY_LOCALES=en,id` dinyalakan (`defaults.locale` sudah `en` sejak Tahap A); tenant baru mendapat `en` + preset `general` (atau pilihan "jenis usaha" saat daftar); tenant lama tidak berubah karena sudah punya nilai tersimpan. Switcher baru tampil setelah daftar berisi dua locale.
4. Rollback: `TENANCY_LOCALES=id` + `php artisan config:clear` (§5.15).
5. Tidak ada migrasi data konten; `teams.settings` hanya bertambah key.

---

## 14. Terkait

- [tenant-backend-runbook.md](tenant-backend-runbook.md) — runbook: menambah bahasa, menambah preset, QA matrix & cek panjang teks.
- [tenant-backend-inventaris-teks.md](tenant-backend-inventaris-teks.md) — inventaris teks, temuan lengkap, tabel padanan label.
- [IMPLEMENTATION_PLAN.md](../IMPLEMENTATION_PLAN.md) — D-12 (§21), B.4.5 no. 6, Lampiran B (ADR/PDR), Lampiran C (nomor lama).
- [implementation-schedule.md](implementation-schedule.md) — gelombang 2 (G-6).
- [google-analytics.md](google-analytics.md) — contoh kartu Pengaturan + prop dashboard yang dipakai sebagai acuan pola.
- [basic-readiness-hardening.md](basic-readiness-hardening.md) — temuan kosakata software house sebelumnya (form konsultasi).
