# Fase 5 — Fitur Masa Depan (Backlog Terkendali)

> **Status:** CAMPURAN — sebagian item **disetujui (gelombang 1)**, sisanya **BACKLOG — tidak boleh dimulai.**
>
> 🧊 **PEMBARUAN 2026-12-17 — CODE FREEZE / Release Candidate.** Seluruh item gelombang 1 yang dijadwalkan **selesai dan tervalidasi**: B-2 (SaaS billing), B-3 (WhatsApp dua arah), B-5 Lite (Payment Lite 1–7), dan B-8 (SEO automation dasar). Fase coding berhenti; jendela 21–31 Des untuk deployment, testing & UAT (lihat [`implementation-schedule.md`](implementation-schedule.md) §6.5 dan [`deployment-checklist.md`](../operations/deployment-checklist.md)). Item **BACKLOG/DEFERRED** di dokumen ini tetap tidak boleh dikerjakan.
> **Ketergantungan:** Fase 1–4 selesai **dan** fitur produk terkait sudah **disetujui** tim.
> **Menambah fitur produk?** ✅ Ya — itulah alasan fase ini dipisahkan.
> **Dokumen induk:** [`../IMPLEMENTATION_PLAN.md`](../IMPLEMENTATION_PLAN.md)

> ✅ **PEMBARUAN 2026-09-30 — sebagian item dipromosikan ke gelombang 1.**
> Pemilik produk menyetujui **lima item** masuk gelombang 1 (target launching **1 Januari 2027**) dengan bantuan AI agent:
> **B-2** (SaaS subscription billing saja), **B-3** (WhatsApp bot **dua arah**), **B-5 Lite** (payment link/invoice — **bukan** e-commerce penuh), **B-6** (cashflow **minimalis**), dan **B-8** (SEO automation **dasar**).
> Item lain di dokumen ini **tetap DEFERRED**. Urutan & tanggal kerja: [`implementation-schedule.md`](implementation-schedule.md) v2.0.0.
> **Lingkup versi gelombang 1 sengaja dipersempit** — jangan melebar tanpa keputusan baru.

> ℹ️ **Penomoran kode = warisan (D-01, 2026-10-19).** Komentar `ADR-*`/`PDR-*` di kode memakai penomoran dokumen lama; artinya ada di [Lampiran C](../IMPLEMENTATION_PLAN.md#lampiran-c--referensi-aturan-lama-legacy), bukan di Lampiran B.

> ⚠️ **PERINGATAN PENTING**
> Dokumen ini **bukan** rencana kerja. Ini adalah **daftar tunggu** agar ide-ide produk tidak "bocor" ke fase fondasi.
> **Setiap** item di sini memerlukan **persetujuan produk** terpisah sebelum boleh dikerjakan. Tidak ada satu pun item yang boleh dikerjakan atas dasar "kelihatannya akan dibutuhkan".
> Item yang **sudah** disetujui dikerjakan **lewat `implementation-schedule.md`**, bukan langsung dari daftar ini.

> ⚠️ **Living document.** Setiap item yang disetujui harus dipecah menjadi fase/dokumen tersendiri, bukan dikerjakan langsung dari daftar ini.

---

## Objective

Menjaga jejak ide fitur SaaS **tanpa** mengimplementasikannya, sekaligus mencatat **apa yang sudah disiapkan** untuk masing-masing sehingga nanti tidak perlu membongkar fondasi.

Fase ini menjawab pertanyaan: _"Kalau fitur ini benar-benar disetujui, seberapa besar pekerjaannya, dan fondasi apa yang sudah ada?"_

---

## Scope

### Termasuk

- Daftar ide fitur beserta: kesiapan fondasi, pekerjaan yang tersisa, kebutuhan infrastruktur, risiko, dan prasyarat keputusan.
- Kriteria "kapan item boleh masuk fase nyata".
- **Pencatatan item yang telah dipromosikan** ke gelombang 1 (lihat blok pembaruan di atas).

### Tidak termasuk

- **Item yang masih berstatus DEFERRED** — implementasi apa pun atas item tersebut dilarang dari dokumen ini.
- Migrasi atau pembuatan tabel untuk item yang belum disetujui.
- Pengerjaan langsung dari daftar ini: item yang disetujui **wajib** dikerjakan lewat dokumen fase atau `implementation-schedule.md`.

---

## Prerequisites (untuk mengaktifkan item apa pun)

| Prasyarat                          | Keterangan                                            |
| ---------------------------------- | ----------------------------------------------------- |
| Persetujuan produk tertulis        | Nama fitur, tier, dan perilaku harus jelas            |
| Keputusan billing (D-05)           | Bila fitur berkaitan dengan penagihan                 |
| Entitlement aktif (Fase 4)         | Fitur berbayar harus dapat dibatasi                   |
| Isolasi tenant terjamin (Fase 1–2) | Fitur baru tidak boleh menambah jalur kebocoran       |
| Pemecahan menjadi fase baru        | Item tidak boleh dikerjakan langsung dari dokumen ini |

**Kriteria kelayakan masuk fase nyata (wajib semuanya):**

1. Ada pihak yang menyetujui dan bertanggung jawab atas fitur tersebut.
2. Ada definisi perilaku yang cukup untuk ditulis sebagai acceptance criteria.
3. Ada jawaban atas pertanyaan "bagaimana fitur ini dibatasi antar-tenant?".
4. Ada perkiraan dampak biaya operasional (bila ada layanan pihak ketiga).
5. Fondasi yang dibutuhkan (dari Fase 1–4) sudah ada.

---

## Current State

Setelah Fase 1–4 (yang direncanakan):

| Fondasi        | Kondisi                                                    |
| -------------- | ---------------------------------------------------------- |
| Isolasi tenant | Terjamin lewat global scope + test                         |
| Konteks tenant | Tersedia untuk request, job, command                       |
| Storage        | Konvensi `tenants/{id}/…` + seam siap (belum ada upload)   |
| Domain         | Resolusi tenant terabstraksi; tabel `domains` masih desain |
| SEO            | Meta/OG/canonical/sitemap/robots per tenant                |
| Entitlement    | `Feature` enum + plan di config + `Team::can()`            |
| Billing        | Skema + service + invoice/dunning + driver Midtrans + webhook + rekonsiliasi/kuota/gating (B-2.1–B-2.6) + UI "Paket saya" & panel platform (B-2.7); self-service menyusul |
| Audit platform | Tersedia                                                   |

Idiom fitur yang belum ada: katalog/produk, pesanan, keranjang, pembayaran, WhatsApp, AI, analitik, kuota.

---

## Tasks

> **Tidak ada tugas yang boleh dikerjakan langsung dari dokumen ini.** Setiap item harus dijadwalkan lebih dulu (lihat `implementation-schedule.md`). Item yang masih **DEFERRED** tidak boleh dikerjakan sama sekali.

### Item B-1 — Custom Domain (Penuh)

| Aspek                   | Keterangan                                                                                                                                                                          |
| ----------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| **Status**              | ❌ Belum disetujui (PDR-04)                                                                                                                                                         |
| **Tier terkait**        | Plus / Pro (ide)                                                                                                                                                                    |
| **Fondasi siap**        | ✅ `TenantResolver` (Fase 3), `config/tenancy.php`, route publik terpisah, kebijakan keamanan Host header tertulis                                                                  |
| **Sisa pekerjaan**      | Tabel `domains` + migrasi; CRUD domain untuk tenant; verifikasi kepemilikan (TXT/CNAME); `ResolveTenantFromHost` middleware; redirect domain non-primer; SSL otomatis; DNS wildcard |
| **Infrastruktur**       | Wildcard DNS, reverse proxy meneruskan `Host`, ACME/Let's Encrypt (Caddy) atau Cloudflare for SaaS, domain staging                                                                  |
| **Risiko utama**        | Host header injection, domain takeover, redirect loop, cookie lintas domain                                                                                                         |
| **Prasyarat keputusan** | PDR-04, D-08                                                                                                                                                                        |
| **Estimasi besar**      | Tinggi — melibatkan aplikasi + infra + dukungan pelanggan                                                                                                                           |

### Item B-2 — Billing & Subscription ✅ **GELOMBANG 1**

| Aspek                   | Keterangan                                                                                                                            |
| ----------------------- | ------------------------------------------------------------------------------------------------------------------------------------- |
| **Status**              | ✅ **Disetujui 2026-09-30** — gelombang 1, **hanya sisi langganan SaaS** (tenant → platform). UI upgrade/downgrade tetap gelombang 2. ✅ **CHECKPOINT-2 lulus 2026-12-12** — billing tetap di gelombang 1. |
| **Fondasi siap**        | ✅ Entitlement (Fase 4); ✅ tabel + mesin status (B-2.1); ✅ service + sumber entitlement billing (B-2.2); ✅ invoice + dunning (B-2.3); ✅ driver Midtrans (B-2.4); ✅ webhook terverifikasi (B-2.5); ✅ rekonsiliasi + kuota dasar + gating backend (B-2.6); ✅ add-on + UI "Paket saya" + panel platform (B-2.7); ✅ registrasi self-service + trial Basic + retensi 30 hari (B-2.8); ✅ test end-to-end sandbox (B-2.9); ✅ hardening + runbook operasional (B-2.10) |
| **Sisa pekerjaan**      | Upgrade/downgrade & pembelian add-on mandiri (gelombang 2)                                                                            |
| **Catatan Indonesia**   | Midtrans/Xendit **bukan** subscription billing penuh — status langganan kemungkinan harus dikelola sendiri (job pengecekan periode)   |
| **Risiko utama**        | Uang nyata: kesalahan status = kerugian finansial; webhook tidak idempoten; penagihan ganda                                           |
| **Prasyarat keputusan** | D-05, PDR-05                                                                                                                          |
| **Estimasi besar**      | Tinggi                                                                                                                                |

#### B-2.1 Tabel langganan + mesin status — ✅ Selesai 2026-11-26 (tugas 17 Nov)

| Bagian | Yang dibangun |
| --- | --- |
| **`plans`** | Migrasi + model `Plan` (`code` unik, `name`, `description`, `price_monthly`, `price_yearly`, `is_active`) + `PlanSeeder` yang menyalin nama dari `config/plans.php` dan harga/deskripsi dari `config/billing.php` |
| **`subscriptions`** | Migrasi + model `Subscription` (`plan_code`, `status`, `trial_ends_at`, `current_period_start`/`end`, `canceled_at`, `provider`, `provider_reference`, `ended_at`) |
| **Mesin status** | `App\Enums\SubscriptionStatus`: `trialing`, `active`, `past_due`, `canceled`, `expired` + `allowedTransitions()`, `canTransitionTo()`, `isFinal()`, `grantsAccess()` |
| **Konfigurasi harga** | `config/billing.php`: Basic 149rb/1,49jt, Plus 349rb/3,49jt, Pro 799rb/7,99jt; trial 30 hari, grace 7 hari, retensi 30 hari (§B.4.3) |

Keputusan yang perlu diingat:

- **Satu langganan berjalan per tenant dijamin database.** "Berjalan" = `ended_at IS NULL`, bukan status: langganan yang dibatalkan tetap berjalan sampai periodenya habis. MySQL dan PostgreSQL tidak punya bentuk index parsial yang sama, jadi kolom ter-GENERATE `current_team_id` (`case when ended_at is null then team_id else null end`) diberi unique index — NULL boleh berulang di ketiga engine, termasuk SQLite yang dipakai test.
- **`plans` bukan sumber entitlement.** Fitur & kuota tetap di `config/plans.php` (ADR-14, D-06); tabel hanya menyimpan metadata komersial supaya invoice dan panel platform tidak perlu deploy untuk membaca harga.
- **`suspended` bukan status langganan.** Suspensi platform tetap `teams.suspended_at` (Fase 2) agar dua sebab tidak tercampur dan mencabut satu tidak mencabut yang lain.
- **`past_due` masih memberi akses.** Masa tenggang 7 hari (§B.4.3) berlaku; memotong fitur pada kegagalan tagihan pertama akan menghukum tenant yang kartunya sekadar kedaluwarsa.
- **Transisi belum menulis apa pun.** Enum memegang aturan saja; service (tugas 18 Nov) yang menyimpan periode, `canceled_at`, `ended_at`, dan invoice. `trialing → expired` disediakan untuk trial yang berakhir tanpa pembayaran.
- **Demo tenant memakai Pro.** `AlfatechDemoSeeder` membuat langganan Pro aktif untuk `alfatech` (§B.4.3), supaya begitu sumber entitlement billing dipasang (tugas 18 Nov) tenant demo sudah melihat seluruh fitur.

Test: `SubscriptionStatusTest` (matriks transisi persis diagram §4.5.3, status final, akses saat grace, semua status terjangkau dari trial, label unik), `BillingConfigTest` (harga = §B.4.3, tahunan = 10× bulanan, durasi siklus), `PlanSeederTest` (salinan config, idempoten, `active()`), `SubscriptionTableTest` (satu langganan berjalan per tenant, baris berakhir tidak memblokir pengganti, cast enum, isolasi tenant).

#### B-2.2 Subscription service + integrasi entitlement — ✅ Selesai 2026-11-26 (tugas 18 Nov)

| Bagian | Yang dibangun |
| --- | --- |
| **Service** | `App\Support\Billing\SubscriptionService`: `startTrial()`, `activate()`, `markPastDue()`, `markExpired()`, `cancel()`, `markCanceled()` — satu-satunya penulis tabel `subscriptions` |
| **Interval** | `App\Enums\BillingInterval` (`monthly`/`yearly`) + kolom `subscriptions.billing_interval` (null saat trial, diisi saat pembayaran pertama) + `advance()` yang anti-overflow (31 Jan → 28 Feb) |
| **Entitlement** | `App\Support\Billing\SubscriptionEntitlementSource` dibinding menggantikan `NoSubscriptionSource` (dihapus): plan ditentukan langganan berjalan; tanpa langganan → `config('plans.default_plan')` |
| **Exception** | `InvalidSubscriptionTransition` (transisi ditolak mesin status) dan `SubscriptionAlreadyRunning` (trial kedua saat masih ada langganan berjalan) |

Keputusan yang perlu diingat:

- **Semua transisi lewat service.** Controller/job/webhook tidak boleh menulis `status` langsung; service memeriksa `SubscriptionStatus::canTransitionTo()` lebih dulu. Kesalahan status = kesalahan tagihan, bukan kosmetik.
- **Pembayaran tidak menghanguskan hari.** Periode berbayar baru mulai di akhir periode yang sudah dibayar (atau akhir trial); bila periode lama sudah lewat, periode baru mulai saat pembayaran. Tanpa prorata karena Midtrans tidak punya prorata (D-05).
- **Batal berbeda untuk trial dan berbayar.** Trial berakhir seketika; langganan berbayar tetap `active` sampai `current_period_end` dan hanya berhenti diperpanjang — `canceled_at` mencatat kapan diminta, dan `markCanceled()` (dipanggil job periode, tugas 19 Nov) yang menutup statusnya.
- **`past_due` tetap memberi akses.** Grace 7 hari (§B.4.3) berarti fitur belum dicabut pada kegagalan tagihan pertama; `markExpired()` yang mengakhiri.
- **Entitlement membaca langganan berjalan yang masih memberi akses.** `expired`/`canceled`/tanpa langganan → plan default; mematikan tenant sepenuhnya tetap urusan `teams.suspended_at` + job retensi, bukan plan.
- **`$team->can()` tetap aman di luar request.** Sumber entitlement membungkus query-nya dalam `TenantContext::runFor($team, …)`, karena `subscriptions` dijaga global scope dan pertanyaan entitlement juga muncul dari command dan test.
- **Add-on kini nyata.** `addonFeaturesFor()` membaca `tenant_addons` sejak tugas 26 Nov — fitur yang tidak dibeli tetap tidak muncul, dan add-on tidak mengubah label paket.

Test: `SubscriptionServiceTest` (trial, konversi trial→aktif dengan/tanpa sisa hari, tahunan, past_due → aktif/expired, batal trial vs berbayar, penutupan periode, transisi terlarang, trial kedua ditolak), `SubscriptionEntitlementTest` (tanpa langganan = default, aktif/trial/past_due menentukan plan, expired jatuh ke default, langganan berjalan menang atas yang sudah berakhir, binding asli terpasang), `BillingIntervalTest` (anti-overflow & label).

#### B-2.3 Invoice + periode langganan + job harian + dunning — ✅ Selesai 2026-11-26 (tugas 19 Nov)

| Bagian | Yang dibangun |
| --- | --- |
| **`invoices`** | Migrasi + model `Invoice` + factory: nomor deterministik `INV-{tanggal mulai}-{subscription}`, `status` (`open`/`paid`/`void`), `billing_interval`, `amount`, `currency`, periode, `due_at`, `paid_at`, `reminders_sent`, `reminded_at`, `provider`(+`_reference`); unik `(subscription_id, period_start)` |
| **`InvoiceService`** | `issueNext()` menagih periode berikutnya dari harga `config/billing.php`; `recordPaidPeriod()` memastikan setiap periode yang dibayar punya invoice; `markPaid()` idempoten |
| **Job harian** | Command `subscriptions:check-period` (jadwal 00:30) + `SubscriptionPeriodChecker`: batal→selesai, trial habis→`expired`, periode aktif habis→invoice + `past_due`, grace habis→`expired`, selain itu kirim pengingat |
| **Dunning** | `InvoiceDunning` + `config('billing.dunning.days')` = `[0, 3, 6]` + notifikasi email `SubscriptionPaymentReminder` ke owner (langsung, bukan antrean) |

Keputusan yang perlu diingat:

- **Satu invoice per periode dijamin database.** Unique index `(subscription_id, period_start)` membuat job yang jalan dua kali atau webhook yang dikirim ulang tidak mungkin menagih bulan yang sama dua kali (RSK-02).
- **Harga dibekukan saat invoice terbit.** `amount` disalin dari config; perubahan harga setelahnya tidak menulis ulang tagihan yang sudah dikirim.
- **Trial tidak ditagih saat habis.** Trial berakhir → `expired` sesuai diagram §4.5.3. Sejak onboarding self-service (tugas 30 Nov), invoice pertama diterbitkan saat registrasi untuk periode **setelah** trial, sehingga tenant bisa membayar lebih awal; pembayaran tidak memotong trial karena aktivasi dimulai di akhir trial.
- **Pembayaran terlambat tidak menagih ganda.** Periode baru mulai saat pembayaran, sehingga invoice lama yang sudah terbit untuk periode yang dilewati di-`void`, lalu invoice periode baru dicatat lunas — riwayatnya tetap terlihat.
- **Pengingat dihitung dari `due_at` (akhir periode), tiga kali, berhenti sendiri.** Progres disimpan di `reminders_sent`, jadi command aman dijalankan berkali-kali sehari dan pengingat terakhir (hari ke-6) selalu jatuh sebelum grace 7 hari habis.
- **Email dikirim langsung.** Janji §B.4.3 adalah tiga pengingat; pengingat yang hilang karena worker mati akan memutus langganan tanpa pemberitahuan.
- **Tenant tanpa owner tidak dihitung.** Pengingat dilewati dan dicatat di log, agar masalah data tidak diam-diam menghabiskan slot pengingat.
- **`markPaid()` idempoten.** Webhook (tugas 24 Nov) bisa datang dua kali; `paid_at` dan referensi pertama yang dipertahankan.

Test: `InvoiceServiceTest` (harga bulanan/tahunan, idempotensi per periode, invoice trial, aktivasi → invoice lunas, pembayaran terlambat → invoice lama `void`, `markPaid` dua kali), `SubscriptionPeriodCheckerTest` (periode aktif → invoice + `past_due` + pengingat, periode belum habis tidak disentuh, tiga pengingat sesuai jadwal, expire saat grace habis, batal & trial tanpa invoice, `past_due` tanpa invoice dibuatkan), `CheckSubscriptionPeriodCommandTest` (lintas tenant tanpa konteks request, dijalankan dua kali tidak menggandakan tagihan/pengingat), `BillingConfigTest` (jadwal dunning).

#### B-2.4 Integrasi provider Midtrans — ✅ Selesai 2026-11-26 (tugas 23 Nov)

| Bagian | Yang dibangun |
| --- | --- |
| **Kontrak** | `App\Contracts\PaymentGateway` (`createTransaction`, `fetchStatus`) + DTO `PaymentTransaction`/`PaymentStatusResult` + enum `PaymentStatus` (`pending`/`paid`/`failed`/`expired`/`refunded`) |
| **Midtrans** | `MidtransGateway`: Snap `/snap/v1/transactions` di host `app.*` (order id = nomor invoice, expiry = grace 7 hari, callbacks finish/unfinish/error kembali ke halaman "Paket saya") dan `/v2/{order_id}/status` di host `api.*`; HTTP Basic server key; sandbox default, produksi harus eksplisit |
| **Tanpa kredensial** | `UnconfiguredPaymentGateway` + `BILLING_DRIVER=none` (default): menolak setiap panggilan, tidak pernah berpura-pura membuat link |
| **Pembayaran invoice** | `InvoicePayment::start()` membuat satu link per invoice dan menyimpannya (`payment_token`/`payment_url`); invoice `paid`/`void` ditolak (`InvoiceNotPayable`). `refresh()` hanya membaca status |
| **Skema** | Kolom `invoices.payment_token` + `invoices.payment_url` |

Keputusan yang perlu diingat:

- **Order id Midtrans = nomor invoice.** Itu yang membuat permintaan ulang tidak membuka transaksi kedua, dan nanti membuat webhook bisa dipetakan ke invoice tanpa tabel bantu.
- **Link disimpan, bukan dibuat ulang.** UI (26 Nov) menampilkan link yang sama; periode yang sama tidak pernah punya dua transaksi.
- **Penerapan status bukan tugas provider.** `refresh()` dan webhook hanya membaca/menyampaikan; yang mengubah invoice + langganan adalah webhook terverifikasi (tugas 24 Nov) dan rekonsiliasi (tugas 25 Nov).
- **Status tak dikenal = `pending`, bukan `paid`.** Memberi akses atas kata yang tidak dipahami adalah tebakan dengan uang tenant di belakangnya.
- **Sandbox adalah default.** Produksi menuntut `MIDTRANS_IS_PRODUCTION=true` **dan** server key live, sehingga `.env` yang tersalin tidak diam-diam menagih pelanggan sungguhan.
- **Pesan error tidak memuat server key** — hanya status HTTP dan `status_message` dari Midtrans.

Test: `MidtransGatewayTest` (payload/URL/auth Basic, expiry = grace, request kedua tidak membuat transaksi baru, host produksi, invoice lunas/void ditolak, gateway `none` menolak, server key kosong gagal sebelum request, respons gagal/tak terduga jadi error, 11 status Midtrans diterjemahkan, lookup gagal jadi error), `PaymentStatusTest` (hanya `paid` yang melunasi invoice).

#### B-2.5 Webhook pembayaran idempoten + terverifikasi — ✅ Selesai 2026-11-26 (tugas 24 Nov)

| Bagian | Yang dibangun |
| --- | --- |
| **Route** | `POST /webhooks/midtrans`, di luar grup `web` (tanpa sesi/CSRF), hanya dilindungi middleware signature |
| **Verifikasi** | `VerifyMidtransSignature`: SHA-512 `order_id + status_code + gross_amount + server_key` dengan `hash_equals`; 400 payload tak lengkap, 503 server key kosong, 403 signature salah |
| **Idempoten** | Tabel + model `payment_events` dengan unique `(provider, order_id, transaction_id, transaction_status)`; delivery ulang berhenti di baris yang sudah `processed_at` |
| **Sinkronisasi** | `MidtransWebhookProcessor`: `settlement`/`capture`+accept → invoice lunas (`provider_reference` = transaction id) + langganan aktif untuk **periode invoice**; `expire`/`deny`/`cancel`/`failure` → invoice `void`; `pending` → tidak ada perubahan; refund/chargeback → log untuk tindak lanjut manual |
| **Gagal/retry** | Kegagalan saat menerapkan dicatat di `payment_events.error` lalu di-rethrow → HTTP 5xx → Midtrans mengirim ulang; semua langkah apply idempoten sehingga retry aman |

Keputusan yang perlu diingat:

- **Periode invoice menang atas waktu webhook.** Tenant yang membayar 9 hari terlambat tetap membeli periode yang ditagih, bukan bulan baru dari saat webhook datang — ini yang mencegah invoice ganda.
- **Amount mismatch adalah keputusan, bukan error sementara.** Notifikasi bertanda tangan dengan nominal berbeda ditolak, dicatat (`Amount mismatch…`), dan dijawab 200 supaya tidak di-retry selamanya; perlu rekonsiliasi manual.
- **Signature memakai string persis.** `gross_amount` Midtrans (`"349000.00"`) di-hash apa adanya; mengubah format sebelum hashing akan menolak notifikasi yang sah.
- **Order tidak dikenal tetap dijawab 200.** Ia bukan milik aplikasi ini, dan 4xx hanya akan membuat Midtrans mengulang selamanya.
- **5xx untuk kegagalan pemrosesan, 200 untuk keputusan.** Hanya kegagalan yang layak diulang yang membuat provider mengulang.
- **Refund/chargeback belum mencabut akses otomatis.** Uang yang masuk tetap tercatat lunas; pencabutan manual dikerjakan terpisah (gelombang 2 / rekonsiliasi).

Test: `MidtransWebhookTest` (settlement melunasi + aktivasi untuk periode invoice, delivery ulang tidak mengubah `paid_at`/tidak menambah invoice, settlement kedua tidak memperpanjang periode, signature salah 403, server key kosong 503, order tak dikenal 200, nominal beda tidak melunasi, `expire`/`deny` → `void`, `pending` tidak mengubah, refund tidak mengubah status, payload tak lengkap 400).

#### B-2.6 Rekonsiliasi, kuota dasar & penegakan entitlement di backend — ✅ Selesai 2026-11-26 (tugas 25 Nov)

| Bagian | Yang dibangun |
| --- | --- |
| **Penerapan bersama** | `App\Support\Billing\PaymentApplication` — satu-satunya tempat status transaksi diterjemahkan menjadi invoice + langganan; dipakai webhook (B-2.5) **dan** rekonsiliasi |
| **Rekonsiliasi** | `InvoiceReconciler` + command `billing:reconcile` (jadwal 01:00) + `config('billing.reconciliation')`: invoice `open` yang **punya link pembayaran** dan `updated_at` masih di dalam jendela 30 hari ditanyakan statusnya ke provider; hasilnya `ReconciliationReport` (diperiksa/lunas/ditutup/menunggu/tidak berubah/gagal) |
| **Kuota seat** | `SeatQuota` (limit `users` 1/3/10) dipakai saat **mengundang** dan saat **menerima undangan**; kursi = anggota + undangan yang belum kedaluwarsa |
| **Kuota AI** | `MonthlyQuota` di atas `usage_counters` untuk metric `ai_generations` (limit `ai_generations_per_month`: 0/0/50), `limit` dibekukan saat periode pertama memakai metrik itu |
| **Gating backend** | `ProjectController` (`project_management`), `TaskController` (`task_management`), `ContentItemController` (`content_planner`), `TransactionController` (`finance`), `CompanyProfileController`/`PortfolioItemController` (`company_profile`) memeriksa entitlement seperti `LeadController`; dashboard tidak lagi mengirim data modul yang tidak dimiliki paket; menu sidebar/quick-nav menyembunyikan modul yang sama |

Keputusan yang perlu diingat:

- **Webhook dan rekonsiliasi memakai satu jalur penerapan.** Dua salinan `switch` akan menyimpang, dan menyimpangnya berarti periode yang dibayar dua kali atau tidak sama sekali.
- **Rekonsiliasi hanya bertanya, tidak menebak.** Yang ditanyakan hanya invoice ber-link (tanpa link tidak ada transaksi di provider), dan yang diterapkan tetap lewat `PaymentApplication` sehingga hasilnya identik dengan webhook. `pending` tidak mengubah apa pun.
- **`updated_at`, bukan `created_at`, sebagai jendela.** Invoice tahunan bisa terbit berbulan-bulan sebelum tenant menekan "Bayar"; yang menandai uang sedang di jalan adalah tulisan link pembayaran.
- **Kegagalan satu order tidak menghentikan pass.** Status dicatat di log, `failed` di laporan, dan pass besok mengulang. Driver `none` berhenti lebih awal dengan peringatan — tidak ada provider untuk ditanyai.
- **Kursi dihitung, bukan dilacak.** `users` = jumlah `team_members` + undangan hidup, sesuai catatan §4.5.5; `usage_counters` tetap untuk metrik yang benar-benar bertambah (AI). Undangan mengunci kursi sejak dikirim, jadi Plus tidak bisa menjanjikan sepuluh kursi lalu gagal saat diterima.
- **Undangan yang sedang diterima tidak dihitung dua kali.** Saat accept, undangan itu dikecualikan dari hitungan kursi — kalau tidak, undangan terakhir selalu ditolak oleh batasnya sendiri.
- **Basic tetap 403 di halaman tim.** Batas 1 pengguna sudah menutup halaman tim; kuota seat hanya menambah penjagaan di paket yang punya anggota.
- **Fitur tanpa kode tidak "digating".** `custom_domain`, `form_builder`, `email_automation`, `google_sheet_sync`, `payment_gateway`, `seo_advanced`, `content_ai`, `advanced_automation`, dan `role_management` belum punya pintu di aplikasi, jadi tidak ada yang bisa ditolak; begitu modulnya dibangun, controller-nya memakai `authorizeFeature()` yang sama.
- **Halaman pengaturan WhatsApp tetap terbuka.** Keputusan 2026-11-12 masih berlaku: menyimpan kredensial adalah konfigurasi, sedangkan **mengirim** yang dibatasi `whatsapp_bot`.
- **Daftar fitur di menu mengikuti paket, bukan nama modul.** Sidebar dan quick-nav memakai `feature` per item, sehingga menambah modul baru cukup satu baris di keduanya.

Test: `InvoiceReconcilerTest` (settlement webhook yang hilang, `expire` → `void` tanpa menyentuh langganan, `pending` tidak mengubah, invoice tanpa link tidak pernah ditanya, satu lookup gagal tidak menghentikan yang lain, pass kedua tidak menyentuh invoice lunas, di luar jendela dilewati), `ReconcileBillingCommandTest` (driver `none` berhenti dengan peringatan, ringkasan pass), `SeatQuotaTest` (limit 1/3/10, undangan mengunci kursi, undangan kedaluwarsa tidak, accept ditolak saat kursi habis, accept di batas tetap boleh), `MonthlyQuotaTest` (limit dari paket, pemakaian dihitung, satu baris per periode, limit dibekukan, periode baru kuota baru), `ModuleEntitlementTest` (Basic 403 untuk proyek/konten/keuangan, Plus 403 untuk modul Pro tetapi boleh profil/portofolio, Pro boleh semuanya, tulis tugas tetap jalan), `BillingConfigTest` (jendela & batch rekonsiliasi).

#### B-2.7 Add-on, UI "Paket saya" & panel platform — ✅ Selesai 2026-11-26 (tugas 26 Nov)

| Bagian | Yang dibangun |
| --- | --- |
| **`tenant_addons`** | Migrasi + model `TenantAddon` (`feature`, `starts_at`, `ends_at`, `provider_reference`) + unik `(team_id, feature)`; `App\Support\Billing\TenantAddons` (`active`, `all`, `grant`, `revoke`, `coveredByPlan`) sebagai satu-satunya penulis |
| **Entitlement** | `SubscriptionEntitlementSource::addonFeaturesFor()` membaca add-on aktif; `Entitlements::features()` tetap menggabungkan fitur paket ∪ add-on tanpa mengubah `planCode` |
| **UI tenant** | `GET {current_team}/settings/billing` (`billing.show`) → halaman `admin/settings/Billing`: paket, status langganan, periode, harga, fitur aktif + add-on, kuota pengguna & AI, daftar tagihan |
| **Pembayaran** | `POST {current_team}/settings/billing/invoices/{invoice}/pay` (`billing.pay`, owner saja) memakai `InvoicePayment::start()` lalu redirect ke halaman Snap; link disimpan sehingga klik kedua tidak membuka transaksi baru; tanpa driver (`none`) tombol disembunyikan dan aksi ditolak |
| **Panel paket** | `GET /platform/plans` + `PATCH /platform/plans/{plan}`: harga bulanan/tahunan, deskripsi, status dijual; fitur & kuota ditampilkan dari config (read-only) |
| **Panel tenant** | `GET /platform/tenants/{team}/billing`: langganan, fitur efektif (add-on ditandai), kuota paket, pemakaian, riwayat add-on, tagihan terakhir; `POST /platform/tenants/{team}/addons` + `DELETE .../addons/{feature}` untuk grant/revoke |
| **Audit** | Tiga aksi baru `PlatformAuditAction`: `plan.updated`, `tenant.addon.granted`, `tenant.addon.revoked` |
| **Tipe & navigasi** | `resources/js/types/billing.ts`; menu "Paket saya" di sidebar, quick-nav, dan kartu Pengaturan; navigasi "Paket" di panel platform |

Keputusan yang perlu diingat:

- **Add-on tidak mengubah label paket.** "Basic + add-on" tetap Basic di daftar tenant; `planCode()` tidak pernah membaca `tenant_addons` (phase-04 §4.5.6).
- **Grant mengulang baris, bukan menumpuk.** Karena `(team_id, feature)` unik, grant kedua memperpanjang baris yang sama; revoke menulis `ends_at = now` alih-alih menghapus, sehingga riwayat dan audit tetap terbaca.
- **Fitur yang sudah termasuk paket tidak dijual ulang.** `coveredByPlan()` menolak grant dan panel menjawab dengan toast error — mencegah tagihan ganda untuk hal yang sama.
- **Harga berubah, kontrak tidak.** Panel hanya menulis `plans` (komersial). Fitur/kuota tetap di `config/plans.php` (ADR-14, D-06); `PlanSeeder` masih menyalin config sehingga menjalankannya menimpa harga manual — halaman panel menyebutkan itu terang-terangan.
- **Pembayaran milik pemilik.** Halaman boleh dibaca semua anggota (tahu apa yang dibayar tenant bukan rahasia), tetapi mengeluarkan uang hanya pemilik.
- **Invoice dicari di dalam konteks tenant, bukan lewat route binding.** `invoices` dijaga team global scope dan binding berjalan sebelum `CurrentTeam::from()`, jadi lookup dilakukan di controller — pola yang sama dengan modul domain lain.
- **Tanpa upgrade/downgrade.** G-2 tetap gelombang 2, jadi halaman hanya menyatakan paket dikelola operator alih-alih menyediakan tombol yang tidak melakukan apa pun.
- **Panel tidak mengubah paket tenant.** Satu-satunya perubahan entitlement dari panel adalah add-on; paket mengikuti langganan supaya transisi status tidak bisa dilompati.

Test: `TenantAddonTest` (satu baris per fitur, revoke mengakhiri tanpa menghapus, add-on kedaluwarsa berhenti berlaku, isolasi tenant), `AddonEntitlementTest` (add-on memberi fitur tanpa mengubah plan, Basic + add-on boleh membuka modul Pro, fitur default tetap), `TenantBillingPageTest` (halaman menampilkan paket/kuota/tagihan, semua anggota boleh membaca, owner membuka link Snap, klik kedua memakai transaksi yang sama, invoice lunas ditolak, anggota tidak boleh membayar, invoice tenant lain 404, driver `none` menolak), `PlatformPlanTest` (otorisasi platform, isi komersial + kontrak, ubah harga + audit, validasi harga), `PlatformTenantBillingTest` (otorisasi, props langganan/fitur/kuota, grant + audit + efek entitlement, fitur yang sudah termasuk ditolak, revoke + audit, daftar grantable mengecualikan fitur paket).

#### B-2.9 Test end-to-end sandbox — ✅ Selesai 2026-12-12 (tugas 01 Des)

| Bagian | Yang dibangun |
| --- | --- |
| **Skenario** | `BillingSandboxEndToEndTest` menjalankan empat skenario jadwal: langganan baru, perpanjangan, gagal bayar, dan pembatalan — plus rekonsiliasi untuk webhook yang hilang |
| **Permukaan nyata** | Registrasi → halaman "Paket saya" → `billing.pay` → webhook Midtrans bertanda tangan → `subscriptions:check-period` → `billing:reconcile` → `tenants:prune-expired`, semuanya lewat route/command asli |
| **Driver asli** | `MidtransGateway` sungguhan; hanya socket yang di-fake, sehingga host sandbox, Basic auth, payload Snap, dan lookup status tetap dieksekusi seperti di produksi |
| **Celah yang ditutup** | Invoice pertama kini diterbitkan saat registrasi (periode setelah trial), sehingga tenant trial punya tagihan yang bisa dibayar dan alur "langganan baru" bisa diuji ujung ke ujung |

Urutan yang diuji:

1. **Langganan baru** — registrasi membuat trial Basic 30 hari + invoice periode berikutnya; owner membayar lewat tombol, webhook settlement melunasi invoice, langganan aktif tepat pada periode yang ditagih.
2. **Perpanjangan** — periode berbayar berakhir → job harian menandai `past_due` dan menerbitkan invoice berikutnya → pembayaran memperpanjang periode tanpa menumpuk invoice.
3. **Gagal bayar** — webhook `deny` meng-`void` invoice, akses bertahan selama grace 7 hari, lalu langganan `expired` + tenant disuspend; setelah retensi 30 hari tenant dihapus permanen.
4. **Pembatalan** — pembatalan tidak menghentikan periode berjalan; saat periode tutup langganan `canceled`, tenant disuspend, dan tidak ada invoice perpanjangan.
5. **Rekonsiliasi** — webhook yang tidak pernah datang diselesaikan dengan menarik status transaksi dari host API sandbox.

#### B-2.10 Hardening billing — ✅ Selesai 2026-12-12 (tugas 02 Des)

| Bagian | Yang diperkuat |
| --- | --- |
| **Isolasi kegagalan** | `subscriptions:check-period` memproses tiap tenant dalam `try/catch`: satu tenant rusak tidak menghentikan tenant lain, kegagalan dicatat, dan command keluar dengan kode 1 agar penjadwal melihatnya |
| **Provider belum siap** | `billing:reconcile` berhenti lebih awal dengan pesan jelas bila `MIDTRANS_SERVER_KEY` kosong, alih-alih melaporkan puluhan kegagalan yang sama |
| **Tenant sudah dihapus** | Notifikasi untuk invoice milik tenant yang dihapus tidak lagi menyebabkan 5xx berulang; kejadian dicatat dan event ditandai selesai untuk tindak lanjut manual |
| **Log keputusan** | Pelunasan + aktivasi mencatat invoice, tenant, periode, transaksi, dan sumber; pembayaran yang tidak mengaktifkan apa pun naik dari `info` ke `warning` |
| **Runbook** | [docs/operations/billing-runbook.md](../../operations/billing-runbook.md): jadwal, arti kode keluar, log yang dipantau, pemulihan lima skenario, dan checklist sandbox → produksi |

### Item B-3 — WhatsApp Integration ✅ **GELOMBANG 1**

| Aspek                   | Keterangan                                                                                                          |
| ----------------------- | ------------------------------------------------------------------------------------------------------------------- |
| **Status**              | ✅ **Disetujui 2026-09-30** — gelombang 1 sebagai **bot dua arah** (pengiriman + webhook masuk + balasan otomatis). |
| **Fondasi siap**        | ✅ Pengiriman dasar (05 Nov) + entitlement `whatsapp_bot` + pola job konteks tenant                                        |
| **Sisa pekerjaan**      | — ditutup oleh **B-3.5** (test end-to-end + hardening, tugas 12 Nov)                                                |
| **Risiko utama**        | Biaya per pesan, aturan kebijakan penyedia, penyalahgunaan (spam) oleh tenant                                       |
| **Prasyarat keputusan** | ✅ Dijawab 2026-11-10 — **Meta WhatsApp Cloud API langsung**, kredensial **per tenant**                             |
| **Estimasi besar**      | Sedang–Tinggi                                                                                                       |

#### B-3.1 Pengiriman dasar — ✅ Selesai 2026-11-10 (tugas 05 Nov)

Keputusan pemilik produk 2026-11-10, menggantikan "BSP vs Meta" yang masih terbuka:

- **Driver default = Meta WhatsApp Cloud API langsung**, bukan BSP perantara. Satu vendor lebih sedikit, tetapi verifikasi bisnis tetap wajib.
- **Kredensial per tenant**, bukan satu nomor milik Alfatech: setiap tenant menghubungkan nomor WhatsApp Business-nya sendiri.

Yang dibangun:

| Berkas                                          | Isi                                                                                                                                  |
| ----------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------ |
| `config/whatsapp.php` + `.env.example`          | `driver` (`log` default, `meta` untuk produksi), `graph.base_url`, `graph.version` (dipin, tidak mengambang), `timeout`, `queue`      |
| Migrasi `add_whatsapp_credentials_to_teams`     | `whatsapp_phone_number_id`, `whatsapp_business_account_id`, `whatsapp_access_token`, `whatsapp_connected_at`                          |
| `App\Models\Team`                               | `connectWhatsApp()`, `disconnectWhatsApp()`, `isWhatsAppConnected()`, `whatsappCredentials()`; token di-cast `encrypted`             |
| `App\Contracts\WhatsAppDriver`                  | Antarmuka `send(WhatsAppCredentials, WhatsAppMessage): ?string`                                                                       |
| `App\Support\WhatsApp\MetaCloudDriver`          | `POST {graph}/{version}/{phone_number_id}/messages`, Bearer token tenant, `type=text`                                                 |
| `App\Support\WhatsApp\LogDriver`                | Tidak mengirim apa pun; default agar clone baru/CI tak pernah membangunkan orang sungguhan                                            |
| `App\Support\WhatsApp\WhatsAppSender`           | Gerbang tunggal: cek entitlement `whatsapp_bot` → kredensial terhubung → kirim. Menolak tanpa melempar (job basi bukan bug)           |
| `App\Jobs\SendWhatsAppMessageJob`               | Turunan `TenantJob` (konteks tenant dari payload), `tries = 3`, backoff 10/60/300 detik, antrian dari config                          |
| `App\Exceptions\WhatsAppDeliveryFailed`         | `retryable`: 429/5xx/timeout boleh diulang; 400/401/403 langsung gagal permanen                                                       |

Kenapa token tidak di `teams.settings`: kolom itu ditulis lewat `setSetting()` dan dibaca sebagai preferensi biasa, jadi satu `dd()` cukup untuk membocorkan token. Kolom sendiri + cast `encrypted` membuat nilai di database tidak terbaca tanpa `APP_KEY`, dan `disconnectWhatsApp()` menghapusnya, bukan hanya menandainya.

Test: `tests/Feature/WhatsAppDeliveryTest.php` (12 kasus, semua HTTP di-fake) — bentuk request & normalisasi nomor (`08…` → `628…`), konteks tenant aktif saat mengirim, 401 gagal permanen, 503 boleh diulang, tenant tanpa fitur/kredensial tidak mengirim, token terenkripsi di database, driver `log` tidak menyentuh jaringan.

**Pekerjaan platform (pemilik produk, paralel — bukan kode):**

1. Buat akun **Meta Business** → verifikasi bisnis (KYC, 1–7 hari kerja).
2. Tambahkan **nomor WhatsApp Business** dan ambil `phone_number_id` + **permanent token** (System User, bukan token sementara 24 jam).
3. Ajukan **template pesan** yang akan dipakai untuk pesan keluar di luar jendela 24 jam (dibutuhkan 11 Nov).
4. Simpan kredensial per tenant lewat `Team::connectWhatsApp()` (UI pengaturan tenant belum ada; sementara via Tinker/seeder).
5. Setelah token ada: set `WHATSAPP_DRIVER=meta`, lalu kirim satu pesan nyata ke nomor sendiri sebagai uji akhir.

#### B-3.2 Webhook masuk — ✅ Selesai 2026-11-10 (tugas 09 Nov)

Keputusan 2026-11-10: **satu Meta App milik Alfatech**, semua tenant menghubungkan nomornya ke app itu (Embedded Signup). Konsekuensinya `app secret` dan `verify token` bersifat **deployment-level**, bukan per tenant — berbeda dari kredensial nomor yang tetap per tenant.

| Berkas                                            | Isi                                                                                                                                                            |
| ------------------------------------------------- | -------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `routes/webhooks.php`                             | `GET /webhooks/whatsapp` (handshake) dan `POST /webhooks/whatsapp` (notifikasi), terdaftar **di luar grup `web`** — tanpa session, CSRF, atau prop Inertia        |
| `bootstrap/app.php`                               | Grup `webhooks` didaftarkan lewat `withRouting(then:)`; komentar menjelaskan kenapa tidak boleh ada `auth` di sana                                                |
| `App\Http\Middleware\VerifyWhatsAppSignature`     | HMAC-SHA256 atas **raw body** dibandingkan dengan `hash_equals`; header `X-Hub-Signature-256`                                                                   |
| `App\Http\Controllers\Webhooks\WhatsAppWebhookController` | `verify()` mengembalikan `hub.challenge` apa adanya (plain text); `receive()` menjawab 200 untuk payload valid, 400 hanya bila body bukan JSON                 |
| `App\Support\WhatsApp\WhatsAppWebhookProcessor`   | Routing ke tenant lewat `metadata.phone_number_id`; verifikasi WABA id bila tenant menyimpannya; dedupe `wamid`; penulisan di dalam `TenantContext::runFor()`     |
| Migrasi `create_whatsapp_messages`                | `whatsapp_messages`: `team_id`, `direction`, `wamid` (unique), `from_number`, `to_number`, `type`, `body`, `status`, `provider_payload`, `received_at`            |
| `App\Models\WhatsAppMessage`                      | Model tenant-scoped (`BelongsToTeam`); tabel ditulis eksplisit karena Eloquent akan menghasilkan `whats_app_messages`                                            |
| `App\Enums\WhatsAppMessageDirection`              | `inbound`/`outbound`                                                                                                                                            |
| `App\Enums\TenantContextOrigin`                   | Kasus baru `Webhook` — jejak konteks menjelaskan tenant diresolusi dari metadata provider, bukan dari request pengguna                                           |

Keputusan desain yang perlu diingat:

- **Signature dihitung atas byte mentah.** Menandatangani ulang `$request->all()` setelah decode JSON akan selalu gagal, karena urutan/normalisasi byte tidak sama.
- **Tanpa `app secret` = tolak semua** (403), bukan "lewati verifikasi". Salah konfigurasi tidak boleh berubah menjadi pintu terbuka.
- **Nomor tak dikenal → 200 tanpa simpan.** Membalas selain 200 membuat Meta mengulang selamanya, padahal payload itu tidak akan pernah bisa disimpan.
- **Retry Meta tidak menggandakan pesan**: `wamid` dicek sebelum insert dan unik di database.
- **Callback status (`delivered`/`read`) dicatat di log, belum disimpan** — log pengiriman adalah tugas 11 Nov.
- **Suspensi tenant tidak memblokir penyimpanan pesan masuk** (data tetap utuh); balasan otomatis yang nanti harus memeriksa `isSuspended()` (tugas 10 Nov).

Test: `tests/Feature/WhatsAppWebhookTest.php` (15 kasus) — handshake benar/salah/tanpa token, pesan tersimpan ke tenant yang benar, isolasi antar-tenant, tanpa signature/ signature palsu/ secret salah/ tanpa `app secret` ditolak tanpa menyimpan, retry disimpan sekali, batch 2 pesan, nomor tak dikenal, WABA tidak cocok, callback status, body bukan JSON.

**Kunci `.env` yang dibutuhkan (deployment, bukan rahasia per tenant):**

```env
WHATSAPP_APP_SECRET=        # App Secret dari Meta App → Settings → Basic
WHATSAPP_VERIFY_TOKEN=      # bebas, harus sama dengan yang diisi di dashboard Meta
```

**Langkah platform (pemilik produk):**

1. Di Meta App → **WhatsApp → Configuration**, isi Callback URL `https://<domain>/webhooks/whatsapp` dan Verify Token yang sama dengan `WHATSAPP_VERIFY_TOKEN`.
2. **Subscribe ke field `messages`** (tanpa ini, Meta tidak mengirim apa pun).
3. Salin **App Secret** ke `WHATSAPP_APP_SECRET`, lalu `php artisan config:clear`.
4. Uji: kirim pesan WhatsApp ke nomor tenant → baris baru di `whatsapp_messages`.

#### B-3.3 Bot dua arah — ✅ Selesai 2026-11-10 (tugas 10 Nov)

Bot deterministik (tanpa AI): sapa → nama → perusahaan → kebutuhan → lead. Setiap langkah ada karena langkah berikutnya butuh data yang hanya bisa diberikan pelanggan.

| State                       | Yang dilakukan                                                                                     |
| --------------------------- | -------------------------------------------------------------------------------------------------- |
| `new`                       | Balas sapaan + tanya nama → `awaiting_name`                                                        |
| `awaiting_name`             | Simpan `contact_name`, tanya perusahaan → `awaiting_company`                                        |
| `awaiting_company`          | Simpan `company_name`, tanya kebutuhan → `awaiting_message`                                         |
| `awaiting_message`          | Simpan kebutuhan, buat lead (bila berhak), → `completed`                                             |
| `completed` / `handed_over` | **Diam.** Lead sudah ada, atau manusia sudah mengambil alih                                          |

| Berkas                                         | Isi                                                                                                                       |
| ---------------------------------------------- | --------------------------------------------------------------------------------------------------------------------------- |
| Migrasi `create_whatsapp_conversations`        | `whatsapp_conversations`: `team_id`+`contact_number` unik, `state`, `contact_name`, `company_name`, `lead_id`, dua timestamp aktivitas |
| Migrasi `add_processed_at_to_whatsapp_messages`| `processed_at` — penanda pesan sudah dijawab bot, membuat retry job aman                                                     |
| `App\Enums\WhatsAppConversationState`          | Enam state + `answersAutomatically()` (satu-satunya penentu "bot boleh jawab?")                                              |
| `App\Support\WhatsApp\WhatsAppBot`             | Alur percakapan, pembuatan lead, pencatatan balasan keluar                                                                   |
| `App\Jobs\ReplyToWhatsAppMessageJob`           | Turunan `TenantJob`; dijalankan dari antrian, bukan di dalam webhook                                                          |
| `App\Support\WhatsApp\WhatsAppWebhookProcessor`| Menjadwalkan job balasan setiap pesan masuk baru                                                                             |

Keputusan yang perlu diingat:

- **Balasan dikirim dulu, state disimpan kemudian.** Kalau pengiriman gagal, percakapan tidak maju — retry menanyakan hal yang sama, bukan melewati pertanyaan yang tak pernah dibaca pelanggan.
- **`processed_at` mencegah balasan ganda** saat job di-retry; ditandai setelah bot selesai, bukan sebelum.
- **Webhook tetap cepat**: Meta menuntut respons dalam hitungan detik, sedangkan balasan adalah panggilan keluar yang bisa lambat — karena itu pekerjaan balasan ada di antrian (`WHATSAPP_QUEUE`).
- **Lead hanya dibuat bila plan punya `lead_management`.** Tenant yang membeli `whatsapp_bot` sebagai add-on tanpa CRM tetap dapat percakapan, tanpa layar lead yang tidak bisa dibuka.
- **Lead dari WhatsApp** memakai `source = 'whatsapp'`, `phone` = nomor pengirim, `status = new`, dan `next_follow_up = 'Besok'` (nilai yang sama dengan saran form lead).
- **Pesan non-teks** (gambar/audio/dokumen) dijawab "hanya bisa membaca pesan teks" dan **tidak** memajukan state.
- **Tenant disuspend** → tidak ada balasan otomatis sama sekali.
- Pesan keluar ikut disimpan (`direction = outbound`) sehingga percakapan terbaca utuh; status `sent` bila provider memberi id, `logged` bila memakai driver `log`.

Test: `tests/Feature/WhatsAppBotTest.php` (9 kasus) — sapaan pertama, alur penuh sampai lead (nama, perusahaan, kebutuhan, `next_follow_up`), percakapan `completed` tidak dibalas lagi, `handed_over` diam, tenant disuspend diam, pesan non-teks tidak memajukan state, plan tanpa `lead_management` tidak membuat lead, retry tidak membalas dua kali, dan webhook nyata memulai percakapan.

#### B-3.4 Template, log pengiriman, kuota, rate limit & opt-out — ✅ Selesai 2026-11-11 (tugas 11 Nov)

| Bagian | Yang dibangun |
| --- | --- |
| **Template pesan** | `OutgoingWhatsAppMessage::template($to, $name, $parameters, $language)`; `MetaCloudDriver` mengirim `type=template` + `components[0].parameters`; bahasa default `whatsapp.template.language` (`id`) |
| **Jendela 24 jam** | `WhatsAppSender` menolak teks bebas bila `last_inbound_at` lebih tua dari `whatsapp.service_window.hours` (24) → `TemplateRequired` (gagal permanen, bukan retry) |
| **Log pengiriman** | `WhatsAppDeliveryLog` menerapkan callback `sent`/`delivered`/`read`/`failed` ke baris pesan keluar: `status`, `delivered_at`, `read_at`, `failed_at`, `failure_reason` |
| **Kuota per tenant** | `whatsapp_messages_per_month` di `config/plans.php` (Basic 0, Plus 1.000, Pro 5.000) + tabel `usage_counters` (`team_id`, `metric`, `period`, `used`, `limit`) + `WhatsAppQuota` |
| **Rate limit** | `whatsapp.rate_limit.per_minute` (30) per tenant lewat `RateLimiter`; pelanggaran → `WhatsAppRateLimited` + job `release()` sesuai `retryAfter` |
| **Opt-out** | `WhatsAppOptOut` (STOP, BERHENTI, UNSUBSCRIBE, STOP PROMO, BATAL) → `whatsapp_conversations.opted_out_at` + state `handed_over`; `WhatsAppSender` menolak semua kiriman ke kontak itu |

Keputusan yang perlu diingat:

- **Opt-out dicocokkan sebagai pesan utuh, bukan `str_contains`.** "tolong jangan stop layanan saya" mengandung `stop` tetapi artinya kebalikan; berhenti mengirim karena kalimat itu akan kehilangan pelanggan.
- **Opt-out tidak dibalas konfirmasi.** Pelanggan minta berhenti; pesan "Anda berhenti berlangganan" tetap pesan yang tidak diminta.
- **Kuota dihitung dari pesan keluar saja**, dan **hanya setelah provider menerima** — pesan gagal tidak memakan jatah. Pesan masuk adalah pelanggan yang bicara, bukan pemakaian tenant.
- **Tenant add-on dapat jatah sendiri.** Plan yang tidak memuat `whatsapp_bot` melaporkan kuota 0, padahal §B.4.2 mengizinkan add-on di paket mana pun; tenant seperti itu memakai `whatsapp.quota.addon_allowance` (500) supaya fitur berbayar tidak mustahil dipakai.
- **Rate limit dicek sebelum kuota**: yang terlalu cepat cukup menunggu, bukan diberi tahu paketnya habis.
- **Status tidak pernah mundur.** `delivered` yang datang terlambat tidak menimpa `read`, dan `sent` yang di-retry tidak menghapus `failure_reason`.
- **Status untuk pesan tak dikenal diabaikan**, termasuk pesan milik tenant lain — wamid unik global, tetapi pencarian tetap dibatasi tenant aktif.
- **Bot tetap jalan di dalam jendela**: percakapan disimpan sebelum membalas, karena `last_inbound_at` itulah yang membuka jendela 24 jam.

Test baru: `tests/Feature/WhatsAppGuardsTest.php` (13 kasus — kuota dari plan, konsumsi per pesan, kuota habis, pengiriman gagal tidak memakan kuota, jatah add-on, rate limit per tenant, jendela 24 jam buka/tutup, template di luar jendela) dan `tests/Feature/WhatsAppOptOutAndStatusTest.php` (11 kasus — kata kunci utuh vs kalimat, opt-out menghentikan bot, kontak opt-out tidak pernah dikirimi, callback delivered/read/failed, status tidak mundur, status lintas tenant).

#### B-3.5 Test end-to-end & hardening — ✅ Selesai 2026-11-21 (tugas 12 Nov, CHECKPOINT-1)

Bukti bahwa rantainya utuh, bukan hanya tiap bagian: satu file test membangun percakapan dari webhook bertanda tangan sampai callback `delivered`/`read`, dengan hanya endpoint provider yang di-fake.

| Berkas | Isi |
| --- | --- |
| `tests/Feature/WhatsAppEndToEndTest.php` | 5 kasus: pesan masuk → balasan lewat nomor + token tenant → `delivered` → `read`; alur penuh 4 pesan → lead + 4 balasan berstatus `delivered`; dua tenant dengan nomor kontak sama tidak saling melihat/menjawab, termasuk callback status; webhook yang di-replay tidak menjawab dua kali; kuota habis tidak meninggalkan percakapan setengah maju |
| `app/Data/WhatsAppSendResult.php` | Hasil kirim eksplisit: `skipped()` vs `sent(?string $messageId)` |

Hardening yang ikut diperbaiki (ditemukan saat menulis test di atas):

- **`null` ganda dihapus.** Dulu `WhatsAppSender::sendFor()` mengembalikan `?string`, dan `null` berarti dua hal berlawanan: "sengaja tidak dikirim" dan "dikirim oleh driver `log` tanpa provider id". Bot memperlakukan keduanya sebagai sukses, sehingga saat kuota habis ia mencatat pesan keluar palsu dan memajukan state — pelanggan tidak pernah menerima pertanyaan yang dilewati. Sekarang `WhatsAppSendResult` membedakannya, dan bot berhenti tanpa menyimpan state atau baris pesan.
- **Rate limit hanya dihitung saat benar-benar mencoba kirim.** Sebelumnya jatah per menit terpakai bahkan ketika `TemplateRequired` menolak teks bebas di luar jendela; percobaan yang tidak pernah sampai ke provider tidak boleh memakai kuota kecepatan.
- **Kenaikan kuota atomik** (`increment('used')`), supaya dua worker yang mengirim untuk tenant yang sama tidak saling menimpa hitungan.
- **Komentar usang dibersihkan** di `WhatsAppWebhookProcessor` dan `MetaCloudDriver` yang masih menyebut status/template sebagai pekerjaan 11 Nov, dan nama test webhook yang masih mengatakan status "tidak disimpan".

Test: seluruh suite **473 kasus hijau** (`php artisan test`), `phpstan` 0 error, `pint` bersih, `npm run types:check` bersih.

#### B-3.6 UI koneksi nomor tenant — ✅ Selesai 2026-11-21 (follow-up)

Gelombang 1 berhenti di backend; menghubungkan nomor masih lewat Tinker. Bagian ini menutup celah itu agar tenant bisa mengatur nomornya sendiri.

| Bagian | Isi |
| --- | --- |
| **Halaman** | `GET/PUT/DELETE {current_team}/settings/whatsapp` → `admin/settings/WhatsApp.vue`; tautan dari halaman Settings dan quick-nav |
| **Controller** | `WhatsAppSettingsController` — status koneksi, simpan kredensial, putuskan |
| **Form request** | `SaveWhatsAppSettingsRequest` — `phone_number_id` & WABA id harus digit; token wajib saat pertama menghubungkan, dan **kosong = pertahankan token lama** |
| **Otorisasi** | `TeamPermission::UpdateTeam` (owner/admin); member biasa 403 |
| **Entitlement** | Halaman tetap bisa dibuka saat paket belum mencakup `whatsapp_bot` — menyimpan kredensial adalah konfigurasi, pengiriman tetap diblokir `WhatsAppSender`. Halaman menampilkan peringatan paket |
| **Keamanan** | Token tidak pernah dikirim balik ke browser; UI hanya menerima `has_token` |

**Temuan keamanan yang ikut diperbaiki:** `auth.user.current_team` adalah shared Inertia prop di **semua** halaman, dan model `Team` diserialkan utuh — termasuk `whatsapp_access_token` yang sudah didekripsi. Artinya setiap halaman membocorkan token tenant ke browser. `Team` kini memakai `#[Hidden(['whatsapp_access_token'])]`, dengan regression test `test_the_shared_page_props_never_expose_the_token`.

Test: `tests/Feature/WhatsAppSettingsTest.php` (13 kasus) — guest dialihkan ke login, status tanpa token, simpan & enkripsi token, token tidak bocor ke HTML, token lama dipertahankan saat field kosong, token wajib saat koneksi pertama, validasi angka, putuskan menghapus token, kredensial bisa disiapkan sebelum paket mencakup bot, member/non-member/tenant lain ditolak.

Test suite setelah UI: **486 kasus hijau**, `phpstan` 0 error, `pint` bersih, `vue-tsc` bersih, `npm run build` + `build:ssr` sukses.

### Item B-4 — Katalog / Pesanan / Keranjang

| Aspek                   | Keterangan                                                                                            |
| ----------------------- | ----------------------------------------------------------------------------------------------------- |
| **Status**              | ⏸️ **GELOMBANG 2 (2026-09-30)** — keputusan pemilik produk: _"Lite dulu"_. E-commerce penuh menyusul. |
| **Fondasi siap**        | ✅ Isolasi tenant & storage seam                                                                      |
| **Sisa pekerjaan**      | Produk, varian, stok, pesanan, keranjang, ongkir, status pesanan, UI toko publik                      |
| **Risiko utama**        | Ini **produk baru** (e-commerce), bukan sekadar penambahan modul; beban dukungan tinggi               |
| **Prasyarat keputusan** | Persetujuan produk yang jelas                                                                         |
| **Estimasi besar**      | Sangat tinggi — pertimbangkan apakah ini benar-benar arah perusahaan                                  |

### Item B-5 — Payment Gateway (untuk pelanggan tenant) — ⚠️ **GELOMBANG 1 versi LITE**

| Aspek                        | Keterangan                                                                                                                                                            |
| ---------------------------- | --------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| **Status**                   | ✅ **Disetujui 2026-09-30** — versi Lite **selesai seluruhnya** 2026-12-17: invoice tenant (07 Des), payment link (08 Des), webhook (09 Des), halaman publik (10 Des), reminder/refund (14 Des), test sandbox (15 Des), hardening (16 Des). Versi penuh (untuk pesanan) tetap menunggu B-4. |
| **Versi gelombang 1 (Lite)** | Tenant membuat tagihan → pelanggan membayar via link (Midtrans Snap / Xendit Invoice) → webhook + tanda terima + reminder. **Tanpa** katalog, keranjang, atau ongkir. |
| **Ketergantungan**           | Versi **Lite**: tidak bergantung B-4. Versi **penuh**: B-4 (katalog/pesanan)                                                                                          |
| **Sisa pekerjaan**           | — (versi Lite selesai; versi penuh/keranjang/pesanan menunggu B-4)                                                                                                     |
| **Risiko utama**             | Sangat tinggi (transaksi finansial pelanggan tenant)                                                                                                                  |
| **Prasyarat keputusan**      | ✅ D-05 (Midtrans); B-4 hanya untuk versi penuh                                                                                                                       |
| **Estimasi besar**           | Tinggi                                                                                                                                                                |

#### B-5 Lite (1) Invoice tenant — ✅ Selesai 2026-12-17 (tugas 07 Des)

| Bagian | Yang dibangun |
| --- | --- |
| **`customer_invoices`** | Migrasi + model `CustomerInvoice` + factory: terpisah dari `invoices` (SaaS billing), kolom `number`, `status`, pelanggan (`customer_name`/`email`/`phone`), `description`, `amount` (rupiah utuh), `currency`, `issued_at`, `due_at`, `paid_at`, `notes`; unik `(team_id, number)` |
| **Penomoran** | `CustomerInvoiceService::create()` menerbitkan nomor `INV-YYYYMM-NNNN` berurutan per tenant per bulan di dalam transaksi + lock baris tim; nomor tidak berubah saat draft diterbitkan |
| **Status** | `CustomerInvoiceStatus` (`draft` → `open` → `paid`, dengan `void` sebelum lunas) + `InvalidCustomerInvoiceTransition`; `issue`, `markPaid`, `void` idempoten lewat `CustomerInvoiceService` |
| **CRUD** | `GET/POST/PUT/DELETE {current_team}/customer-invoices` (`customer-invoices.*`) lewat `CustomerInvoiceController` + `SaveCustomerInvoiceRequest`; draft boleh diubah/dihapus, invoice terbit hanya boleh berpindah lewat aksi status |
| **Aksi status** | `POST .../issue`, `POST .../mark-paid`, `POST .../cancel`; status terlarang dijawab toast error dan data tidak berubah |
| **Otorisasi** | Permission baru `invoice:manage` (Owner + Admin) dan entitlement `payment_gateway` (Plus/Pro); Basic ditolak di backend |
| **UI & navigasi** | Halaman `admin/customer-invoices/Index` (ringkasan belum dibayar/lunas, filter status, cari, modal buat/ubah, tombol aksi), menu "Invoice" di sidebar & quick-nav; tipe `CustomerInvoice` di frontend |
| **Audit** | `ActivityEntityType::CustomerInvoice` + observer; invoice ikut di data kembar suite isolasi tenant |

Keputusan yang perlu diingat:

- **Tabel sendiri, bukan `invoices`.** `invoices` milik B-2 terikat `subscription_id` dan dipakai dunning, webhook, serta rekonsiliasi langganan; mencampur tagihan pelanggan tenant ke sana akan membuat job billing ikut memprosesnya. Tabel terpisah menjaga alur B-2 tidak tersentuh.
- **Nomor unik per tenant, bukan global.** Format human-readable `INV-202612-0001`; saat payment link dibuat (08 Des) order id provider akan diberi prefiks `team_id` agar unik di akun Midtrans bersama. Unik `(team_id, number)` mencegah nomor ganda bila dua request membuat bersamaan.
- **Draft adalah satu-satunya status yang bisa diubah/dihapus.** Invoice yang sudah terbit adalah dokumen yang mungkin sudah dibuka pelanggan; koreksi dilakukan dengan membatalkan (void), bukan menimpa.
- **Overdue turunan dari tanggal, bukan status.** `isOverdue` dihitung dari `due_at` + status `open`, sehingga tidak perlu job untuk memindahkan status.

Test: `CustomerInvoiceTest` (buat draft + nomor, urutan nomor per tenant/bulan, validasi, ubah/hapus draft, invoice terbit tidak bisa diubah/dihapus, transisi issue/markPaid/void + idempotensi, overdue, Owner/Admin vs Member, entitlement Basic vs Plus, isolasi tenant), `TenantIsolationTest` (index + update + delete lintas tenant), `IndexPayloadShapeTest` (props datar), `AuthorizationTest` (permission modul).

#### B-5 Lite (2) Payment link — ✅ Selesai 2026-12-17 (tugas 08 Des)

| Bagian | Yang dibangun |
| --- | --- |
| **Kolom pembayaran** | Migrasi `add_payment_fields_to_customer_invoices_table`: `provider`, `provider_reference`, `payment_token`, `payment_url` (nullable) |
| **Kontrak gateway** | `App\Contracts\CustomerInvoicePaymentGateway` (terpisah dari `PaymentGateway` langganan) dengan `createTransaction(CustomerInvoice)` + `fetchStatus(orderId)`; `MidtransGateway` dan `UnconfiguredPaymentGateway` mengimplementasikan keduanya, diresolusi dari `BILLING_DRIVER` + kredensial Midtrans yang sama |
| **Order id provider** | `CustomerInvoice::providerOrderId()` = `CI-{team_id}-{number}`: unik di akun merchant bersama dan bisa dibedakan dari invoice langganan (`INV-...`) oleh webhook nanti |
| **Snap payload** | `transaction_details` (order id + nominal), `item_details` (nama = potongan deskripsi ≤50 karakter), `expiry` = sisa hari sampai `due_at` (minimal 1 hari), `callbacks` finish/unfinish/error kembali ke halaman invoice atau halaman billing langganan (tanpa ini Midtrans mengarahkan ke `example.com`) |
| **Layanan pembayaran** | `App\Support\Payment\CustomerInvoicePayment::start()`: hanya invoice `open`, mengembalikan link yang sama bila sudah ada (idempoten), menyimpan `provider` + `payment_token` + `payment_url`; `refresh()` membaca status lewat order id berprefiks |
| **Aksi & UI** | `POST {current_team}/customer-invoices/{customerInvoice}/pay` (`customer-invoices.pay`) redirect ke halaman Snap; tombol "Link Pembayaran" / "Buka Link" pada invoice `open`, badge "Pembayaran online belum aktif" saat driver `none`; prop `paymentEnabled` + `hasPaymentLink`/`paymentUrl` di Resource |
| **Error** | `CustomerInvoiceNotPayable` untuk status selain `open`; `PaymentGatewayError` (kunci kosong, penolakan provider, respons tak terduga) dijawab toast error tanpa menyimpan link |

Keputusan yang perlu diingat:

- **Driver Midtrans sama, kontrak berbeda.** Satu konfigurasi `BILLING_DRIVER`/`MIDTRANS_*` melayani langganan SaaS dan payment link tenant, tetapi tipe `CustomerInvoice` tidak pernah masuk ke `InvoicePayment`/rekonsiliasi langganan.
- **Order id memakai prefiks tenant.** Nomor invoice hanya unik per tenant; akun Midtrans dipakai bersama semua tenant, sehingga `CI-{team_id}-{number}` mencegah transaksi bertabrakan. Awalan `CI-` juga menjadi penanda routing webhook (09 Des).
- **Link kedaluwarsa mengikuti jatuh tempo.** Snap menutup transaksi saat `due_at` lewat (minimum 1 hari), bukan memakai grace period langganan 7 hari.
- **Klik ganda tidak membuat transaksi baru.** `payment_url` yang tersimpan dipakai ulang sebelum provider dipanggil; `payment_token` disimpan untuk kebutuhan Snap.js halaman publik (10 Des).
- **Tanpa driver, tombol disembunyikan dan aksi ditolak.** Driver `none` tetap default; produksi harus menyalakan `BILLING_DRIVER=midtrans` secara sadar.

Test: `CustomerInvoicePaymentTest` (owner membuat link + payload Snap/auth/order id/expiry, dua tenant dengan nomor sama berbeda order id, klik dua kali satu transaksi, draft/paid/void ditolak, Member 403 vs Admin boleh, entitlement Basic 403, invoice tenant lain 404, driver `none`/server key kosong/penolakan provider tidak menyimpan link, host produksi, refresh status via order id berprefiks, props index `paymentEnabled`/`hasPaymentLink`), plus regresi `MidtransGatewayTest` (jalur invoice langganan tetap sama).

#### B-5 Lite (3) Webhook pembayaran idempoten + terverifikasi — ✅ Selesai 2026-12-17 (tugas 09 Des)

| Bagian | Yang dibangun |
| --- | --- |
| **Routing order id** | `POST /webhooks/midtrans` tetap satu pintu; `MidtransWebhookController` memisahkan order id berprefiks `CI-` ke `CustomerInvoiceWebhookProcessor`, sisanya ke prosesor billing langganan |
| **Parser order id** | `CustomerInvoice::parseProviderOrderId()` memecah `CI-{team_id}-{number}` menjadi `[team_id, number]`; lookup lintas tenant dilakukan eksplisit dari order id yang sudah terverifikasi signature |
| **Verifikasi & idempotensi** | Middleware `VerifyMidtransSignature` tetap satu-satunya pemeriksa signature (SHA-512 `order_id + status_code + gross_amount + server_key`); `payment_events` dengan kunci unik `(provider, order_id, transaction_id, transaction_status)` menahan delivery ulang |
| **Sinkronisasi status** | `CustomerInvoiceWebhookProcessor` + `CustomerInvoicePaymentApplication`: `settlement`/`capture`+accept → invoice `paid` (`paid_at`, `provider_reference` = transaction id); `pending` tidak mengubah; `expire`/`deny`/`cancel`/`failure` → invoice `void`; refund/chargeback hanya dicatat untuk tindak lanjut manual |
| **Penanganan kedaluwarsa** | Transaksi `expire` membatalkan invoice `open` sehingga link mati tidak ditagih lagi; invoice yang sudah `paid` tidak pernah di-void oleh notifikasi gagal/kedaluwarsa berikutnya |
| **Penjagaan nominal & status** | Nominal notifikasi ≠ nominal invoice → event dicatat selesai dengan error `Amount mismatch`, invoice tidak berubah; pembayaran untuk invoice draft/void dicatat untuk tinjauan manual tanpa 5xx berulang; tenant terhapus (soft delete) dijawab 200 dan event selesai |
| **Service** | `CustomerInvoiceService::markPaid()` menerima `paid_at` + `provider_reference` agar webhook tetap satu-satunya jalur penulisan status lewat service |

Keputusan yang perlu diingat:

- **Satu endpoint, dua pemroses.** Signature dan pencatatan `payment_events` tidak diduplikasi; pemisahan hanya berdasarkan bentuk order id yang deterministik (`CI-` vs `INV-`).
- **Nominal dicek sebelum status disentuh.** Payload bertanda tangan dengan nominal berbeda dianggap drift konfigurasi; dicatat sebagai error event, bukan pelunasan.
- **Status tidak cocok tidak melempar 5xx.** Pelunasan untuk draft/void atau invoice tenant terhapus dicatat untuk tindak lanjut manual; melempar error akan membuat Midtrans mengirim ulang tanpa akhir.
- **Refund tetap manual.** Sama seperti billing langganan, uang yang kembali tidak mengubah status invoice sendiri; kebijakan refund ada di tugas 14 Des.

Test: `CustomerInvoiceWebhookTest` (settlement melunasi + `provider_reference`, delivery ulang tidak mengubah `paid_at`/tidak menambah event, settlement kedua dengan transaksi lain mempertahankan pembayaran pertama, `expire`/`deny` → `void`, `pending` tidak mengubah, refund/expire setelah lunas tetap `paid`, signature salah 403, server key kosong 503, order tidak dikenal 200 tanpa event, nominal beda tidak melunasi, settlement draft dicatat tanpa mengubah, tenant terhapus 200, payload tak lengkap 400), plus regresi `MidtransWebhookTest` (jalur billing langganan tetap hijau).

#### B-5 Lite (4) Halaman publik — ✅ Selesai 2026-12-17 (tugas 10 Des, CHECKPOINT-3)

| Bagian | Yang dibangun |
| --- | --- |
| **Token publik** | Migrasi `add_public_token_to_customer_invoices_table`: kolom `public_token` (48 karakter acak, unik, nullable di DB, di-backfill untuk baris lama) diisi otomatis lewat hook `creating`; tidak fillable sehingga tidak bisa dipilih lewat request |
| **Route publik** | `GET /pay/{invoiceToken}` (`public.invoice.show`), `GET .../status` (`public.invoice.status`), `GET .../receipt` (`public.invoice.receipt`), `POST .../pay` (`public.invoice.pay`, throttle 10/menit) — semuanya tanpa login |
| **Controller** | `PublicCustomerInvoiceController`: lookup lintas tenant lewat token (alasannya di komentar), draft → 404, tenant diaktifkan via `CurrentTeam::activate()`, proyeksi publik tanpa `notes`/id/token provider; identitas penerbit dari `CompanyProfile` dengan fallback nama tim |
| **Aksi bayar publik** | `POST .../pay` memakai `CustomerInvoicePayment::start()` yang sama — link dibuat sekali, klik ulang memakai link yang sama; invoice lunas/void diarahkan ke halaman status; error provider dicatat di log dan dijawab toast generik |
| **Halaman pembayaran** | `resources/js/pages/public/invoice.vue`: ringkasan tagihan, status, jatuh tempo/terlambat, data pelanggan, tombol Bayar/Lanjutkan Pembayaran, tautan ke status & identitas penerbit; `noindex`; tanpa layout aplikasi |
| **Halaman status** | `resources/js/pages/public/invoice-status.vue`: linimasa terbit → menunggu/lunas/batal, tombol perbarui manual, dan refresh otomatis tiap 5 detik selama invoice `open` |
| **Tanda terima** | `resources/js/pages/public/invoice-receipt.vue`: hanya untuk invoice `paid` (selain itu redirect ke status), menampilkan jumlah dibayar, tanggal bayar, referensi transaksi provider, dan tombol cetak/simpan PDF (`window.print`, toolbar disembunyikan saat cetak) |
| **Tautan dari dashboard** | `CustomerInvoiceResource` menambah `publicUrl`; daftar invoice admin menampilkan ikon "buka halaman publik" untuk invoice non-draft |

Keputusan yang perlu diingat:

- **Token opaque, bukan id/nomor invoice.** URL publik tidak bisa ditebak dengan menaikkan nomor; draft tidak pernah bisa diakses publik (404).
- **Halaman publik mengikuti status invoice + konfigurasi provider, bukan entitlement paket.** Invoice adalah piutang tenant kepada pelanggannya; perubahan paket tenant tidak boleh membuat tagihan yang sudah terbit tidak bisa dibayar.
- **Sumber status tetap webhook.** Halaman status hanya membaca database yang diperbarui webhook terverifikasi (09 Des); refresh otomatis tidak pernah menanyakan provider langsung dari browser.
- **Tidak ada data internal di proyeksi publik.** Catatan internal, id database, token Snap, dan status internal lain tidak dikirim ke halaman publik.
- **Tanggal diformat di klien dengan zona Asia/Jakarta** dan status tidak bergantung jam relatif, sehingga render SSR dan hidrasi klien konsisten.

Test: `PublicCustomerInvoiceTest` (tamu membuka halaman pembayaran + field publik saja, fallback nama tim, draft/token tak dikenal 404, invoice lunas/void terlihat dengan statusnya, bayar dari halaman publik + klik kedua memakai link sama, invoice lunas/void redirect ke status tanpa memanggil provider, driver `none` menyembunyikan tombol dan menolak aksi, error gateway tidak menyimpan link, tanda terima hanya untuk lunas, halaman status, dua tenant dengan nomor invoice sama tetap terpisah, token unik + `publicUrl` di resource admin).

#### B-5 Lite (5) Reminder & refund manual — ✅ Selesai 2026-12-17 (tugas 14 Des)

| Bagian | Yang dibangun |
| --- | --- |
| **Kolom** | Migrasi `add_reminder_and_refund_fields_to_customer_invoices_table`: `reminders_sent`, `reminded_at`, `refunded_at`, `refund_note`, `refunded_by_id` (FK user, null on delete) |
| **Jadwal pengingat** | `config('billing.customer_invoices.reminder_days')` = `[-3, 0, 3, 7]` (H-3, hari jatuh tempo, +3, +7 hari setelahnya); progres di `reminders_sent` sehingga job harian berulang tidak mengirim dua kali untuk tahap yang sama |
| **Layanan pengingat** | `App\Support\Payment\CustomerInvoiceReminder::remindIfDue()`: email ke `customer_email` (notification `App\Notifications\Payment\CustomerInvoiceReminder`, tautan ke halaman publik invoice) + percobaan WhatsApp ke `customer_phone` jika tenant terhubung WA, paket mendukung `whatsapp_bot`, dan kontak dalam jendela layanan 24 jam; penolakan Meta (template/window/rate limit) dicatat tanpa membatalkan email; invoice tanpa kontak tidak dihitung dan dicatat |
| **Command & jadwal** | `customer-invoices:remind` (harian 00:45, `routes/console.php`): query lintas tenant tanpa konteks request, tiap invoice diproses dalam `TenantContext::runFor()`, kegagalan satu invoice dicatat dan command keluar kode 1 agar penjadwal tahu harus ulang |
| **Refund manual** | `CustomerInvoiceService::markRefunded()` (hanya dari `paid`, idempoten; menyimpan `refunded_at`, `refund_note`, `refunded_by_id`) + status baru `CustomerInvoiceStatus::Refunded`; `POST {current_team}/customer-invoices/{customerInvoice}/refund` (`customer-invoices.refund`) memvalidasi alasan wajib, menulis log keputusan |
| **UI & publik** | Daftar invoice admin: tab "Dikembalikan", tombol **Refund** untuk invoice lunas dan modal alasan; halaman publik invoice/status menampilkan status "Dikembalikan" dan tanggal refund tanpa membocorkan catatan internal; tanda terima tetap hanya untuk `paid` (status refunded diarahkan ke halaman status) |

Keputusan yang perlu diingat:

- **Refund adalah keputusan manual.** Uang dikembalikan di luar provider (transfer/tunai/dashboard Midtrans); aplikasi hanya mencatat keputusan, alasan, pelaku, dan waktu. Refund idempoten — pengiriman ulang tidak menimpa catatan pertama.
- **Hanya invoice `paid` yang dapat di-refund.** Draft/terbit/dibatalkan ditolak; status `refunded` final dan tidak bisa dibayar lagi.
- **Email adalah kanal utama, WhatsApp pelengkap.** Meta menolak pesan bebas di luar jendela 24 jam atau tanpa template; penolakan itu tidak menggagalkan pengingat email dan tidak membuat job error.
- **Catatan refund tidak dikirim ke halaman publik.** Proyeksi publik hanya memuat `status`, `refundedAt`; `refund_note` / pelaku hanya untuk tenant.

Test: `CustomerInvoiceReminderTest` (H-3 mengirim email, sebelum H-3 tidak, jadwal maju bertahap tanpa duplikasi sampai H+7, hanya invoice `open`, invoice tanpa kontak tidak dihitung, WhatsApp terkirim saat terhubung & dalam service window, penolakan WhatsApp tidak memblokir email, lintas tenant), `CustomerInvoiceRefundTest` (owner refund invoice lunas + field tercatat, alasan wajib, hanya `paid` yang boleh, refund ganda mempertahankan catatan pertama, Member 403 vs Admin boleh, entitlement Basic 403, lintas tenant 404, field admin terekspos, halaman publik menampilkan `refunded` tanpa catatan internal), `BillingConfigTest` (urutan jadwal pengingat).

#### B-5 Lite (6) Test end-to-end sandbox — ✅ Selesai 2026-12-17 (tugas 15 Des)

| Bagian | Yang dibangun |
| --- | --- |
| **Skenario** | `PaymentSandboxEndToEndTest`: bayar sukses (draft → terbit → link Snap → webhook settlement → tanda terima publik), gagal bayar (`deny` → void, link mati tidak bisa dibuka ulang, tandai lunas ditolak), kedaluwarsa (`expire` → void), refund manual setelah lunas, pengingat berhenti setelah lunas, dan isolasi tenant di semua permukaan |
| **Permukaan nyata** | Route dashboard tenant (`customer-invoices.store/issue/pay/mark-paid/refund`), route publik (`public.invoice.show/status/receipt/pay`), webhook bertanda tangan `/webhooks/midtrans`, command `customer-invoices:remind`, semuanya lewat HTTP/console asli |
| **Driver asli** | `MidtransGateway` sungguhan dengan hanya socket provider yang di-fake; host sandbox, Basic auth, payload Snap (order id `CI-{team_id}-{number}`), callbacks, dan verifikasi signature dieksekusi seperti produksi |
| **Isolasi tenant** | Dua tenant dengan nomor invoice sama: daftar hanya berisi milik sendiri, update/hapus/issue/pay/mark-paid/cancel/refund ke invoice tenant lain → 404 tanpa memanggil provider, halaman publik dipisah token opaque, webhook satu tenant tidak mengubah invoice tenant lain |

Catatan: tidak ada email sungguhan yang dikirim dalam suite karena `Notification::fake()` dipakai untuk skenario pengingat; hanya socket Midtrans yang di-fake.

Test: `PaymentSandboxEndToEndTest` (enam skenario di atas; assertion payload/jumlah panggilan provider dihitung terpisah dari sidecar SSR).

#### B-5 Lite (7) Hardening — ✅ Selesai 2026-12-17 (tugas 16 Des)

| Bagian | Yang dikerjakan |
| --- | --- |
| **Logging pengingat** | `CustomerInvoiceReminder` mencatat kanal yang benar-benar terkirim (`email`/`whatsapp` boolean) dan alasan saat tidak ada kanal yang bisa mengirim (`has_email`/`has_phone`), bukan menebak dari ada tidaknya nomor |
| **Failure isolation** | Sweep `customer-invoices:remind` melewati invoice milik tenant yang sudah dihapus (soft delete) tanpa menggagalkan tenant lain; setiap `withoutTeamScope()` di jalur Payment Lite diberi alasan tertulis |
| **Edge-case tests** | `CustomerInvoiceHardeningTest`: tenant terhapus saat sweep pengingat, public pay dibatasi 10 permintaan/menit (`429`), order id provider tidak valid diabaikan tanpa efek samping, namespace `INV-...` vs `CI-...` tidak pernah saling melunasi meski nomor pendek sama, settlement kedua untuk invoice yang sudah lunas mempertahankan pembayaran pertama |
| **Runbook** | [docs/operations/payment-runbook.md](../../operations/payment-runbook.md): model, konfigurasi & jadwal, log yang dipantau, enam skenario pemulihan (webhook hilang, settlement setelah void, nominal beda, refund manual, pengingat tidak terkirim, halaman publik 404), checklist keamanan & isolasi tenant, checklist sandbox → produksi |
| **README** | Daftar perintah menambahkan `customer-invoices:remind` dan tautan ke runbook Payment Lite |

Keputusan yang perlu diingat:

- **Webhook adalah satu-satunya jalur otomatis pelunasan.** Payment Lite belum punya pull-reconcile seperti `billing:reconcile` (tagihan langganan); runbook menetapkan prosedur manual: cek status di dashboard Midtrans lalu **Tandai Lunas**/**Batalkan** lewat aksi aplikasi.
- **Order id tidak pernah ditebak.** Prefiks `CI-{team_id}-` memisahkan namespace tagihan pelanggan dari `INV-...` tagihan langganan, dan lookup selalu menyertakan `team_id`; terbukti tidak saling melunasi walau nomor pendeknya sama.
- **Aksi publik dibatasi rate limit.** `POST /pay/{token}` dibatasi 10 permintaan/menit per pengirim; percobaan berlebih dijawab `429` tanpa membuat link.
- **Tidak ada data internal di jalur publik.** `notes`, `refundNote`, id database, dan token provider tidak pernah dikirim ke halaman publik (diuji di B-5 (5)).

Test: `CustomerInvoiceHardeningTest` (lima skenario di atas), bersama suite Payment Lite lain (`CustomerInvoiceTest`, `CustomerInvoicePaymentTest`, `CustomerInvoiceWebhookTest`, `PublicCustomerInvoiceTest`, `CustomerInvoiceReminderTest`, `CustomerInvoiceRefundTest`, `PaymentSandboxEndToEndTest`).

| Aspek                   | Keterangan                                                                                                                                                     |
| ----------------------- | -------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| **Status**              | ✅ **Disetujui 2026-09-30** — gelombang 1 hanya versi **minimalis**: laporan periode/kategori, ringkasan, dashboard, ekspor. Fitur lanjutan tetap gelombang 2. |
| **Fondasi siap**        | ✅ Modul transaksi + isolasi tenant                                                                                                                            |
| **Sisa pekerjaan**      | Laporan, periode, kategori lanjutan, ekspor, dashboard                                                                                                         |
| **Catatan**             | Ini **penyempurnaan** modul yang ada, bukan modul baru. Bila disetujui, pecah menjadi fase UI/reporting                                                        |
| **Risiko utama**        | Rendah–Sedang                                                                                                                                                  |
| **Prasyarat keputusan** | Persetujuan produk                                                                                                                                             |

### Item B-7 — AI / Automation

| Aspek                   | Keterangan                                                                                                                                                                                |
| ----------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| **Status**              | ❌ Belum disetujui (PDR-07)                                                                                                                                                               |
| **Fondasi siap**        | ⚠️ Sebagian: pola job konteks tenant (Fase 2), entitlement (Fase 4)                                                                                                                       |
| **Sisa pekerjaan**      | Provider abstraction (jangan panggil SDK langsung dari controller), penyimpanan API key di secret manager, job asinkron idempoten, pencatatan pemakaian, kuota, rate limit, kontrol biaya |
| **Risiko utama**        | **Biaya tidak terkendali** (RSK-08); kebocoran data tenant ke provider pihak ketiga; isi prompt masuk log                                                                                 |
| **Prasyarat keputusan** | PDR-07 + keputusan kuota/biaya                                                                                                                                                            |
| **Estimasi besar**      | Sedang (fitur sederhana) hingga Tinggi (otomasi kompleks)                                                                                                                                 |

> **Kuota wajib lebih dulu.** Jangan pernah merilis fitur AI tanpa batas pemakaian per tenant.

### Item B-8 — SEO & Content Tooling Lanjutan — ⚠️ **GELOMBANG 1 versi DASAR**

| Aspek                   | Keterangan                                                                                                                                                                                        |
| ----------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| **Status**              | ✅ **Gelombang 1 versi dasar SELESAI 2026-11-02** — otomasi meta/schema (`sameAs` dari `social_links`, satu pembangun sitemap) + ping sitemap otomatis dengan deduplikasi per tenant. Skor SEO, audit on-page, Search Console, hreflang, dan redirect manager tetap gelombang 2. |
| **Fondasi siap**        | ✅ Meta/OG/canonical/sitemap/robots/structured data per tenant, dan kini ping otomatis saat halaman publik berubah (lihat [phase-03 §3.6](phase-03-domain-dan-seo.md#36-otomasi-seo--b-8-gelombang-1--selesai-2026-11-02)) |
| **Sisa pekerjaan**      | Skor SEO konten, audit on-page, saran internal linking, integrasi Search Console, hreflang, redirect manager; pemilihan endpoint ping produksi (Search Console/IndexNow) adalah keputusan deployment, bukan kode |
| **Risiko utama**        | Sedang — bermanfaat tetapi bukan kebutuhan mendasar                                                                                                                                               |
| **Prasyarat keputusan** | Persetujuan produk                                                                                                                                                                                |

### Item B-9 — Analytics & Reporting

| Aspek                   | Keterangan                                                                              |
| ----------------------- | --------------------------------------------------------------------------------------- |
| **Status**              | ❌ Belum disetujui                                                                      |
| **Fondasi siap**        | ⚠️ Sebagian: `activity_logs` per tenant & audit platform                                |
| **Sisa pekerjaan**      | Agregasi metrik, dashboard, penyimpanan data historis, kemungkinan job agregasi berkala |
| **Risiko utama**        | Kinerja query lintas tenant dalam jumlah besar; privasi data                            |
| **Prasyarat keputusan** | Persetujuan produk + definisi metrik                                                    |
| **Estimasi besar**      | Sedang–Tinggi                                                                           |

### Item B-10 — Quota, Usage Limit & Add-on

| Aspek                   | Keterangan                                                                                                                                |
| ----------------------- | ----------------------------------------------------------------------------------------------------------------------------------------- |
| **Status**              | ⚠️ **Sebagian gelombang 1** — hanya _kuota/usage dasar_ yang menyertai SaaS billing. Kuota lanjutan & add-on: ❌ belum disetujui (PDR-06) |
| **Fondasi siap**        | ✅ Entitlement (Fase 4)                                                                                                                   |
| **Sisa pekerjaan**      | Tabel `usage_counters`/`tenant_addons`, penghitungan pemakaian, penegakan kuota, UI                                                       |
| **Risiko utama**        | Penghitungan yang salah → tagihan/limit keliru                                                                                            |
| **Prasyarat keputusan** | PDR-06, D-05                                                                                                                              |
| **Estimasi besar**      | Sedang                                                                                                                                    |

### Item B-11 — Onboarding Self-Service

| Aspek                   | Keterangan                                                                                                         |
| ----------------------- | ------------------------------------------------------------------------------------------------------------------ |
| **Status**              | ✅ **Selesai 2026-11-30** — registrasi publik, trial Basic, verifikasi email, throttling, dan retensi 30 hari              |
| **Fondasi siap**        | ✅ `CreateTeam` action, `SubscriptionService`, alur invitation                                                         |
| **Sisa pekerjaan**      | —                                                                                                                   |
| **Risiko utama**        | **Tinggi**: spam tenant, penyalahgunaan, beban moderasi; juga membatalkan aturan "satu user = satu tenant"         |
| **Prasyarat keputusan** | PDR-03, D-10, D-11                                                                                                 |
| **Estimasi besar**      | Sedang secara kode, tinggi secara operasional                                                                      |

### Item B-12 — Object Storage & Media Manager

| Aspek                   | Keterangan                                                                                                                         |
| ----------------------- | ---------------------------------------------------------------------------------------------------------------------------------- |
| **Status**              | ⚠️ Fondasi sudah ada (Fase 1: seam + konvensi)                                                                                     |
| **Sisa pekerjaan**      | Upload UI, validasi tipe/ukuran, thumbnail/optimasi, migrasi `local` → S3, kuota penyimpanan, penghapusan file saat tenant dihapus |
| **Risiko utama**        | Biaya penyimpanan/egress, file yatim, isolasi file salah                                                                           |
| **Prasyarat keputusan** | D-07                                                                                                                               |
| **Estimasi besar**      | Sedang                                                                                                                             |

### Item B-13 — Multi-Domain / Subdomain per Tenant

| Aspek              | Keterangan                                     |
| ------------------ | ---------------------------------------------- |
| **Status**         | ❓ Terbuka (D-08)                              |
| **Ketergantungan** | B-1                                            |
| **Sisa pekerjaan** | Wildcard DNS, penentuan domain utama, redirect |
| **Risiko utama**   | Sama seperti B-1                               |
| **Estimasi besar** | Sedang (bila B-1 dikerjakan)                   |

### Item B-14 — Landing SaaS dinamis & template universal (lembur 04–06 Des)

| Aspek                   | Keterangan                                                                                                                                          |
| ----------------------- | --------------------------------------------------------------------------------------------------------------------------------------------------- |
| **Status**              | ✅ **04–06 Des selesai** — landing dinamis, login operator, dan tiga template universal (Klasik, Modern, Editorial) |
| **Latar**               | Temuan CHECKPOINT-2: landing masih halaman software house hardcoded, `/p/{slug}` hanya satu tampilan, padahal `template_selection` sudah dijanjikan di Basic |
| **Keputusan 2026-12-12** (Product Owner) | Konten landing **diedit dari Dashboard SaaS** (bagian terpandu); harga selalu dari katalog paket; **3 template universal** (Klasik, Modern, Editorial) yang boleh dipakai siapa saja; **login operator terpisah** |
| **04 Des**              | `platform_settings` + `PlatformLanding` + `PlatformLandingSeeder` (idempoten), `HomeController`, editor `/platform/landing` + audit `landing.updated`, landing baru, `/platform/login` + redirect operator |
| **05 Des**              | `teams.settings.public_template` + enum `PublicTemplate`, `Template` picker di CMS profil, halaman publik dipecah menjadi shell + `templates/Klasik.vue` + `templates/Modern.vue`, gating `template_selection` di backend |
| **06 Des**              | `templates/Editorial.vue` + aktivasi di pemilih, test default/validasi/isolasi/gating untuk ketiga template, QA regression penuh |
| **Batas**               | Tanpa custom domain dan page builder bebas (gelombang 2); data tetap profil + portofolio, tanpa migrasi domain baru                                   |

---

## Database Changes

**Dokumen ini sendiri tidak mengizinkan perubahan skema.** Namun lima item gelombang 1 **sudah disetujui** lewat keputusan terpisah (2026-09-30), sehingga tabelnya **akan** dibuat sesuai jadwal:

| Tabel                                                             | Status                                       |
| ----------------------------------------------------------------- | -------------------------------------------- |
| `subscriptions`, `invoices`                                       | ✅ Gelombang 1 — SaaS billing + payment link |
| `customer_invoices`                                               | ✅ Gelombang 1 — Payment Lite (invoice pelanggan tenant) |
| `whatsapp_*`                                                      | ✅ Gelombang 1 — bot dua arah                |
| `plans` (config dulu)                                             | ✅ Gelombang 1                               |
| `platform_settings`                                               | ✅ Gelombang 1 — landing SaaS (keputusan 2026-12-12) |
| `usage_counters` (kuota dasar)                                    | ✅ Gelombang 1                               |
| `domains`, `products`, `orders`, `carts`, `tenant_addons`, `ai_*` | ❌ Tetap dilarang dari dokumen ini           |

---

## Backend Changes

**Tidak ada dari dokumen ini.** Implementasi gelombang 1 dikerjakan lewat `implementation-schedule.md`.

---

## Frontend Changes

**Tidak ada dari dokumen ini.**

---

## Infrastructure Changes

**Tidak ada dari dokumen ini.** Kebutuhan infrastruktur gelombang 1 (Redis, worker antrian, proses SSR, kredensial provider) dicatat di master plan §17 dan `implementation-schedule.md`.

Bagian ini hanya mencatat kebutuhan infrastruktur yang **akan** muncul bila item disetujui — lihat tabel per item di [Tasks](#tasks), terutama B-1 (DNS, reverse proxy, SSL) dan B-12 (object storage).

---

## Security Considerations

Untuk setiap item, pertanyaan keamanan yang **wajib** dijawab sebelum implementasi:

| Pertanyaan                                                    | Berlaku untuk                |
| ------------------------------------------------------------- | ---------------------------- |
| Bagaimana fitur ini dibatasi antar-tenant?                    | Semua                        |
| Apakah menambah jalur baru untuk kebocoran data?              | Semua                        |
| Apakah ada data tenant yang keluar ke pihak ketiga?           | B-2, B-3, B-5, B-7, B-8, B-9 |
| Apakah ada biaya per pemakaian yang bisa disalahgunakan?      | B-3, B-5, B-7, B-12          |
| Apakah webhook dari pihak ketiga idempoten dan terverifikasi? | B-2, B-3, B-5                |
| Apakah ada data keuangan/pribadi yang perlu retensi khusus?   | B-2, B-4, B-5, B-9           |
| Apakah aturan "satu user = satu tenant" masih berlaku?        | B-11                         |

---

## Testing Requirements

Tidak ada test yang perlu ditulis **dari dokumen ini**. Pekerjaan gelombang 1 tetap tunduk pada aturan di bawah.

**Aturan tetap:** fitur apa pun yang kelak diimplementasikan **wajib**:

1. Menambah test isolasi tenant untuk endpoint/query baru.
2. Memperbarui test isolasi (Fase 1) agar mencakup jalur baru.
3. Lulus `composer test` dan `npm run types:check`.

---

## Migration Considerations

Tidak ada migrasi pada fase ini.

**Aturan tetap:** setiap item yang kelak dikerjakan harus mengikuti ADR-17 (perubahan aditif & _backward compatible_), dan menyediakan rencana migrasi data bila menyentuh data tenant yang sudah ada.

---

## Acceptance Criteria

Dokumen ini "selesai" bila:

1. ✅ Seluruh ide fitur produk tercatat di sini dan **tidak ada** yang bocor tanpa jejak ke Fase 1–4.
2. ✅ Setiap item punya status persetujuan yang jelas (belum disetujui / terbuka / **disetujui gelombang 1**).
3. ✅ Item yang **masih** DEFERRED tidak menghasilkan kode, migrasi, tabel, atau UI.
4. ✅ Setiap item mencantumkan fondasi yang sudah siap dan sisa pekerjaannya.
5. ✅ Item yang dipromosikan mencantumkan tanggal keputusan dan **lingkup versinya** (Lite / dasar / minimalis) agar tidak melebar diam-diam.

---

## Risks

| ID    | Risiko                                                          | Dampak        | Mitigasi                                                  |
| ----- | --------------------------------------------------------------- | ------------- | --------------------------------------------------------- |
| RF5-A | Item di dokumen ini dikerjakan tanpa persetujuan (RSK-03)       | **Tinggi**    | Pernyataan tegas di bagian atas; review PR ketat          |
| RF5-B | Ekspektasi bisnis menganggap item ini "sudah dikerjakan"        | Sedang        | Komunikasikan status backlog ke stakeholder               |
| RF5-C | Item disetujui mendadak dan dianggap pekerjaan kecil (mis. B-1) | Tinggi        | Tabel per item sudah menyebutkan kebutuhan infra & risiko |
| RF5-D | B-4/B-5 mengubah perusahaan menjadi bisnis e-commerce           | Sangat tinggi | Keputusan strategis, bukan teknis                         |
| RF5-E | B-7 (AI) dirilis tanpa kuota → biaya meledak                    | Tinggi        | Kuota wajib lebih dulu (RSK-08)                           |
| RF5-F | B-11 (self-service) membuka spam tenant                         | Tinggi        | Anti-abuse + moderasi wajib                               |

---

## Open Questions

| ID      | Pertanyaan                                                                                           |
| ------- | ---------------------------------------------------------------------------------------------------- |
| OQ-F5-1 | Mana dari item B-1…B-13 yang benar-benar ada di roadmap bisnis 12 bulan ke depan?                    |
| OQ-F5-2 | Apakah perusahaan serius mengarah ke e-commerce (B-4/B-5), atau lebih ke sisi company profile + CRM? |
| OQ-F5-3 | Apakah AI (B-7) akan dijual sebagai fitur berbayar atau sekadar nilai tambah?                        |
| OQ-F5-4 | Apakah tenant akan diizinkan melakukan self-service onboarding dalam waktu dekat?                    |
| OQ-F5-5 | Apakah ada kebutuhan data residency/ekspor data yang memaksa tinjauan ulang model tenancy (OQ-03)?   |

---

## Known Issues

| #     | Isu                                                        | Status              |
| ----- | ---------------------------------------------------------- | ------------------- |
| KI5-1 | Tidak ada item dari dokumen ini yang disetujui             | Sesuai kondisi      |
| KI5-2 | Estimasi besar bersifat kasar, belum dipecah menjadi story | Wajar untuk backlog |
| KI5-3 | Daftar ini bergantung pada PDR-01 yang belum final         | Bisa berubah        |

---

## Discovered During Implementation

> **Tidak relevan** untuk dokumen backlog — tidak ada implementasi yang berjalan di sini.
> Bila ada temuan, catat di dokumen fase yang **sedang** dikerjakan, bukan di sini.

---

## Decisions Made During Implementation

> **Tidak relevan** untuk dokumen backlog.

---

## Deferred

**Seluruh isi dokumen ini adalah DEFERRED.**

| Item                                | Status                                                                           |
| ----------------------------------- | -------------------------------------------------------------------------------- |
| B-1 Custom domain penuh             | DEFERRED                                                                         |
| B-2 Billing & subscription          | ⚠️ **Sebagian gelombang 1** (langganan SaaS); UI upgrade/downgrade → gelombang 2 |
| B-3 WhatsApp integration            | ⚠️ **Gelombang 1** (bot dua arah); fitur lanjutan → gelombang 2                  |
| B-4 Katalog/pesanan/keranjang       | ⏸️ **Gelombang 2**                                                               |
| B-5 Payment gateway                 | ⚠️ **Gelombang 1 versi Lite**; versi penuh → gelombang 2                         |
| B-6 Keuangan lanjutan               | ⚠️ **Gelombang 1 versi minimalis**; lanjutan → gelombang 2                       |
| B-7 AI/automation                   | DEFERRED                                                                         |
| B-8 SEO & content tooling lanjutan  | ⚠️ **Gelombang 1 versi dasar**; lanjutan → gelombang 2                           |
| B-9 Analytics & reporting           | DEFERRED                                                                         |
| B-10 Quota/usage/add-on             | ⚠️ **Sebagian gelombang 1** (kuota dasar); sisanya DEFERRED                      |
| B-11 Onboarding self-service        | ✅ **Selesai gelombang 1**                                                        |
| B-12 Object storage & media manager | DEFERRED                                                                         |
| B-13 Multi-domain/subdomain         | DEFERRED                                                                         |

**DEFERRED tegas (dilarang keras pada tahap ini):**

- Implementasi **AI / automation** (B-7)
- Implementasi **custom domain lengkap** (B-1) dan **multi-domain/subdomain** (B-13)
- Implementasi **e-commerce penuh**: katalog/pesanan/keranjang (B-4) + payment gateway untuk pesanan
- **Billing lanjutan**: dunning otomatis, trial otomatis, UI upgrade/downgrade
- **Kuota/usage lanjutan** dan **add-on** (B-10)
- **Onboarding self-service** (B-11)
- **Object storage / media manager** (B-12)
- **Analytics & reporting** (B-9)
- **Otomasi SEO tingkat lanjut** (skor SEO, audit on-page, Search Console, hreflang, redirect manager)
- Ekspansi CMS lengkap

> **Catatan:** payment gateway (versi Lite) dan WhatsApp (bot dua arah) **bukan lagi deferred total** — versinya yang disetujui sudah tercatat sebagai gelombang 1 di atas.

---

## Technical Debt

Tidak ada utang teknis yang **dihasilkan** oleh dokumen ini, karena tidak ada kode yang ditulis.

Utang teknis **yang akan muncul** bila item dikerjakan terburu-buru (peringatan):

| ID    | Utang potensial                                       | Pemicu                                |
| ----- | ----------------------------------------------------- | ------------------------------------- |
| TD5-1 | Kolom `teams.plan` ditambahkan sebagai jalan pintas   | B-2 dikerjakan tanpa Fase 4           |
| TD5-2 | Domain dipercaya dari `Host` tanpa verifikasi         | B-1 dikerjakan tanpa kebijakan Fase 3 |
| TD5-3 | AI dipanggil sinkron di dalam request                 | B-7 dikerjakan tanpa pola job Fase 2  |
| TD5-4 | File tenant disimpan tanpa prefix `tenants/{id}/`     | B-12 dikerjakan tanpa seam Fase 1     |
| TD5-5 | Status langganan salah karena webhook tidak idempoten | B-2 tanpa desain state machine        |

---

## Post-Implementation Notes

> **Diisi ketika item backlog dipromosikan menjadi fase nyata.** Catat di sini: item mana yang disetujui, kapan, oleh siapa, dan ke dokumen fase mana ia dipindahkan.

_Belum ada entri._

| Tanggal    | Item                            | Disetujui oleh | Dipindahkan ke                                    |
| ---------- | ------------------------------- | -------------- | ------------------------------------------------- |
| 2026-09-30 | B-2 SaaS subscription billing   | Pemilik produk | `implementation-schedule.md` v2.0.0 (gelombang 1) |
| 2026-09-30 | B-3 WhatsApp bot (dua arah)     | Pemilik produk | `implementation-schedule.md` v2.0.0 (gelombang 1) |
| 2026-09-30 | B-5 Lite — payment link/invoice | Pemilik produk | `implementation-schedule.md` v2.0.0 (gelombang 1) |
| 2026-09-30 | B-6 Cashflow minimalis          | Pemilik produk | `implementation-schedule.md` v2.0.0 (gelombang 1) |
| 2026-09-30 | B-8 SEO automation (dasar)      | Pemilik produk | `implementation-schedule.md` v2.0.0 (gelombang 1) |

---

## Implementation Notes

1. **Jangan kerjakan item yang masih DEFERRED dari dokumen ini.** Tujuannya semata menjaga jejak ide. Item yang sudah dipromosikan dikerjakan **lewat jadwal** (`implementation-schedule.md`), bukan langsung dari daftar ini.
2. Bila seorang stakeholder meminta salah satu item, langkah pertamanya **bukan** menulis kode, melainkan: (a) dapatkan persetujuan tertulis, (b) pecah menjadi fase baru dengan struktur dokumen yang sama seperti Fase 1–4, (c) catat di [Post-Implementation Notes](#post-implementation-notes).
3. Urutan ketergantungan yang wajar bila kelak dikerjakan: **B-12** (storage) dan **B-2** (billing) lebih dulu sebelum item yang bergantung padanya; **B-1** sebelum **B-13**; **B-4** sebelum **B-5**.
4. Ingat prinsip utama proyek: **"Siapkan arsitektur, bukan produk."**
