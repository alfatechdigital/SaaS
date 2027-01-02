# Jadwal Implementasi — Alfatech Office (SaaS Multi-Tenant)

> **Versi:** 2.1.0 — revisi 2026-10-28 akibat keputusan paket (lihat [Riwayat Perubahan](#riwayat-perubahan)).
> **Status:** 🚧 **BERJALAN** — Fase 1, 2, dan 3 (SEO) + SEO automation selesai dengan gate lolos lokal (2026-10-21, 2026-10-27, 2026-10-29, 2026-11-02).
> ✅ **Drift per 2026-11-21:** tugas **12 Nov (WhatsApp 5 + CHECKPOINT-1)** dan **16 Nov (Basic readiness F-7)** selesai, meski dikerjakan setelah tanggal jadwal; lingkup fitur tidak dikurangi. Lihat [§5.0 Progress Tracker](#50-progress-tracker).
> **Periode:** 1 Oktober 2026 → 31 Desember 2026; coding berhenti **17 Des**, **launching 1 Januari 2027**.
> **Pola kerja:** 4 hari/minggu, **Senin–Kamis** — tersedia **53 hari kerja**.
> **Asumsi kecepatan:** pengerjaan memakai **AI agent**, ±**2,4×** kecepatan manual.
> **Bahasa:** Indonesia; istilah teknis dipertahankan dalam bahasa Inggris.

> ⚠️ **JADWAL INI PAS-PASAN.** Estimasi tengah hanya menyisakan **buffer ±1–2 hari**; skenario pesimis melewati deadline. [Bagian 6](#6-checkpoint--tangga-fallback) berisi checkpoint dan tangga fallback yang **wajib** dijalankan.

Dokumen ini menetapkan **urutan eksekusi per hari kerja** atas:

- `docs/syarhul-implementation-urgent.md` (prioritas P-0 … P-5),
- `docs/implementation/phase-01-fondasi.md` … `phase-04-plan-dan-entitlement.md`,
- `docs/IMPLEMENTATION_PLAN.md` (§17 deployment, §19 roadmap),
- **integrasi pihak ketiga** yang kini disetujui masuk gelombang 1.

---

## 0. Ringkasan Perubahan dari v1.0.0

| #   | Perubahan                                                                                                                               | Alasan                                 |
| --- | --------------------------------------------------------------------------------------------------------------------------------------- | -------------------------------------- |
| 1   | **Pengerjaan dibantu AI agent** (asumsi ±2,4×)                                                                                          | Instruksi pemilik produk               |
| 2   | Lingkup bertambah: **WhatsApp bot 2 arah**, **cashflow minimalis**, **SEO automation**, **SaaS billing**, **payment link/invoice Lite** | Kebutuhan bisnis                       |
| 3   | Empat item di atas **tidak lagi disekop ke Fase 5** — kini masuk gelombang 1                                                            | Keputusan pemilik produk               |
| 4   | **Fase 3 bagian domain** (`TenantResolver` + desain tabel `domains`) ditunda ke gelombang 2                                             | Trade-off agar jadwal muat             |
| 5   | **Billing UI** (upgrade/downgrade) ditunda ke gelombang 2                                                                               | Keputusan pemilik produk               |
| 6   | **Full e-commerce** (katalog, keranjang, checkout) ditunda ke gelombang 2                                                               | Keputusan pemilik produk ("Lite dulu") |
| 7   | Jadwal harian dipadatkan; gate fase dilebur ke hari kerja biasa                                                                         | Menyesuaikan volume pekerjaan baru     |

---

## 1. Lingkup: Gelombang 1 vs Gelombang 2

### Gelombang 1 — wajib selesai sebelum **1 Januari 2027**

| Kode    | Item                                                                                                                                                            |     Hari (AI) |
| ------- | --------------------------------------------------------------------------------------------------------------------------------------------------------------- | ------------: |
| F-1     | Fondasi: **P-0 … P-5** (version control, isolasi tenant, global scope, MySQL/Redis, glosarium, audit + backup)                                                  |             8 |
| F-2     | Fase 1 sisa (dokumentasi, storage seam, config, SSR + meta dasar, audit keamanan)                                                                               |             3 |
| F-3     | Fase 2 sisa (siklus hidup tenant, settings, cache/queue/log sadar tenant)                                                                                       |             3 |
| F-4     | Fase 3 **SEO saja** (meta/OG/canonical/JSON-LD/robots/sitemap per tenant)                                                                                       |             2 |
| F-5     | Fase 4 (Feature enum **termasuk modul & kuota**, plan di config, entitlement service + add-on)                                                                  |             2 |
| F-7     | **Basic readiness**: form kontak umum menggantikan form konsultasi; gate `lead_management` + `leads.convert`; sembunyikan undang/halaman tim untuk paket 1 user |             1 |
| F-8     | **Panel platform paket**: kelola paket/harga/add-on + lihat & atur fitur per tenant                                                                             |             1 |
| F-9     | **Onboarding self-service**: registrasi publik + rate limit + trial Basic 30 hari + job retensi 30 hari                                                         |             1 |
| I-1     | **WhatsApp bot dua arah** (webhook, state percakapan, balasan otomatis, log, kuota)                                                                             |             5 |
| ~~I-2~~ | ~~**Cashflow minimalis**~~ **→ pindah ke gelombang 2 (2026-10-28)**                                                                                             |       ~~2,5~~ |
| I-3     | **SEO automation** (otomasi meta/schema, ping sitemap)                                                                                                          |             2 |
| I-4     | **SaaS billing** (plans, subscriptions, state machine, invoice, dunning, webhook)                                                                               |            10 |
| I-5     | **Payment link/invoice Lite** (Snap, webhook, status sync, tanda terima, reminder)                                                                              |           7,5 |
| F-6     | Integration testing + hardening                                                                                                                                 |             1 |
| D-1     | Deployment + testing + UAT                                                                                                                                      |           5–6 |
|         | **TOTAL**                                                                                                                                                       | **51,5–52,5** |

### Gelombang 2 — target **Februari–Maret 2027**

| Kode | Item                                                                                          | Alasan ditunda                                                                                                                                                 |
| ---- | --------------------------------------------------------------------------------------------- | -------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| G-1  | **Full e-commerce** (katalog, varian, stok, keranjang, checkout, ongkir, storefront, pesanan) | "Lite dulu"; dokumen B-4 menyebutnya _bisnis baru, bukan sekadar modul_                                                                                        |
| G-2  | **Billing UI** (paket saya, upgrade/downgrade)                                                | Keputusan pemilik produk                                                                                                                                       |
| G-3  | **Fase 3 domain** (`TenantResolver`, desain tabel `domains`, pemisahan route publik)          | Trade-off jadwal; custom domain belum disetujui (PDR-04)                                                                                                       |
| G-4  | Sisa backlog Fase 5 (custom domain penuh, AI, analytics, media manager, dsb.)                 | Belum disetujui                                                                                                                                                |
| G-5  | **Cashflow minimalis** (laporan periode/kategori, dashboard, ekspor)                          | **Dipindah dari gelombang 1 pada 2026-10-28** untuk memberi ruang Basic readiness, panel platform, dan onboarding self-service. Modul `transactions` sudah ada |
| G-6  | **Generalisasi backend tenant (`TBU`)** — i18n EN (default) + ID, switcher bahasa per tenant/pengguna/guest, preset industri untuk label modul, halaman auth & SEO dwibahasa; copy/label saja tanpa rename domain. Spec: [tenant-backend-generalisasi.md](tenant-backend-generalisasi.md), runbook: [tenant-backend-runbook.md](tenant-backend-runbook.md) | D-12 diputuskan 2027-01-01; **Tahap A–F selesai 2027-01-02** (QA manual potongan teks masih terbuka). ±12,5 hari AI |

**Urutan rekomendasi gelombang 2 (TBU-PDR-10):** `G-6 → G-2 → G-5 → G-3 → G-1 → G-4`. Alasan: `G-6` mengubah lapisan teks semua layar, jadi dikerjakan sebelum Billing UI (`G-2`) dan e-commerce (`G-1`) supaya layar baru tidak diterjemahkan dua kali; `G-3` (domain) tetap terpisah dan tidak bergantung pada `G-6`.

---

## 2. Asumsi, Faktor AI & Sensitivitas

| #   | Asumsi                                                                          |
| --- | ------------------------------------------------------------------------------- |
| A-1 | Pengerjaan memakai **AI agent** untuk menulis kode, test, dan dokumen.          |
| A-2 | **Manusia tetap wajib me-review** semua keluaran AI sebelum merge.              |
| A-3 | Percepatan bersih yang diasumsikan: **±2,4×** dibanding pengerjaan manual.      |
| A-4 | Proyek dikerjakan **solo**; AI tidak menghilangkan kebutuhan keputusan manusia. |
| A-5 | **Belum** memperhitungkan cuti pribadi, tanggal merah, atau sakit.              |
| A-6 | Coding **berhenti** Kamis **17 Desember 2026** (2 minggu sebelum launching).    |
| A-7 | CI **sudah ada** (`.github/workflows/tests.yml`, `composer ci:check`).          |
| A-8 | Total hari kerja tersedia: **53 hari** (17 Okt + 17 Nov + 19 Des).              |

**Sensitivitas terhadap asumsi percepatan** — ini titik paling rapuh:

| Percepatan AI                 |              Total hari | Terhadap 53 hari  |
| ----------------------------- | ----------------------: | ----------------- |
| 3,0×                          |                     ±42 | ✔ Buffer +11      |
| **2,4× (asumsi dokumen ini)** | **±52** (rentang 44–61) | ⚠️ Buffer ±0      |
| 2,0×                          |                     ±61 | ❌ Lewat ±8 hari  |
| 1,5×                          |                     ±79 | ❌ Lewat ±26 hari |

> **Artinya:** jadwal ini hanya berlaku bila AI benar-benar bekerja di ±2,4×. Bila kenyataannya 2×, deadline 1 Januari **lewat**. Karena itu [Bagian 6](#6-checkpoint--tangga-fallback) bersifat **wajib**, bukan opsional.

---

## 3. Estimasi & Buffer

| Blok                             |                   Hari |
| -------------------------------- | ---------------------: |
| Fondasi (F-1 … F-5)              |                     18 |
| Integrasi (I-1 … I-5)            |                     27 |
| Hardening (F-6)                  |                      1 |
| **Subtotal coding**              |                 **46** |
| Deployment + testing + UAT (D-1) |                    5–6 |
| **TOTAL**                        |              **51–52** |
| **Tersedia**                     |                 **53** |
| **Buffer**                       | **+1 s.d. +2 hari** ⚠️ |

> Angka memakai **estimasi tengah**. Skenario optimis menyisakan ±9 hari; skenario pesimis melewati deadline ±8 hari (lihat tabel sensitivitas di [Bagian 2](#2-asumsi-faktor-ai--sensitivitas)).

---

## 4. Ringkasan Blok Pekerjaan

| Blok                                      | Periode              | Hari |
| ----------------------------------------- | -------------------- | ---: |
| **P-0 … P-5** (prioritas urgent)          | 1 – 15 Okt 2026      |    8 |
| Fase 1 — sisa                             | 19 – 21 Okt 2026     |    3 |
| Fase 2 — sisa                             | 22 – 27 Okt 2026     |    3 |
| Fase 3 — **SEO saja**                     | 28 – 29 Okt 2026     |    2 |
| SEO automation                            | 02 Nov 2026          |    1 |
| Fase 4 — Plan & Entitlement               | 03 – 04 Nov 2026     |    2 |
| Integrasi **WhatsApp bot (2 arah)**       | 05 – 12 Nov 2026     |    5 |
| Integrasi **Cashflow minimalis**          | 16 – 17 Nov 2026     |  2,5 |
| Integrasi **SaaS billing**                | 17 Nov – 03 Des 2026 |   10 |
| Integrasi **Payment link/invoice (Lite)** | 07 – 16 Des 2026     |  7,5 |
| Hardening + 🧊 **Code Freeze**            | 17 Des 2026          |    1 |
| **Deployment, testing & UAT**             | 21 – 31 Des 2026     |  5–6 |
| **🚀 Launching**                          | **1 Jan 2027**       |    — |

```mermaid
gantt
    title Jadwal Implementasi v2 (1 Okt 2026 – 1 Jan 2027) — dengan AI agent
    dateFormat YYYY-MM-DD
    axisFormat %d %b
    excludes weekends

    section Fondasi
    P-0 sampai P-5 (urgent)       :2026-10-01, 11d
    Fase 1 sisa                   :2026-10-19, 3d
    Fase 2 sisa                   :2026-10-22, 4d
    Fase 3 (SEO saja)             :2026-10-28, 2d
    SEO automation                :2026-11-02, 1d
    Fase 4 (entitlement)          :2026-11-03, 2d

    section Integrasi
    WhatsApp bot 2 arah           :2026-11-05, 6d
    Cashflow minimalis            :2026-11-16, 2d
    SaaS billing                  :2026-11-18, 12d
    Payment link / invoice Lite   :2026-12-07, 8d

    section Penutup
    Code freeze                   :milestone, 2026-12-17, 0d
    Deployment + testing + UAT    :2026-12-21, 9d
    Launching                     :milestone, 2027-01-01, 0d
```

---

## 5. Jadwal Rinci

> Legenda: 🟥 = **jangan digeser** (jaring pengaman produk) · 🚦 = checkpoint · 🧊 = code freeze

### 5.0 Progress Tracker

> Centang tugas yang **sudah selesai & ter-commit**. Sumber kebenaran status tetap commit di `main`.
> **Status per 17 Des 2026:** 🧊 **CODE FREEZE — RELEASE CANDIDATE.** Fase coding **berhenti** pada 17 Des 2026: seluruh pekerjaan terjadwal selesai — Fase 1–4, WhatsApp B-3, SaaS billing B-2, **Payment Lite B-5 (1)–(7)**, SEO automation B-8, landing SaaS dinamis & tiga template company profile. Regression penuh hijau (**765 test / 3732 assertion**, PHPStan 0 error, Pint bersih, `npm run types:check` & `npm run build` bersih), seluruh living document diperbarui, dan [checklist deployment](../operations/deployment-checklist.md) disiapkan untuk jendela 21–31 Des. **CHECKPOINT-1, CHECKPOINT-2, CHECKPOINT-3 & CHECKPOINT-4 lulus**. Berikutnya **21 Des** — persiapan infrastruktur produksi (bukan fase coding).

**Oktober 2026 — Fondasi & Prioritas Urgent**

- [x] **01 Okt** — P-0 Version control + mulai pengajuan akun provider
- [x] **05 Okt** — P-1 Helper dua tenant + test `index` 8 modul
- [x] **06 Okt** — P-1 Batas kepemilikan + bukti suite gagal + CI
- [x] **07 Okt** — P-2 `TenantContext`
- [x] **08 Okt** — P-2 Global scope (1)
- [x] **12 Okt** — P-2 Global scope (2)
- [x] **13 Okt** — P-2 Jalur khusus + audit `withoutTeamScope()`
- [x] **14 Okt** — P-3 CI cross-engine + Redis
- [x] **15 Okt** — P-4 Glosarium + P-5 Audit & backup
- [x] **19 Okt** — Fase 1 dokumentasi + storage seam
- [x] **20 Okt** — Fase 1 config + SSR
- [x] **21 Okt** — Fase 1 meta dasar + audit keamanan + **Gate Fase 1**
- [x] **22 Okt** — Fase 2 siklus hidup tenant
- [x] **26 Okt** — Fase 2 settings + cache & log
- [x] **27 Okt** — Fase 2 job pattern + **Gate Fase 2**
- [x] **28 Okt** — Fase 3 SEO meta & structured data
- [x] **29 Okt** — Fase 3 SEO robots & sitemap + **Gate Fase 3**

**November 2026 — Fase 4 + Integrasi**

- [x] **02 Nov** — SEO automation (B-8)
- [x] **03 Nov** — Fase 4 `Feature` enum + `config/plans.php`
- [x] **04 Nov** — Fase 4 entitlement + desain tabel
- [x] **05 Nov** — WhatsApp (1) pengiriman dasar
- [x] **09 Nov** — WhatsApp (2) webhook masuk
- [x] **10 Nov** — WhatsApp (3) bot dua arah
- [x] **11 Nov** — WhatsApp (4) template, log & kuota
- [x] **12 Nov** 🚦 — WhatsApp (5) test + hardening — **CHECKPOINT-1** ✅ (selesai 21 Nov)
- [x] **16 Nov** — Basic readiness (F-7) ✅ (selesai 21 Nov)
- [x] **17 Nov** — SaaS billing (1) tabel + state machine ✅ (selesai 26 Nov)
- [x] **18 Nov** — SaaS billing (2) subscription service ✅ (selesai 26 Nov)
- [x] **19 Nov** — SaaS billing (3) invoice + dunning ✅ (selesai 26 Nov)
- [x] **23 Nov** — SaaS billing (4) provider ✅ (selesai 26 Nov)
- [x] **24 Nov** — SaaS billing (5) webhook ✅ (selesai 26 Nov)
- [x] **25 Nov** — SaaS billing (6) rekonsiliasi + gating backend ✅ (selesai 26 Nov)
- [x] **26 Nov** — SaaS billing (7) UI + panel platform (F-8) ✅ (selesai 26 Nov)
- [x] **30 Nov** — SaaS billing (8) + onboarding self-service (F-9) ✅

**Desember 2026 — Billing, Payment Lite, Freeze**

- [x] **01 Des** — SaaS billing (9) test sandbox ✅
- [x] **02 Des** — SaaS billing (10) hardening ✅
- [x] **03 Des** 🚦 — SaaS billing (11) + **Gate Fase 4** — **CHECKPOINT-2** ✅
- [x] **04 Des** — Landing SaaS dinamis + editor konten + login operator ✅ (lembur UX)
- [x] **05 Des** — Template universal: arsitektur + pemilih + Klasik/Modern ✅ (lembur UX)
- [x] **06 Des** — Template Editorial + QA ✅ (lembur UX)
- [x] **07 Des** — Payment Lite (1) invoice tenant ✅ (selesai 17 Des)
- [x] **08 Des** — Payment Lite (2) payment link ✅ (selesai 17 Des)
- [x] **09 Des** — Payment Lite (3) webhook ✅ (selesai 17 Des)
- [x] **10 Des** 🚦 — Payment Lite (4) halaman publik — **CHECKPOINT-3** ✅ (selesai 17 Des)
- [x] **14 Des** — Payment Lite (5) reminder & refund ✅ (selesai 17 Des)
- [x] **15 Des** — Payment Lite (6) test sandbox ✅ (selesai 17 Des)
- [x] **16 Des** — Payment Lite (7) hardening ✅ (selesai 17 Des)
- [x] **17 Des** 🧊 — **CODE FREEZE** + regression penuh + RC ✅ (selesai 17 Des)

**21–31 Des 2026 — Deployment, Testing & UAT**

- [ ] **21 Des** — Infrastruktur produksi
- [ ] **22 Des** — Deployment + cutover SQLite → MySQL
- [ ] **23 Des** — Testing (1) acceptance + isolasi tenant
- [ ] **24 Des** — Testing (2) backup/restore + provider mode produksi
- [ ] **28 Des** — Perbaikan temuan
- [ ] **29 Des** — UAT / demo stakeholder
- [ ] **30 Des** — Finalisasi + runbook
- [ ] **31 Des** — Persiapan go-live
- [ ] **01 Jan 2027** 🚀 — **LAUNCHING**

**Pasca-Code Freeze — Basic Readiness & Hardening (mulai 29 Des 2026)**

Rencana lengkap, temuan audit, dan acceptance criteria: [basic-readiness-hardening.md](basic-readiness-hardening.md).

Tindak lanjut Google Analytics (status, cara setup, backlog): [google-analytics.md](google-analytics.md).

Generalisasi backend tenant (i18n + preset industri, gelombang 2 / G-6): [tenant-backend-generalisasi.md](tenant-backend-generalisasi.md).

- [x] **Tema 1** — Kejujuran klaim paket Basic (BR-01: subdomain belum tersedia)
- [x] **Tema 2** — CMS Profil Perusahaan untuk Basic (BR-02: description, contact, products, social links)
- [x] **Tema 3** — Dashboard & onboarding Basic (BR-03)
- [x] **Tema 4** — Google Analytics per tenant + gating (BR-04) — selesai 2027-01-01
- [x] **Tema 5** — Hardening & audit cepat (BR-05: validasi URL, upload, smoke test Basic)
- [x] **Tindak lanjut BR-07** — Upload gambar portofolio Basic (validasi, media publik terbatas, cleanup, gating)
- [x] **Tema 6** — Rilis & dokumentasi (BR-06: full check, PR/merge ke `dev`)

### 5.1 Oktober 2026 — Fondasi + Prioritas Urgent

| Tanggal                        | Tugas                                                                                                                                                                                                                                                                                                                        | Rujukan                                       |
| ------------------------------ | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | --------------------------------------------- |
| **Kamis, 01 Oktober 2026** 🟥  | **P-0 — Version control.** `git init`, audit `.gitignore` (pastikan `docs/` & `.env.example` terlacak), commit pertama, push ke GitHub. Tinjau `.github/workflows/tests.yml`. **Mulai juga (paralel):** daftar akun provider — **Midtrans/Xendit (KYC)** dan **WhatsApp BSP** — proses ini waktu kalender, bukan hari kerja. | syarhul **P-0**; Fase 1 — 1.1.6               |
| **Senin, 05 Oktober 2026** 🟥  | **P-1 — Helper + test `index`.** Helper dua tenant berdata **mirip** + test `index` 8 modul: `projects`, `tasks`, `leads`, `content_items`, `transactions`, `portfolio_items`, `activity_logs`, `company_profiles`.                                                                                                          | syarhul **P-1**; Fase 1 — 1.2.1, 1.2.2        |
| **Selasa, 06 Oktober 2026** 🟥 | **P-1 — Batas kepemilikan + bukti + CI.** Test `update`/`delete` lintas tenant → 404/403; non-anggota → 403; halaman publik & form konsultasi tenant B; **buktikan suite GAGAL** saat `->forTeam()` dihapus; wajibkan suite isolasi di CI.                                                                                   | Fase 1 — 1.2.3 s/d 1.2.7                      |
| **Rabu, 07 Oktober 2026** 🟥   | **P-2 — `TenantContext`.** Singleton (asal: `path`/`host`/`console`/`platform`); migrasikan `CurrentTeam::from()` & `$request->team()`; `runFor()`; pastikan konteks dibersihkan antar request/job; bagikan via `HandleInertiaRequests`.                                                                                     | Fase 2 — 2.1.1 s/d 2.1.5                      |
| **Kamis, 08 Oktober 2026** 🟥  | **P-2 — Global scope (1).** Scope di `BelongsToTeam` untuk `company_profiles`, `projects`, `tasks`; aktifkan **fail-loud**; sediakan `withoutTeamScope()`. Jalankan suite isolasi **setiap model**.                                                                                                                          | Fase 2 — 2.2.1 s/d 2.2.3                      |
| **Senin, 12 Oktober 2026** 🟥  | **P-2 — Global scope (2).** Lanjut `leads`, `content_items`, `transactions`, `portfolio_items`, `activity_logs` + test tiap model.                                                                                                                                                                                           | Fase 2 — 2.2.1                                |
| **Selasa, 13 Oktober 2026** 🟥 | **P-2 — Jalur khusus + audit.** Platform layer, seeder, command, scheduler memakai konteks eksplisit; audit setiap `withoutTeamScope()`; rapikan `->forTeam()` redundan; buktikan suite isolasi tetap hijau **tanpa mengubah ekspektasi**.                                                                                   | Fase 2 — 2.2.4 s/d 2.2.7                      |
| **Rabu, 14 Oktober 2026**      | **P-3 — CI cross-engine + Redis.** Matriks CI MySQL 8 & Postgres; guard `APP_ENV=production` ≠ SQLite; pindahkan `CACHE_STORE`/`SESSION_DRIVER`/`QUEUE_CONNECTION` ke Redis; rapikan `.env.example`.                                                                                                                         | syarhul **P-3**; Fase 1 — 1.4.1, 1.4.3, 1.4.5 |
| **Kamis, 15 Oktober 2026**     | **P-4 — Glosarium** (`Team = Tenant`, README, ADR-02, tanpa rename) **+ P-5 — Audit & backup.** Migrasi `platform_audit_logs` + pencatatan aksi platform + test; backup terjadwal + **uji restore** + dokumentasi.                                                                                                           | syarhul **P-4**, **P-5**; Fase 2 — 2.4        |
| **Senin, 19 Oktober 2026**     | **Fase 1 — dokumentasi + storage seam.** Putuskan & terapkan **D-01**; perbaiki `README.md` (E-1 s/d E-3); disk tenant + `App\Support\TenantStorage` + test prefix & penolakan path traversal.                                                                                                                               | Fase 1 — 1.1.3–1.1.5, 1.3                     |
| **Selasa, 20 Oktober 2026**    | **Fase 1 — config + SSR.** Kunci `config/tenancy.*` (default `null`); `.env.example` acuan produksi; `npm run build:ssr` → `bootstrap/ssr`; dokumentasi proses SSR Node.                                                                                                                                                     | Fase 1 — 1.4.2, 1.5.1, 1.5.2                  |
| **Rabu, 21 Oktober 2026**      | **Fase 1 — meta dasar + audit keamanan + Gate.** Meta title/description dari profil tenant + verifikasi **HTML mentah**; audit `is_platform_admin`, `team_id` fillable, validasi skema URL, `Password::defaults`; regression penuh + update living document.                                                                 | Fase 1 — 1.5.3, 1.5.4, 1.6; Gate Fase 1       |
| **Kamis, 22 Oktober 2026**     | **Fase 2 — siklus hidup tenant.** Migrasi `teams.suspended_at`; aksi suspend/aktifkan platform + audit; guard menolak tenant disuspend (shell **dan** halaman publik → 404); kolom status di `platform/tenants/Index.vue`; test.                                                                                             | Fase 2 — 2.3                                  |
| **Senin, 26 Oktober 2026**     | **Fase 2 — settings + cache & log.** Kolom `settings` JSON + `$team->setting()` + default `locale`/`timezone`/`currency`; helper kunci cache `tenant:{id}:…`; `Log::withContext(['team_id' => …])`; test.                                                                                                                    | Fase 2 — 2.5, 2.6.1, 2.6.3, 2.6.5             |
| **Selasa, 27 Oktober 2026**    | **Fase 2 — job pattern + Gate.** Pola job tenant-aware (`TenantContext::runFor()`); tinjau scheduler lintas tenant; regression penuh + verifikasi acceptance criteria Fase 2 + update living document.                                                                                                                       | Fase 2 — 2.6.2, 2.6.4; Gate Fase 2            |
| **Rabu, 28 Oktober 2026**      | **Fase 3 (SEO) — meta & structured data.** Meta dinamis, Open Graph, Twitter card, canonical, JSON-LD `LocalBusiness` dari data profil tenant.                                                                                                                                                                               | Fase 3 — 3.5.2 s/d 3.5.6                      |
| **Kamis, 29 Oktober 2026**     | **Fase 3 (SEO) — robots & sitemap + Gate.** `robots.txt` + `sitemap.xml` per tenant (hormati `public_page_enabled`); test ≥2 tenant; verifikasi meta dari **HTML SSR** (`curl`).                                                                                                                                             | Fase 3 — 3.5.7 s/d 3.5.10; Gate Fase 3        |

### 5.2 November 2026 — Fase 4 + Integrasi

> **Status 02 Nov 2026:** ✅ **SEO automation (B-8) selesai** — lihat [phase-03 §3.6](phase-03-domain-dan-seo.md#36-otomasi-seo--b-8-gelombang-1--selesai-2026-11-02) dan [Post-Implementation Notes](phase-03-domain-dan-seo.md#post-implementation-notes). Berikutnya: **03 Nov — Fase 4 (`Feature` enum + `config/plans.php`)**.

| Tanggal                        | Tugas                                                                                                                                                                                                                                                                                                                                                                                          | Rujukan                                                            |
| ------------------------------ | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------ |
| **Senin, 02 November 2026**    | **SEO automation.** Otomasi meta/schema dari data tenant; ping sitemap; pastikan tidak membocorkan data non-publik.                                                                                                                                                                                                                                                                            | Fase 5 — B-8 (disetujui gelombang 1)                               |
| **Selasa, 03 November 2026**   | **Fase 4 — `Feature` enum + `config/plans.php`.** Enum hanya fitur nyata — **termasuk baris tingkat modul** (`lead_management` di Plus; `project_management`/`task_management`/`content_planner`/`finance` di Pro); definisikan `basic`/`plus`/`pro` **daftar ulang** sesuai [B.4.1](../IMPLEMENTATION_PLAN.md#b41-matriks-fitur) + kuota user 1/3/10; test validasi nama fitur terhadap enum. | Fase 4 — 4.1, 4.2                                                  |
| **Rabu, 04 November 2026**     | **Fase 4 — entitlement + desain tabel.** `Team::can()`, `features()` (paket ∪ add-on), kuota, helper otorisasi backend, larangan `if ($plan === …)`; desain `plans`/`subscriptions`/`usage_counters`/`tenant_addons`. Prop frontend + `useFeatures()` **pindah ke 26 Nov**.                                                                                                                    | Fase 4 — 4.3 s/d 4.6                                               |
| **Kamis, 05 November 2026**    | **WhatsApp (1) — pengiriman dasar.** Provider (BSP / Meta Cloud API), service pengiriman, job tenant-aware (`runFor()`), antrian + retry, kredensial per environment.                                                                                                                                                                                                                          | Fase 5 — B-3 (disetujui)                                           |
| **Senin, 09 November 2026**    | **WhatsApp (2) — webhook masuk.** Endpoint webhook + verifikasi signature, routing pesan ke tenant yang tepat, penyimpanan pesan masuk.                                                                                                                                                                                                                                                        | B-3                                                                |
| **Selasa, 10 November 2026**   | **WhatsApp (3) — bot dua arah.** State percakapan, balasan otomatis, penghubung ke lead/follow-up (`leads.next_follow_up`).                                                                                                                                                                                                                                                                    | B-3                                                                |
| **Rabu, 11 November 2026**     | **WhatsApp (4) — template, log & kuota.** Template pesan, log pengiriman, kuota per tenant, rate limit, penanganan opt-out.                                                                                                                                                                                                                                                                    | B-3                                                                |
| **Kamis, 12 November 2026** 🚦 | **WhatsApp (5) — test + hardening. CHECKPOINT-1.** Uji end-to-end + isolasi tenant pada pesan. **Bila lewat >2 hari → turunkan ke notifikasi satu arah** (hemat 1–2 hari).                                                                                                                                                                                                                     | B-3; [Bagian 6](#6-checkpoint--tangga-fallback)                    |
| **Senin, 16 November 2026**    | **Basic readiness (F-7).** Form konsultasi khas software house diganti **form kontak umum** (nama, kontak, pesan) → email pemilik; `lead_management` & `leads.convert` digerbangi entitlement; undang anggota + halaman tim disembunyikan untuk paket berkuota 1. _(Menggantikan cashflow 1 yang pindah ke gelombang 2.)_                                                                      | Fase 4 — 4.4; [B.4.1](../IMPLEMENTATION_PLAN.md#b41-matriks-fitur) |
| **Selasa, 17 November 2026**   | **SaaS billing (mulai).** Tabel `plans`/`subscriptions` + model + state machine langganan (`trialing`/`active`/`past_due`/`canceled`), sesuai harga & kebijakan [B.4.3](../IMPLEMENTATION_PLAN.md#b43-harga--siklus-pdr-05).                                                                                                                                                                   | Fase 4 — 4.5; B-2                                                  |
| **Rabu, 18 November 2026**     | **SaaS billing (2).** Subscription service, trial, transisi status (`trialing` → `active` → `past_due` → `canceled`), integrasi entitlement (plan → fitur efektif).                                                                                                                                                                                                                            | Fase 5 — B-2                                                       |
| **Kamis, 19 November 2026**    | **SaaS billing (3).** Invoice + periode langganan + job pengecekan periode (`schedule:run`) + dunning/reminder.                                                                                                                                                                                                                                                                                | B-2                                                                |
| **Senin, 23 November 2026**    | **SaaS billing (4) — provider.** Integrasi Midtrans/Xendit untuk langganan: buat transaksi, terima status.                                                                                                                                                                                                                                                                                     | B-2                                                                |
| **Selasa, 24 November 2026**   | **SaaS billing (5) — webhook.** Webhook pembayaran **idempoten + terverifikasi signature**, sinkronisasi status langganan, penanganan gagal/retry.                                                                                                                                                                                                                                             | B-2                                                                |
| **Rabu, 25 November 2026**     | **SaaS billing (6).** Rekonsiliasi, kuota/usage dasar (user 1/3/10 + AI 50/bln), **gating fitur di backend** (controller/policy), bukan hanya UI.                                                                                                                                                                                                                                              | B-2; Fase 4 — RF4-1                                                |
| **Kamis, 26 November 2026**    | **SaaS billing (7) + panel platform (F-8).** UI tenant "Paket saya" + prop `features`/`useFeatures()` + tipe TS; **panel platform**: kelola paket/harga/add-on dan lihat & atur fitur tiap tenant. Tanpa upgrade/downgrade otomatis (gelombang 2).                                                                                                                                             | B-2; Fase 4 — 4.6                                                  |
| **Senin, 30 November 2026**    | **SaaS billing (8) + onboarding self-service (F-9).** Notifikasi tagihan jatuh tempo + reminder + log; registrasi publik (rate limit, verifikasi email) yang membuat **trial Basic 30 hari**; job retensi 30 hari untuk tenant `expired`.                                                                                                                                                      | B-2; [B.4.3](../IMPLEMENTATION_PLAN.md#b43-harga--siklus-pdr-05)   |

### 5.3 Desember 2026 — SaaS Billing (lanjut), Payment Lite, Code Freeze

| Tanggal                        | Tugas                                                                                                                                                                                                                  | Rujukan           |
| ------------------------------ | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ----------------- |
| **Selasa, 01 Desember 2026**   | **SaaS billing (9).** Test end-to-end di **sandbox** provider: langganan baru, perpanjangan, gagal bayar, pembatalan.                                                                                                  | B-2               |
| **Rabu, 02 Desember 2026**     | **SaaS billing (10).** Hardening: idempotensi, log, penanganan error provider, dokumentasi operasional.                                                                                                                | B-2               |
| **Kamis, 03 Desember 2026** 🚦 | **SaaS billing (11) + Gate Fase 4. CHECKPOINT-2.** Regression penuh + verifikasi acceptance Fase 4 & billing. **Bila lewat >3 hari → billing ke gelombang 2**, sementara pakai **invoice manual**.                     | B-2; Gate Fase 4  |
| **Senin, 07 Desember 2026**    | **Payment Lite (1) — invoice tenant.** Tabel `invoices`, CRUD invoice untuk pelanggan tenant, penomoran, status.                                                                                                       | Fase 5 — B-5 Lite |
| **Selasa, 08 Desember 2026**   | **Payment Lite (2) — payment link.** Integrasi Midtrans Snap / Xendit Invoice; pembuatan link; penyimpanan referensi provider.                                                                                         | B-5 Lite          |
| **Rabu, 09 Desember 2026**     | **Payment Lite (3) — webhook.** Webhook pembayaran **idempoten + terverifikasi signature**; sinkronisasi status invoice; penanganan kedaluwarsa.                                                                       | B-5 Lite          |
| **Kamis, 10 Desember 2026** 🚦 | **Payment Lite (4) — halaman publik. CHECKPOINT-3.** Halaman pembayaran publik + tanda terima + halaman status. **Bila lewat >2 hari → Payment Lite ke gelombang 2.**                                                  | B-5 Lite          |
| **Senin, 14 Desember 2026**    | **Payment Lite (5) — reminder & refund.** Reminder tagihan (email/WhatsApp), refund manual, log.                                                                                                                       | B-5 Lite          |
| **Selasa, 15 Desember 2026**   | **Payment Lite (6) — test sandbox.** End-to-end: bayar sukses, gagal, kedaluwarsa, refund; uji isolasi tenant pada invoice.                                                                                            | B-5 Lite          |
| **Rabu, 16 Desember 2026**     | **Payment Lite (7) — hardening.** Dokumentasi, penanganan error, verifikasi tidak ada kebocoran data antar-tenant.                                                                                                     | B-5 Lite          |
| **Kamis, 17 Desember 2026** 🧊 | **CODE FREEZE.** Integration testing menyeluruh, regression penuh, update semua living document, tandai **Release Candidate**, siapkan checklist deployment. **Batas akhir fase coding** (2 minggu sebelum launching). | Fase 1–4 DoD      |

### 5.4 21 – 31 Desember 2026 — Deployment, Testing & UAT

> Jendela ini **bukan** fase coding. Bila coding meleset, keterlambatan diserap **21–22 Desember** dan testing dipadatkan.

| Tanggal                      | Tugas                                                                                                                                                                                                             | Rujukan               |
| ---------------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | --------------------- |
| **Senin, 21 Desember 2026**  | **Persiapan infrastruktur produksi.** MySQL 8, Redis, queue worker permanen (Supervisor/systemd), scheduler (cron), proses SSR Node, reverse proxy + SSL, `.env` produksi, kredensial provider **mode produksi**. | master plan §17       |
| **Selasa, 22 Desember 2026** | **Deployment + cutover.** Deploy kode, jalankan migrasi, **cutover SQLite → MySQL**, verifikasi tenant pertama, smoke test.                                                                                       | master plan §18.2     |
| **Rabu, 23 Desember 2026**   | **Testing (1).** Acceptance test per modul; uji isolasi tenant **di produksi**; halaman publik + SEO via HTML SSR.                                                                                                | Fase 1–4 Acceptance   |
| **Kamis, 24 Desember 2026**  | **Testing (2).** Uji **backup & restore** produksi; suspend tenant; audit platform; **WhatsApp mode produksi**; **payment mode produksi (nominal kecil)**.                                                        | syarhul P-5; B-2; B-3 |
| **Senin, 28 Desember 2026**  | **Perbaikan temuan.** Bug fixing hasil testing + regression ulang.                                                                                                                                                | —                     |
| **Selasa, 29 Desember 2026** | **UAT / demo stakeholder.** Validasi alur bisnis end-to-end (termasuk alur bayar) + perbaikan akhir.                                                                                                              | —                     |
| **Rabu, 30 Desember 2026**   | **Finalisasi.** Freeze, dokumentasi operasional & runbook, monitoring dasar, verifikasi backup pra-launch.                                                                                                        | master plan §17       |
| **Kamis, 31 Desember 2026**  | **Persiapan go-live.** Checklist akhir, backup pra-launch, konfirmasi DNS/SSL, siap siaga.                                                                                                                        | —                     |
| **Jumat, 01 Januari 2027**   | 🚀 **LAUNCHING.**                                                                                                                                                                                                 | —                     |

---

## 6. Checkpoint & Tangga Fallback

> **Wajib dijalankan.** Jadwal ini tidak punya buffer. Tanpa checkpoint, keterlambatan baru terasa di minggu terakhir — saat sudah tidak bisa ditolong.

### 6.1 Checkpoint

| #    | Tanggal         | Pertanyaan                   | Aksi bila lewat                                                       |
| ---- | --------------- | ---------------------------- | --------------------------------------------------------------------- |
| 🚦 1 | **12 Nov 2026** | WhatsApp bot 2 arah selesai? | Lewat >2 hari → turunkan ke **notifikasi satu arah** (hemat 1–2 hari) |
| 🚦 2 | **03 Des 2026** | SaaS billing selesai?        | Lewat >3 hari → **billing ke gelombang 2**, pakai invoice manual dulu |
| 🚦 3 | **10 Des 2026** | Payment Lite selesai?        | Lewat >2 hari → **Payment Lite ke gelombang 2**                       |
| 🧊 4 | **17 Des 2026** | Semua regression hijau?      | Bila tidak → lanjutkan perbaikan di 21–22 Des, testing dipadatkan     |

### 6.2 Tangga fallback (potong dari atas)

Potong **berurutan** mulai dari yang paling murah dampaknya:

| Urutan | Yang dipotong                    |           Hari dihemat | Dampak bisnis                            |
| -----: | -------------------------------- | ---------------------: | ---------------------------------------- |
|      1 | Billing UI                       | _sudah_ di gelombang 2 | —                                        |
|      2 | Fase 3 domain (`TenantResolver`) | _sudah_ di gelombang 2 | —                                        |
|      3 | SEO automation → gelombang 2     |                      2 | Fondasi SEO tetap ada                    |
|      4 | WhatsApp → satu arah             |                    1–2 | Bot tidak membalas otomatis              |
|      5 | Payment Lite → gelombang 2       |                    7,5 | Tagihan manual sementara                 |
|      6 | Cashflow minimalis → gelombang 2 |   _sudah_ (2026-10-28) | Modul transaksi sudah ada                |
|      7 | Panel platform paket (F-8)       |                      1 | Paket dikelola lewat config/DB sementara |
|      8 | SaaS billing → gelombang 2       |                     10 | Penagihan manual sementara               |
|      9 | WhatsApp → gelombang 2           |                      5 | Tidak ada notifikasi WhatsApp            |

> **Jangan pernah memotong:** P-0, P-1, P-2 (isolasi tenant) dan D-1 (deployment/testing). Itu jaring pengaman produk.

### 6.3 Hasil CHECKPOINT-2 — 2026-12-12

> **Pertanyaan checkpoint:** SaaS billing selesai? **Ya.**

| Verifikasi | Hasil |
| --- | --- |
| `composer test` | ✅ Pint bersih, PHPStan level 7 **0 error**, **646 test / 2786 assertion** hijau |
| `npm run types:check` | ✅ bersih |
| `npm run build` | ✅ 5170 modul, build sukses |
| `npm run check` | ⚠️ 6 berkas markdown gagal format — baseline yang sama sebelum workstream ini; tidak ada temuan baru dari kode |
| Penjadwal | ✅ `subscriptions:check-period`, `billing:reconcile`, `tenants:prune-expired`, dan `db:backup` terdaftar |
| Migrasi | ✅ seluruh migrasi billing dan add-on berstatus `Ran` |
| Acceptance Fase 4 | ✅ 11/11 kriteria; gating backend diuji, `PlanNameBranchGuardTest` menjaga larangan cabang per nama paket |
| Skenario billing | ✅ langganan baru, perpanjangan, gagal bayar, pembatalan, rekonsiliasi, retensi (B-2.9); idempotensi webhook, signature, nominal beda, tenant terhapus (B-2.5/B-2.10) |

**Keputusan:** billing **tidak** dipindah ke gelombang 2. Lanjut ke **07 Des** (Payment Lite). Satu hal yang tetap butuh manusia: transaksi uang nyata di sandbox Midtrans (kredensial + ngrok + bayar di halaman Snap); seluruh alur kode sudah diuji dengan driver asli.

### 6.4 Hasil CHECKPOINT-3 — 2026-12-17

> **Pertanyaan checkpoint:** Payment Lite selesai? **Inti selesai** — invoice tenant (07 Des), payment link (08 Des), webhook terverifikasi + idempoten (09 Des), dan halaman publik + tanda terima + status (10 Des). Sisa **14–16 Des**: reminder & refund, test sandbox, hardening.

| Verifikasi | Hasil |
| --- | --- |
| `composer test` | ✅ Pint bersih, PHPStan level 7 **0 error**, **735 test / 3378 assertion** hijau |
| `npm run types:check` | ✅ bersih |
| `npm run build` | ✅ 5191 modul, build sukses |
| `npm run check` | ⚠️ 6 berkas markdown gagal format — baseline yang sama sebelum workstream ini; tidak ada temuan baru dari kode |
| Migrasi | ✅ `customer_invoices` + kolom pembayaran + `public_token` berstatus `Ran` |
| Alur Payment Lite | ✅ invoice draft → terbit → link Midtrans → webhook lunas/kedaluwarsa → halaman publik/status/tanda terima; klik ganda memakai satu transaksi |
| Idempotensi & signature | ✅ delivery webhook berulang tidak mengubah data, signature salah 403, server key kosong 503, nominal beda tidak melunasi |
| Isolasi tenant | ✅ daftar invoice admin dan halaman publik memakai token opaque; dua tenant dengan nomor invoice sama tetap terpisah |

**Keputusan:** Payment Lite **tidak** dipindah ke gelombang 2. Lanjut ke **14 Des** (reminder & refund). Satu hal yang tetap butuh manusia: transaksi uang nyata di sandbox Midtrans (ngrok + bayar di halaman Snap) untuk tugas 15 Des.

### 6.5 Hasil CHECKPOINT-4 / CODE FREEZE — 2026-12-17

> **Pertanyaan checkpoint:** semua regression hijau? **Ya.** Fase coding ditutup dengan **Release Candidate**; jendela 21–31 Des hanya untuk infrastruktur, deployment, testing, dan UAT.

| Verifikasi | Hasil |
| --- | --- |
| `composer test` | ✅ Pint bersih, PHPStan level 7 **0 error**, **765 test / 3732 assertion** hijau |
| `npm run types:check` | ✅ bersih |
| `npm run build` | ✅ 5191 modul, build sukses |
| `npm run check` | ⚠️ 6 berkas markdown baseline gagal format (sudah ada sebelum workstream ini; tidak ada temuan baru dari kode) |
| Migrasi | ✅ tanpa `Pending`; seluruh migrasi billing, Payment Lite, dan landing berstatus `Ran` |
| Penjadwal | ✅ 6 tugas terdaftar: undangan kedaluwarsa, `db:backup`, `subscriptions:check-period`, `billing:reconcile`, `customer-invoices:remind`, `tenants:prune-expired` |
| Route kritis | ✅ `/webhooks/midtrans`, `/webhooks/whatsapp`, dan empat route publik Payment Lite (`/pay/{token}`) terdaftar |
| Isolasi tenant | ✅ suite isolasi hijau, tanpa test yang di-skip |
| Living document | ✅ `IMPLEMENTATION_PLAN.md`, `phase-04`, `phase-05`, jadwal ini, README, serta runbook billing & Payment Lite diperbarui |
| Kesiapan deployment | ✅ [checklist deployment](../operations/deployment-checklist.md) mencakup pra-deploy, cutover SQLite → MySQL, webhook produksi, smoke test, rollback, dan UAT 21–31 Des |

**Keputusan:** **CODE FREEZE** berlaku mulai 17 Des 2026 — hanya hotfix yang boleh masuk sampai go-live, masing-masing wajib lulus `composer test` + `npm run types:check`. Satu hal yang tetap butuh manusia: pengujian **mode produksi** (kredensial live, Payment Notification URL, WhatsApp Meta, backup/restore MySQL) pada 21–24 Des.

---

## 7. Yang AI Tidak Bisa Percepat — Mulai Sekarang

Item berikut **tidak** dipercepat AI dan memakan **waktu kalender**, bukan hari kerja. Mulai paralel dengan coding.

| Item                                                  | Kenapa                                         | Mulai        |
| ----------------------------------------------------- | ---------------------------------------------- | ------------ |
| Akun **Midtrans/Xendit** (KYC + dokumen perusahaan)   | Verifikasi manual pihak ketiga, 1–7 hari kerja | **Okt 2026** |
| Akun **WhatsApp Business API / BSP**                  | Verifikasi + peninjauan template pesan         | **Okt 2026** |
| Keputusan **provider** (D-05) untuk billing & payment | Keputusan manusia — belum ada di dokumen       | **Okt 2026** |
| Server produksi, domain, DNS, SSL                     | Kredensial & akses akun                        | **Nov 2026** |
| Instance **Redis** produksi                           | Infrastruktur                                  | **Des 2026** |
| Aktivasi **mode produksi** provider (sandbox → live)  | Setelah KYC selesai                            | **Des 2026** |

---

## 8. Aturan Pakai AI Agent

1. **AI menulis, manusia memutuskan.** Keputusan arsitektur & produk tetap manusia.
2. **Review wajib** (tidak boleh auto-merge) untuk: isolasi tenant (`BelongsToTeam`, `TenantContext`), billing, payment webhook, entitlement.
3. Setiap keluaran AI wajib lulus **`composer test` + `npm run types:check`** sebelum merge.
4. **Jangan** mempercayakan migrasi yang menyentuh data produksi ke AI tanpa review manual.
5. **Webhook pihak ketiga wajib idempoten + terverifikasi signature** — jangan terima hasil AI apa adanya.
6. **Test isolasi tenant tidak boleh ditulis ulang** hanya agar hijau. Kalau gagal, itu temuan.
7. Bila AI menghasilkan kode yang tidak bisa kamu jelaskan, **jangan merge**.

---

## 9. Definition of Done & Quality Gate

Sebuah tugas selesai **hanya bila** (master plan §19.2):

1. `composer test` hijau (pint + phpstan level 7 + phpunit).
2. `npm run types:check` hijau.
3. `npm run build` dijalankan sebelum `php artisan test` bila menyentuh frontend.
4. Test isolasi tenant ditambah/diperbarui bila menyentuh model atau endpoint tenant-scoped.
5. Living document fase terkait diperbarui.
6. Tidak ada fitur yang belum disetujui ikut masuk.

**Quality gate tambahan (gelombang 1):**

- Nol hasil pencarian `plan ===`, `=== 'pro'`, `== 'plus'` di `app/`.
- Setiap `withoutTeamScope()` wajib berkomentar alasan.
- Setiap webhook wajib punya test idempotensi.
- Tidak ada kredensial provider yang di-commit.
- Suite isolasi tenant tidak boleh di-_skip_.

---

## 10. Prasyarat Keputusan per Tanggal

| Tugas                     | Tanggal     | Keputusan wajib sudah ada                 |
| ------------------------- | ----------- | ----------------------------------------- |
| Mulai P-2 Global scope    | 07 Okt 2026 | **D-03**                                  |
| Fase 1 dokumentasi (D-01) | 19 Okt 2026 | **D-01**                                  |
| Fase 1 config produksi    | 20 Okt 2026 | **D-09** (adopsi **ADR-13**)              |
| Fase 1 SSR                | 20 Okt 2026 | **ADR-16**                                |
| Fase 2 settings           | 26 Okt 2026 | **D-04**                                  |
| Fase 4 plan               | 03 Nov 2026 | **D-06**, **ADR-06/14**, draft **PDR-01** |
| **WhatsApp**              | 05 Nov 2026 | **Keputusan provider WhatsApp**           |
| **SaaS billing**          | 18 Nov 2026 | **D-05** (provider), **PDR-05**           |
| **Payment Lite**          | 07 Des 2026 | **D-05** (provider)                       |

> Bila keputusan belum ada, **jangan menebak** — geser tugas dan catat di living document.

---

## 11. Pemetaan Prioritas Urgent ↔ Jadwal

| Prioritas                              | Tanggal              | Setara dengan             |
| -------------------------------------- | -------------------- | ------------------------- |
| **P-0** Version control                | 01 Okt 2026          | Fase 1 — 1.1.6            |
| **P-1** Test isolasi tenant            | 05 – 06 Okt 2026     | Fase 1 — 1.2              |
| **P-2** Global scope                   | 07 – 13 Okt 2026     | Fase 2 — 2.1, 2.2         |
| **P-3** MySQL + Redis                  | 14 Okt 2026          | Fase 1 — 1.4.3/1.4.5, §17 |
| **P-4** Istilah "team"                 | 15 Okt 2026          | Fase 1 — 1.1.x + ADR-02   |
| **P-5** Audit + backup                 | 15 Okt 2026          | Fase 2 — 2.4 + §17        |
| Integrasi B-2, B-3, B-5 Lite, B-6, B-8 | 02 Nov – 16 Des 2026 | **Disetujui gelombang 1** |
| B-4, Billing UI, Fase 3 domain         | **Gelombang 2**      | Ditunda                   |

---

## 12. Catatan Penutup

1. Dokumen ini **memperluas lingkup** dibanding v1.0.0 — perluasan itu berdasarkan keputusan pemilik produk (AI agent + empat integrasi).
2. **Perluasan ini bertentangan dengan `phase-05-fitur-masa-depan.md`** yang menyatakan item tersebut DEFERRED. Dokumen fase perlu diperbarui agar tidak saling bertentangan.
3. **P-0 dan P-1 tetap jaring pengaman** dan tidak boleh dikompromikan.
4. Jadwal ini **bersyarat**: berlaku bila percepatan AI benar-benar ±2,4×. [Bagian 6](#6-checkpoint--tangga-fallback) **wajib** dijalankan.
5. Bila 1 Januari terasa terlalu berisiko, opsi paling sehat: **mundurkan launching ke 15 Januari 2027** (+8 hari kerja → buffer ±9 hari).
6. Dokumen ini **melengkapi**, bukan menggantikan `docs/IMPLEMENTATION_PLAN.md` dan kelima dokumen fase.

---

## Riwayat Perubahan

| Versi | Tanggal    | Perubahan                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                | Penulis                            |
| ----- | ---------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ---------------------------------- |
| 1.0.0 | 2026-09-30 | Jadwal implementasi awal (1 Okt 2026 – 1 Jan 2027)                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                       | Software Architect                 |
| 2.0.0 | 2026-09-30 | **Revisi besar.** Pengerjaan dengan AI agent (±2,4×); lingkup bertambah (WhatsApp bot 2 arah, cashflow minimalis, SEO automation, SaaS billing, payment link Lite); Fase 3 domain, Billing UI, dan Full e-commerce dipindah ke gelombang 2; ditambah checkpoint, tangga fallback, dan aturan pemakaian AI                                                                                                                                                                                                                                                                                | Software Architect                 |
| 2.1.0 | 2026-10-28 | **Revisi akibat keputusan paket (PDR-01/03/05/06/07/08, D-05, D-10).** Tiga pekerjaan baru masuk gelombang 1: **F-7 Basic readiness** (form kontak umum + gerbang `lead_management`/seat), **F-8 panel platform paket**, **F-9 onboarding self-service + job retensi**. **Cashflow minimalis dipindah ke gelombang 2** (G-5) sebagai sumber ruang. Fase 4 (3–4 Nov) diperluas ke fitur tingkat modul & kuota; `useFeatures()` pindah ke 26 Nov; 16 Nov jadi Basic readiness; 17 Nov billing mulai; 26 Nov + panel platform; 30 Nov + self-service & retensi. Tangga fallback disesuaikan | Product Owner + Software Architect |
| 2.2.0 | 2026-11-02 | **02 Nov selesai:** SEO automation (B-8 dasar) — `PublicSitemap` sebagai satu pembangun sitemap, `PingSitemapJob` + `TenantCache` untuk deduplikasi per tenant, `PublicSeoObserver` sebagai pemicu, `config/seo.php` untuk endpoint (kosong secara default), `sameAs` dari `social_links`. Ikut diperbaiki: listener `JobProcessing` tidak lagi menghapus tenant pada koneksi `sync` (job inline tidak boleh merusak konteks request). Suite **385 test / 1583 assertion** hijau | AI agent + Software Architect |
| 2.3.0 | 2026-11-26 | **17 Nov selesai:** SaaS billing (1) — tabel `plans`/`subscriptions` + model + mesin status (`SubscriptionStatus`) + `config/billing.php` (harga §B.4.3) + `PlanSeeder`; satu langganan berjalan per tenant dijamin unique index pada kolom ter-GENERATE. Detail di [phase-05 B-2.1](phase-05-fitur-masa-depan.md#b21-tabel-langganan--mesin-status--selesai-2026-11-26-tugas-17-nov). Suite **515 test / 2257 assertion** hijau | AI agent + Software Architect |
| 2.4.0 | 2026-11-26 | **18 Nov selesai:** SaaS billing (2) — `SubscriptionService` (trial 30 hari, aktivasi tanpa kehilangan hari, past_due/grace, batal trial vs batal akhir periode), `BillingInterval` + kolom `billing_interval`, dan `SubscriptionEntitlementSource` menggantikan `NoSubscriptionSource` (plan = langganan berjalan; tanpa langganan = plan default). Detail di [phase-05 B-2.2](phase-05-fitur-masa-depan.md#b22-subscription-service--integrasi-entitlement--selesai-2026-11-26-tugas-18-nov). Suite **541 test / 2318 assertion** hijau | AI agent + Software Architect |
| 2.5.0 | 2026-11-26 | **19 Nov selesai:** SaaS billing (3) — tabel + model `invoices` (unik per `subscription_id`+`period_start`), `InvoiceService` (tagihan periode berikutnya dari harga config, periode dibayar selalu punya invoice, invoice terlambat di-`void`), command harian `subscriptions:check-period` + `SubscriptionPeriodChecker` (tutup periode, `past_due`, `expired`, batal), dan dunning 3× email (`billing.dunning.days` = 0/3/6). Detail di [phase-05 B-2.3](phase-05-fitur-masa-depan.md#b23-invoice--periode-langganan--job-harian--dunning--selesai-2026-11-26-tugas-19-nov). Suite **558 test / 2389 assertion** hijau | AI agent + Software Architect |
| 2.6.0 | 2026-11-26 | **23 Nov selesai:** SaaS billing (4) — kontrak `PaymentGateway` + DTO/enum status, `MidtransGateway` (Snap create + status lookup, Basic auth, sandbox default), `UnconfiguredPaymentGateway` (`BILLING_DRIVER=none`) yang menolak semua panggilan, `InvoicePayment` (satu link per invoice, disimpan di `payment_token`/`payment_url`), serta binding driver. Detail di [phase-05 B-2.4](phase-05-fitur-masa-depan.md#b24-integrasi-provider-midtrans--selesai-2026-11-26-tugas-23-nov). Suite **571 test / 2426 assertion** hijau | AI agent + Software Architect |
| 2.7.0 | 2026-11-26 | **24 Nov selesai:** SaaS billing (5) — route `POST /webhooks/midtrans` di luar grup `web`, middleware `VerifyMidtransSignature` (SHA-512 + `hash_equals`, 400/403/503), tabel `payment_events` (unique provider+order+transaction+status) untuk idempotensi, `MidtransWebhookProcessor` (settlement → invoice lunas + aktivasi untuk periode invoice; expire/deny → `void`; nominal beda ditolak; kegagalan → 5xx agar provider retry). Detail di [phase-05 B-2.5](phase-05-fitur-masa-depan.md#b25-webhook-pembayaran-idempoten--terverifikasi--selesai-2026-11-26-tugas-24-nov). Suite **583 test / 2471 assertion** hijau | AI agent + Software Architect |
| 2.8.0 | 2026-11-30 | **30 Nov selesai:** SaaS billing (8) + onboarding self-service (F-9) — registrasi publik dengan verifikasi email, tenant + trial Basic 30 hari atomik, throttling per email/IP, suspend tenant saat subscription berakhir, dan job retensi harian yang menghapus permanen tenant setelah 30 hari. Notifikasi dunning kini mencatat pengiriman dan memiliki tautan ke halaman billing. Suite **638 test / 2721 assertion** hijau | AI agent + Software Architect |
| 2.9.0 | 2026-12-12 | **01 Des selesai:** SaaS billing (9) — test end-to-end sandbox menjalankan langganan baru, perpanjangan, gagal bayar, pembatalan, dan rekonsiliasi lewat route/command asli dengan `MidtransGateway` sungguhan (hanya socket di-fake). Celah ditutup: invoice pertama kini diterbitkan saat registrasi untuk periode setelah trial, sehingga tenant trial punya tagihan yang bisa dibayar. Detail di [phase-05 B-2.9](phase-05-fitur-masa-depan.md#b29-test-end-to-end-sandbox--selesai-2026-12-12-tugas-01-des). Suite **643 test / 2775 assertion** hijau | AI agent + Software Architect |
| 2.10.0 | 2026-12-12 | **02 Des selesai:** SaaS billing (10) — hardening: job periode mengisolasi kegagalan per tenant (exit 1, tenant lain tetap diproses), rekonsiliasi menolak jalan tanpa `MIDTRANS_SERVER_KEY`, notifikasi untuk tenant yang sudah dihapus tidak lagi memicu 5xx berulang, log pelunasan/aktivasi ditambah, dan [runbook operasional](../operations/billing-runbook.md) ditulis. Detail di [phase-05 B-2.10](phase-05-fitur-masa-depan.md#b210-hardening-billing--selesai-2026-12-12-tugas-02-des). Suite **646 test / 2786 assertion** hijau | AI agent + Software Architect |
| 2.11.0 | 2026-12-12 | **03 Des selesai:** SaaS billing (11) + Gate Fase 4 — **CHECKPOINT-2 lulus**. Regression penuh: **646 test / 2786 assertion** hijau, PHPStan 0 error, Pint bersih, `npm run types:check` dan `npm run build` bersih, 11/11 acceptance Fase 4, empat perintah penjadwal terdaftar, seluruh migrasi billing `Ran`. Billing **tidak** dipindah ke gelombang 2. Catatan: `npm run check` masih gagal pada 6 berkas markdown yang sudah gagal sebelum workstream ini. Hasil lengkap di [§6.3](#63-hasil-checkpoint-2--2026-12-12) | AI agent + Software Architect |
| 2.12.0 | 2026-12-12 | **04 Des selesai (lembur UX):** landing SaaS dinamis — tabel `platform_settings`, `PlatformLanding`, editor `/platform/landing` (bagian terpandu + audit `landing.updated`), `HomeController` dengan harga dari katalog paket, landing baru, serta `/platform/login` yang mengarahkan operator ke Dashboard SaaS dan menolak akun tenant. Ikut ditambahkan `PlatformLandingSeeder` yang idempoten (tidak menimpa editan operator), test `FreshInstallSeedTest` yang membuktikan `migrate --seed` penuh bekerja di database baru, dan README diperbarui dengan kredensial operator serta aturan seeder. Template universal menyusul 05–06 Des. Suite **662 test / 2900 assertion** hijau | AI agent + Software Architect |
| 2.13.0 | 2026-12-12 | **05 Des selesai (lembur UX):** arsitektur template universal — `PublicTemplate` (Klasik/Modern), pilihan disimpan di `teams.settings.public_template` tanpa migrasi, pemilih di CMS Profil Perusahaan dengan gating `template_selection`, halaman publik dipecah menjadi shell + `templates/Klasik.vue` + `templates/Modern.vue` (di-load terpisah), serta test default/validasi/isolasi/gating. Template Editorial menyusul 06 Des. Suite **671 test / 2954 assertion** hijau | AI agent + Software Architect |
| 2.14.0 | 2026-12-12 | **06 Des selesai (lembur UX):** template **Editorial** aktif + QA — layout majalah (serif, ruled sections, karya unggulan), ketiga template bisa dipilih lewat pemilih yang sama, test default/validasi/isolasi/gating diperluas, dan regression penuh hijau. Suite **673 test / 2967 assertion** hijau | AI agent + Software Architect |
| 2.15.0 | 2026-12-17 | **07–16 Des selesai:** Payment Lite (1)–(7) — tabel `customer_invoices` terpisah dari `invoices` SaaS billing (nomor `INV-YYYYMM-NNNN` per tenant/bulan, status draft → open → paid/void/refunded), CRUD + aksi status dengan permission `invoice:manage` (Owner + Admin) dan entitlement `payment_gateway`; payment link Midtrans Snap dengan order id `CI-{team_id}-{number}`, callbacks finish/unfinish/error kembali ke aplikasi, dan link idempoten; webhook `/webhooks/midtrans` terverifikasi signature + idempoten (settlement → paid, expire/deny → void, nominal dicek, tenant terhapus aman); halaman publik `pay/{token}` (bayar, status, tanda terima) dengan token opaque 48 karakter; reminder `customer-invoices:remind` (jadwal H-3/0/+3/+7, email utama + WhatsApp pelengkap) dan refund manual; test sandbox end-to-end + hardening + [runbook Payment Lite](../operations/payment-runbook.md). Detail di [phase-05 B-5 Lite](phase-05-fitur-masa-depan.md). Suite **765 test / 3732 assertion** hijau | AI agent + Software Architect |
| 2.16.0 | 2026-12-17 | **17 Des selesai — CODE FREEZE / Release Candidate.** Regression penuh: **765 test / 3732 assertion** hijau, PHPStan level 7 0 error, Pint bersih, `npm run types:check` dan `npm run build` bersih, tidak ada migrasi `Pending`, 6 tugas penjadwal terdaftar, route webhook & publik Payment Lite terverifikasi. Living document diperbarui (master plan, phase-04, phase-05, jadwal ini, README) dan [checklist deployment](../operations/deployment-checklist.md) disiapkan untuk 21–31 Des. **CHECKPOINT-4 lulus** — fase coding ditutup; hanya hotfix sampai go-live. Hasil lengkap di [§6.5](#65-hasil-checkpoint-4--code-freeze--2026-12-17) | AI agent + Software Architect |
| 2.17.0 | 2026-12-29 | **Pekerjaan 29 Des selesai + rencana Basic readiness:** operator platform dipisah dari tenant (akun `operator@alfatech.id`, mutual-exclusive login/middleware), panel SaaS diperkaya (ringkasan, paket/MRR, filter, aktivitas audit), template publik `Klasik` digeneralisasi + `Netral`, pemilih template pindah ke Pengaturan (Owner/Admin), dan rencana [Basic Readiness & Hardening](basic-readiness-hardening.md) dibuat. Suite **778 test / 3824 assertion** hijau, PHPStan 0 error, Pint bersih, `npm run types:check` & `npm run build` bersih | syahrul + AI agent |
| 2.18.0 | 2026-12-29 | **Basic readiness selesai (Tema 1, 2, 3, 5, 6; Tema 4 GA dialihkan ke Yuda):** label subdomain & file upload jujur (“segera hadir”), CMS profil Basic lengkap (deskripsi, narahubung, produk, sosial link), dashboard onboarding Basic, validasi URL sosial, smoke test alur Basic end-to-end. Verifikasi akhir: **782 test / 3897 assertion** hijau, PHPStan 0 error, Pint bersih, `npm run types:check` & `npm run build` bersih; `syahrul-dev` di-merge ke `dev` | syahrul + AI agent |
| 2.19.0 | 2026-12-29 | **Upload gambar portofolio Basic (tindak lanjut BR-07):** endpoint upload dalam simpan/ubah portofolio dengan validasi JPG/PNG/WebP maks 2MB, disimpan lewat `TenantStorage` di `tenants/{team_id}/portfolio`, disajikan lewat route media publik terbatas `/media/tenants/{teamId}/portfolio/{file}` (hanya tenant visible + MIME gambar), cleanup file lama saat diganti/dihapus, gating `file_upload`, UI upload + pratinjau di portofolio; label fitur kembali “Upload Gambar & File”. Suite **787 test / 3919 assertion** hijau, PHPStan 0 error, Pint bersih, `npm run types:check` & `npm run build` bersih | syahrul + AI agent |
