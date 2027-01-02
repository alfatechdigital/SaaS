# Checklist Deployment — Release Candidate (CODE FREEZE 17 Des 2026)

> Untuk tim yang menjalankan deployment produksi, cutover SQLite → MySQL, dan go-live.
> **Release Candidate** ditandai pada **17 Desember 2026 (CODE FREEZE)** — batas akhir fase coding.
> Setelah tanggal ini hanya **hotfix** yang boleh masuk, dan setiap hotfix harus tetap lulus `composer test` + `npm run types:check`.
>
> Rujukan: [`implementation-schedule.md`](../implementation/implementation-schedule.md) §5.4 (21–31 Des 2026),
> [`billing-runbook.md`](billing-runbook.md), [`payment-runbook.md`](payment-runbook.md), master plan §17–§18.

---

## 1. Prasyarat infrastruktur (21 Des)

- [ ] Server produksi siap; **PHP 8.3+** dengan ekstensi `pdo_mysql`, `mbstring`, `openssl`, `ctype`, `dom`, `fileinfo`, `filter`, `hash`, `json`, `session`, `tokenizer`, `xml` (dan ekstensi Redis bila memakai `phpredis`).
- [ ] **MySQL 8** (atau PostgreSQL 16) — **bukan SQLite**; aplikasi menolak boot saat `APP_ENV=production` dengan `DB_CONNECTION=sqlite`.
- [ ] **Redis** untuk `CACHE_STORE`, `SESSION_DRIVER`, `QUEUE_CONNECTION` (bukan `database`/`file`).
- [ ] Node.js 20+ untuk build Aset + bundle SSR (`bootstrap/ssr`).
- [ ] **Queue worker permanen** (Supervisor atau systemd): `php artisan queue:work --sleep=3 --tries=3`.
- [ ] **Scheduler**: cron `* * * * * cd /path/app && php artisan schedule:run >> /dev/null 2>&1`.
- [ ] **Proses SSR Node permanen** (Supervisor/systemd): `php artisan inertia:start-ssr` (per ADR-16). Tanpa ini halaman publik tetap dirender, tetapi tanpa HTML SSR — cek `php artisan inertia:check-ssr`.
- [ ] Reverse proxy (nginx/Caddy) + **SSL** + domain; `APP_URL` memakai `https://`.
- [ ] Direktori `storage/` dan `bootstrap/cache/` bisa ditulis; path backup (`BACKUP_PATH`) tersedia dan backup berjalan.
- [ ] (Opsional) `psql`/`mysqldump` client tersedia untuk `db:backup`/`db:restore` di MySQL/PostgreSQL.

## 2. Konfigurasi `.env` produksi (21 Des)

| Variabel                                                                                       | Nilai produksi                    | Catatan                                                             |
| ---------------------------------------------------------------------------------------------- | --------------------------------- | ------------------------------------------------------------------- |
| `APP_ENV`                                                                                      | `production`                      | Mengaktifkan guard produksi (SQLite ditolak, password policy).      |
| `APP_DEBUG`                                                                                    | `false`                           | Jangan pernah `true` di produksi.                                   |
| `APP_URL`                                                                                      | `https://<domain>`                | Dipakai untuk callback Snap, tautan email pengingat, canonical/SEO. |
| `APP_KEY`                                                                                      | hasil `key:generate`              | Jangan ganti setelah data terenkripsi ada.                          |
| `APP_LOCALE`                                                                                   | `en`                              | Default bahasa aplikasi. `en` = bahasa Inggris, `id` = Indonesia.    |
| `TENANCY_LOCALES`                                                                              | `en,id`                           | Daftar bahasa yang boleh dipilih **sekaligus saklar rilis**; nilai pertama = default. `id` saja = UI beku Bahasa Indonesia (rollback, TBU §5.15). |
| `DB_CONNECTION`                                                                                | `mysql` (atau `pgsql`)            |                                                                     |
| `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`                              | kredensial produksi               |                                                                     |
| `CACHE_STORE`, `SESSION_DRIVER`, `QUEUE_CONNECTION`                                            | `redis`                           | Wajib sesuai `.env.example`.                                        |
| `REDIS_HOST`, `REDIS_PORT`, `REDIS_PASSWORD`                                                   | kredensial produksi               |                                                                     |
| `MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS` | SMTP produksi                     | Verifikasi email & pengingat tagihan memakai ini.                   |
| `BILLING_DRIVER`                                                                               | `midtrans`                        | `none` menolak semua link pembayaran.                               |
| `BILLING_PROVIDER`                                                                             | `midtrans`                        | Disalin ke subscription & customer invoice.                         |
| `MIDTRANS_SERVER_KEY`                                                                          | kunci **live**                    | Jangan pernah dikirim ke log/commit.                                |
| `MIDTRANS_CLIENT_KEY`                                                                          | kunci **live**                    |                                                                     |
| `MIDTRANS_IS_PRODUCTION`                                                                       | `true`                            | Default sandbox; wajib eksplisit untuk mode live.                   |
| `WHATSAPP_DRIVER`                                                                              | `meta`                            | `log` hanya untuk dev.                                              |
| `WHATSAPP_APP_SECRET`, `WHATSAPP_VERIFY_TOKEN`                                                 | dari Meta app                     | Wajib untuk verifikasi signature webhook.                           |
| `SEO_SITEMAP_PING_URLS`                                                                        | bila endpoint tersedia (opsional) | Kosong = tidak ada ping sitemap.                                    |
| `GOOGLE_ANALYTICS_ID`                                                                          | Measurement ID `G-XXXXXXXXXX` properti platform (opsional) | Hanya untuk halaman platform (landing, login, konsol operator). Nilai yang bukan `G-…` diabaikan saat render dan dicatat sebagai warning (maks. sekali sehari). Tenant mengisi Measurement ID sendiri di Pengaturan → Google Analytics. |

- [ ] `.env` final tidak berisi kredensial sandbox; tidak ada kunci/secret yang di-commit.
- [ ] `php artisan config:clear` lalu `php artisan config:cache` (ulangi setelah setiap perubahan `.env`).
- [ ] **Bahasa tenant lama sudah di-backfill sebelum `TENANCY_LOCALES=en,id` dinyalakan:** `php artisan tenancy:backfill-localization` (tanpa `--dry-run`). Tenant yang ada sebelum generalisasi mendapat `teams.settings.locale = id` + `teams.settings.industry = software_house`; tenant yang sudah memilih tidak disentuh dan `users.locale` tidak diubah. Idempoten — aman diulang.
- [ ] Setelah backfill: `php artisan migrate --force` (migrasi `users.locale` ikut bila belum jalan) lalu bersihkan cache config sekali lagi.

## 3. Build & paket rilis (22 Des)

- [ ] Checkout commit **Release Candidate** (setelah CODE FREEZE).
- [ ] `composer install --no-dev --optimize-autoloader`.
- [ ] `npm ci` lalu `npm run build` dan `npm run build:ssr` (bundle SSR masuk `bootstrap/ssr`).
- [ ] Verifikasi health: `php artisan inertia:check-ssr` (bila proses SSR dijalankan) dan pastikan `public/build` terisi.
- [ ] `php artisan down --retry=60` selama jendela cutover (bila downtime diterima).

## 4. Cutover SQLite → MySQL (22 Des)

> Uji coba yang sama disarankan di staging sebelum menyentuh data produksi.

- [ ] Backup penuh SQLite (`php artisan db:backup` atau salin `database/database.sqlite` + `storage/app/backups/`).
- [ ] Buat database MySQL 8 kosong + user dengan hak terbatas (bukan root).
- [ ] Isi `.env` produksi (bagian 2) dan pastikan `DB_CONNECTION=mysql`.
- [ ] Jalankan migrasi: `php artisan migrate --force` — seluruh migrasi harus berstatus `Ran` (`php artisan migrate:status`, tidak ada `Pending`).
- [ ] Impor data dari SQLite ke MySQL (sesuai urutan tabel/FK; verifikasi jumlah baris untuk tabel utama: `teams`, `users`, `subscriptions`, `plans`, `invoices`, `customer_invoices`, `payment_events`, `plans`/`platform_settings`, `whatsapp_*`, `activity_logs`).
- [ ] Jangan menjalankan `db:seed` penuh di database berisi data (seeder demo/landing bisa menimpa data). Bila instalasi baru murni, gunakan urutan seeder yang sudah teruji (`FreshInstallSeedTest`), lalu ganti kredensial operator.
- [ ] Pastikan tipe data kolom sensitif (JSON, enum string, timestamp) terbaca benar; jalankan `php artisan cache:clear`.
- [ ] `php artisan optimize` (config/route/view/event cache) — bila route cache gagal karena closure, catat dan gunakan `config:cache` + `view:cache` saja.
- [ ] `php artisan queue:restart`, restart proses SSR, reload PHP-FPM.
- [ ] `php artisan up`.

## 5. Pendaftaran webhook & integrasi produksi (22 Des)

- [ ] Midtrans Dashboard (mode **Production**): Payment Notification URL = `https://<domain>/webhooks/midtrans`.
- [ ] Meta WhatsApp Cloud API: Callback URL = `https://<domain>/webhooks/whatsapp`, Verify Token = nilai `WHATSAPP_VERIFY_TOKEN`; `WHATSAPP_APP_SECRET` terpasang.
- [ ] Tenant yang mau memakai WhatsApp menghubungkan nomor & kredensial sendiri (halaman WhatsApp).
- [ ] Google Analytics platform: properti GA4 + **Web data stream** untuk domain produksi (bukan `127.0.0.1`), lalu isi `GOOGLE_ANALYTICS_ID` dengan Measurement ID properti itu. Tenant menghubungkan propertinya sendiri lewat Pengaturan → Google Analytics (self-service, tanpa langkah operator). Catatan: `GOOGLE_ANALYTICS_ID` yang formatnya salah tidak membuat situs error — ia diabaikan dan warning-nya muncul di log (cek `storage/logs/laravel.log` setelah deploy).
- [ ] Cron `schedule:run` aktif; `php artisan schedule:list` menampilkan 6 tugas:
    - hapus undangan kedaluwarsa, `db:backup` (02:00), `subscriptions:check-period` (00:30), `billing:reconcile` (01:00), `customer-invoices:remind` (00:45), `tenants:prune-expired` (02:30).
- [ ] Supervisor/systemd menyalakan queue worker dan SSR; cek log tidak ada crash loop.

## 6. Smoke test pasca-deploy (22 Des)

- [ ] Landing SaaS `/` tampil dengan harga dari katalog paket; editor `/platform/landing` bisa dibuka operator.
- [ ] Login operator `/platform/login` berhasil untuk akun `is_platform_admin`; panel tenant, paket, dan billing tenant terbuka.
- [ ] Registrasi tenant baru → email verifikasi terkirim & tautan bekerja → trial Basic 30 hari aktif + invoice periode berikutnya terbit.
- [ ] Halaman publik `/p/{slug}` tampil (HTML SSR terlihat di view-source), `robots.txt` & `sitemap.xml` benar.
- [ ] `view-source` landing `/` memuat `ga-id` = `GOOGLE_ANALYTICS_ID`; setelah satu tenant mengisi Measurement ID, `view-source` `/p/{slug}` memuat ID tenant itu (dan dashboard tenant tidak memuat tag). GA4 Realtime menerima `page_view`; submit form kontak mengirim `generate_lead`, klik email/WhatsApp mengirim `email_click`/`whatsapp_click`.
- [ ] "Paket saya" menampilkan status langganan, kuota, dan daftar tagihan.
- [ ] Payment Lite: buat invoice pelanggan → terbitkan → link Snap → halaman publik `/pay/{token}` terbuka tanpa login.
- [ ] Transaksi **nominal kecil** di mode produksi (24 Des): bayar sukses → invoice `paid`, tanda terima publik, webhook tercatat di `payment_events`; satu transaksi gagal/kedaluwarsa → `void`.
- [ ] `php artisan db:backup` sukses dan `php artisan db:restore --force` diuji di lingkungan terpisah (24 Des).
- [ ] Suspend/aktifkan tenant dari panel platform berfungsi (halaman publik & login mengikuti).
- [ ] Tidak ada `APP_DEBUG=true`, tidak ada error 500 di log, tidak ada kredensial di log.

## 7. Testing & UAT (23–31 Des)

- [ ] **23 Des** — Acceptance test per modul; uji isolasi tenant di produksi (dua tenant, data mirip, lintas akses → 404/403); halaman publik + SEO via HTML SSR.
- [ ] **24 Des** — Uji backup & restore; suspend tenant; audit platform; WhatsApp mode produksi; pembayaran mode produksi nominal kecil.
- [ ] **28 Des** — Perbaikan temuan + regression ulang (`composer test`, `npm run types:check`).
- [ ] **29 Des** — UAT/demo stakeholder (termasuk alur bayar Payment Lite + billing langganan) + perbaikan akhir.
- [ ] **30 Des** — Finalisasi: freeze, runbook operasional & monitoring dasar, verifikasi backup pra-launch.
- [ ] **31 Des** — Persiapan go-live: checklist akhir, backup pra-launch, konfirmasi DNS/SSL, siap siaga.
- [ ] **1 Jan 2027** — 🚀 LAUNCHING.

## 8. Rollback & pemulihan

- [ ] Sebelum cutover: simpan dump database lama + arsip rilis sebelumnya.
- [ ] Bila deploy gagal: `php artisan down`, kembalikan kode ke rilis sebelumnya, restore dump MySQL (atau kembalikan `.env` ke SQLite + berkas SQLite backup untuk rollback penuh cutover), `php artisan config:clear`, `php artisan queue:restart`, restart SSR, `php artisan up`.
- [ ] **Rollback khusus bahasa (tanpa deploy, tanpa menyentuh data):** set `TENANCY_LOCALES=id` di `.env`, lalu `php artisan config:clear`. UI kembali beku Bahasa Indonesia, switcher bahasa hilang (daftar locale tinggal satu), dan tidak ada error. Teruji di sesi 2027-01-02 (TBU Tahap F5).
- [ ] Jangan restore sebagian tabel; restore penuh agar FK konsisten.
- [ ] Setelah rollback: verifikasi login, halaman publik, dan pembayaran tidak menghasilkan link ganda (idempotensi tetap terjaga karena order id deterministik).
- [ ] Catat insiden, waktu, dan langkah pemulihan di log operasional.

## 9. Verifikasi teknis Release Candidate (17 Des 2026)

| Pemeriksaan                                        | Hasil                                                                                                     |
| -------------------------------------------------- | --------------------------------------------------------------------------------------------------------- |
| `composer test` (Pint + PHPStan level 7 + PHPUnit) | ✅ **765 test / 3732 assertion** hijau, PHPStan 0 error                                                   |
| `npm run types:check`                              | ✅ bersih                                                                                                 |
| `npm run build`                                    | ✅ 5191 modul, build sukses                                                                               |
| `npm run check`                                    | ⚠️ 6 berkas markdown baseline gagal format (sudah ada sebelum workstream ini); kode & runbook baru bersih |
| Migrasi                                            | ✅ tanpa `Pending`; seluruh migrasi billing, Payment Lite, dan landing `Ran`                              |
| Penjadwal                                          | ✅ 6 tugas terdaftar (termasuk `customer-invoices:remind`)                                                |
| Webhook                                            | ✅ `POST /webhooks/midtrans` dan `/webhooks/whatsapp` terdaftar, verifikasi signature diuji               |
| Isolasi tenant                                     | ✅ suite isolasi tenant hijau, tidak ada test yang di-skip                                                |

## 10. Sign-off

| Peran             | Nama | Tanggal | Paraf |
| ----------------- | ---- | ------- | ----- |
| Deployer / DevOps |      |         |       |
| Tech Lead         |      |         |       |
| Product Owner     |      |         |       |
