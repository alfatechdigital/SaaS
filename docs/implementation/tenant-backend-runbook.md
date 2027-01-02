# Runbook — Bahasa, Preset Industri, dan QA Teks (TBU)

> **Tanggal:** 2027-01-01
> **Status:** ✅ Pendamping [tenant-backend-generalisasi.md](tenant-backend-generalisasi.md). Tahap A–E selesai 2027-01-02; runbook dipakai untuk menambah bahasa/preset dan menjalankan QA dwibahasa.
> **Untuk:** developer/agen yang menambah bahasa, menambah preset, atau menjalankan QA dwibahasa.

---

## 1. Cara menambah bahasa baru

Contoh: menambah `ms` (Melayu). Tidak perlu menyentuh komponen.

- [ ] 1. Salin `lang/en.json` → `lang/ms.json`, terjemahkan seluruh nilai (key tetap kalimat Inggris). Nilai tidak boleh kosong.
- [ ] 2. Salin `lang/id/` (`validation.php`, `auth.php`, `passwords.php`, `pagination.php`) → `lang/ms/`, terjemahkan.
- [ ] 3. Tambah kode bahasa ke daftar locale: `TENANCY_LOCALES=en,id,ms` (atau `config/tenancy.php` `locales`). Urutan pertama = default.
- [ ] 4. Tambah label switcher di `resources/js/composables/useTranslations.ts` (`id → "Bahasa Indonesia"`, `en → "English"`).
- [ ] 5. Tambah nama locale untuk `Intl` bila kode berbeda dari yang dikenali browser (biasanya tidak perlu); `og:locale` di `PublicPageSeo` (`ms_MY`).
- [ ] 6. Jalankan `php artisan test --filter=DictionaryTest` — paritas, nilai kosong, key bertitik, literal `__(`.
- [ ] 7. Jalankan QA matrix (§3) untuk bahasa baru, minimal satu tenant.

Yang **tidak** perlu diubah: model, route, enum, tabel, `config/industry_presets.php` (preset menyimpan kalimat Inggris, terjemahannya dari kamus).

Pantangan:

- Jangan menambah teks literal di template/controller — semua lewat `__()` / `t()`.
- Jangan menaruh HTML di kamus.
- Jangan menulis plural dengan "s" manual; pakai bentuk `1 item|:count items`.
- Jangan menerjemahkan pesan log/exception internal.

---

## 2. Cara menambah atau mengubah preset industri

Contoh: menambah preset `klinik`.

- [ ] 1. Tambah entri di `config/industry_presets.php` → `presets.klinik.terms`, isi **semua** slot sah (`project`, `lead`, `content`, `finance`, `invoice`, `portfolio`, `profile`, `task`, `tenant`, `member`).
- [ ] 2. Nilai tiap slot = kalimat **Inggris** yang sudah ada di `lang/en.json` (kalau belum ada, tambahkan dulu ke kamus + terjemahan `lang/id.json`).
- [ ] 3. Pastikan istilahnya tidak bentrok dengan konsep teknis: `project` ≠ "Jobs" (di Laravel `jobs` = antrean), `content` ≠ "Posts" bila nanti ada modul lain, dsb.
- [ ] 4. Tambah label preset yang tampil di UI (kartu "Jenis usaha") ke kamus; `App\Support\IndustryPreset` membaca daftar dari config.
- [ ] 5. Jalankan `php artisan test --filter=IndustryPresetTest` (semua slot terisi, slot asing diabaikan) dan `DictionaryTest`.
- [ ] 6. Bila preset dipakai di seeder/demo: perbarui seeder + test seeder.

Batas: preset hanya mengganti **kata**. Kalau kebutuhan sudah menyangkut modul, field, atau entitlement baru, itu bukan preset — buat spec terpisah.

---

## 3. QA matrix & cek panjang teks

Tidak ada test runner JS di repo ini, jadi QA dwibahasa dilakukan manual (Playwright opsional) pada setiap tahap.

### 3.1 Kombinasi wajib

| Sumbu | Nilai minimum |
| --- | --- |
| Locale | `en` dan `id` |
| Preset | `general` dan `software_house` (sampel lain bila diubah) |
| Paket | Basic (1 user, CMS saja) dan Pro (semua modul) |
| Peran | Owner dan Member |
| Perangkat | Desktop (≥1280px) dan mobile (≤390px) |

Kombinasi minimum yang cukup: (Basic × en × general), (Pro × en × school/general), (Pro × id × software_house), (Pro × en × software_house × mobile), (Basic × id × general × Member).

### 3.2 Yang diperiksa

- **Sidebar** (lebar `w-72`): label terpanjang per preset tidak terpotong tanpa ellipsis yang wajar; ikon tetap sejajar; tidak ada dua item yang tampak sama.
- **TopNavbar**: breadcrumb modul, pencarian modul (label yang tampil bisa dicari), tombol "Tambah Cepat".
- **Kartu dashboard**: teks Inggris biasanya lebih panjang — cek judul kartu, angka (`1,000` vs `1.000`), tanggal (`Jan 1, 2027` vs `1 Jan 2027`), pill status.
- **Tabel**: header kolom, badge status, aksi baris (tombol ikut memanjang).
- **Form & modal**: label, placeholder, pesan validasi (`lang/{locale}/validation.php`), tombol simpan/batal.
- **Pesan flash/toast** setelah aksi (controller `__()`), dan kalimat `activity_logs` baru.
- **Email**: subjek, sapaan, bulan di `translatedFormat`, tautan aksi; satu email ke pengguna dan satu ke `customer_email` (tanpa akun).
- **Halaman publik** `p/{team}`: template lebih dari satu, `og:locale`, `<html lang>`, form kontak.
- **Switcher**: ganti bahasa tanpa reload → `document.documentElement.lang` ikut berubah; cookie guest tidak mengubah bahasa halaman publik tenant.
- **Login/daftar**: halaman auth mengikuti cookie guest; setelah daftar, dashboard memakai bahasa yang sama.
- **Error besar**: 403/404/419 tetap terbaca dan bahasanya ikut locale.

### 3.3 Tanda gagal yang harus ditolak

- Ada satu teks Indonesia di UI `en` (atau sebaliknya) — dicatat sebagai bug, bukan "nanti".
- Nama internal muncul sebagai label (`project`, `lead`, `content_item`, `project_income`).
- Label modul tidak berubah setelah preset diganti (berarti masih ada literal).
- `terms` kosong/`undefined` di template.

---

## 4. Rollout & rollback singkat

| Langkah | Perintah / aksi |
| --- | --- |
| Bekukan bahasa saat pekerjaan internal | `TENANCY_LOCALES=id` di `.env`, lalu `php artisan config:clear` |
| Backfill tenant lama (sekali) | `php artisan tenancy:backfill-localization` — tenant lama → `locale=id`, `industry=software_house`; idempoten |
| Nyalakan dwibahasa | `TENANCY_LOCALES=en,id`, `APP_LOCALE=en`, `php artisan config:clear` |
| Rollback | `TENANCY_LOCALES=id` + `php artisan config:clear` (tanpa deploy, tanpa menyentuh data) |

Perintah `tenancy:backfill-localization` dibuat di Tahap F (spek §13) — nama final command mengikuti konvensi `app/Console/Commands` yang ada.

---

## 5. Glosarium istilah (EN ↔ ID)

Kamus memakai kalimat **Inggris** sebagai key, jadi tabel ini yang menjembatani kosakata Inggris di kode dengan kata Indonesia yang dilihat pengguna. Semua nilai ada di `lang/id.json`; ubah di sana, bukan di tabel ini.

| Istilah Inggris (key / kode) | Indonesia | Catatan |
| --- | --- | --- |
| `Projects` (slot `project`) | Proyek | Modul pekerjaan klien; preset `general` memakai "Work". |
| `Leads / CRM` (slot `lead`) | Prospek / CRM | Preset `general` memakai "Inquiries". |
| `Social content` (slot `content`) | Konten | |
| `Portfolio` (slot `portfolio`) | Portofolio | Preset `general` memakai "Showcase". |
| `Company profile` (slot `profile`) | Profil Perusahaan | Preset `general` memakai "Business profile". |
| `Finance` (slot `finance`) / `Invoices` (slot `invoice`) | Keuangan / Invoice | |
| `Team` (slot `member`) / `Company` (slot `tenant`) | Tim / Perusahaan | |
| `Tasks` (slot `task`) | Tugas | |
| `Dashboard`, `Settings`, `My plan`, `Activity log`, `WhatsApp` | Dashboard, Pengaturan, Paket saya, Log Aktivitas, WhatsApp | Nama modul tetap. |
| `Owner` / `Admin` / `Member` | Pemilik / Admin / Anggota | `TeamRole::label()` lewat kamus (OQ-TBU-07 diputuskan: diterjemahkan). Key `Owner` khusus peran; penanggung jawab di halaman konten memakai key `Person in charge`. |
| `Trial`, `Active`, `Past due`, `Cancelled`, `Expired` | Masa uji coba, Aktif, Menunggak, Dibatalkan, Kedaluwarsa | `SubscriptionStatus`. |
| `Unpaid`, `Paid`, `Refunded`, `Cancelled` | Belum dibayar, Lunas, Dikembalikan, Dibatalkan | `InvoiceStatus` / `CustomerInvoiceStatus`; tombol pembatalan memakai key `Void` → "Batalkan". |
| `Added :entity`, `:entity created` | Menambahkan :entity, :entity ditambahkan | Template `activity_logs` untuk entri baru. |
| `Lead`, `Negotiation`, `Deal`, `In development`, `Review`, `Completed`, `Cancelled` | Lead, Negosiasi, Deal, Pengembangan, Review, Selesai, Dibatalkan | `ProjectStatus`. |
| `To do`, `In progress`, `Done` | Belum dikerjakan, Dikerjakan, Selesai | `TaskStatus`; `Low/Medium/High` → Rendah/Sedang/Tinggi. |
| `General`, `Software house`, `Agency`, `Retail & SME`, `School` | Umum, Software house, Agensi, Ritel & UMKM, Sekolah | Label preset di kartu "Jenis usaha". |

Istilah yang **tidak** boleh diterjemahkan di kode: nilai enum tersimpan (`development`, `project_income`, `tenant.created`, `entity_type`), key `Feature` (`project_management`, …), nama kolom, dan nama rute.

---

## 6. Terkait

- [tenant-backend-generalisasi.md](tenant-backend-generalisasi.md) — spec, keputusan, tahap.
- [tenant-backend-inventaris-teks.md](tenant-backend-inventaris-teks.md) — inventaris teks & peta kosakata.
- [../operations/deployment-checklist.md](../operations/deployment-checklist.md) — daftar periksa rilis (ditambah di Tahap F3).
