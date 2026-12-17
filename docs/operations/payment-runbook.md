# Runbook Operasional — Payment Lite (Invoice Pelanggan Tenant)

> Untuk operator platform dan siapa pun yang menjaga instalasi ini saat produksi.
> Semua perubahan status invoice pelanggan **hanya** lewat `App\Support\Payment\CustomerInvoiceService`
> (issue, markPaid, void, markRefunded). Jangan pernah mengubah kolom `customer_invoices.status`
> langsung dari database.

## 1. Model singkat

| Konsep              | Arti                                                                                                                                                 |
| ------------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------- |
| `customer_invoices` | Tagihan yang diterbitkan tenant kepada pelanggannya sendiri. Terpisah dari `invoices` (tagihan langganan SaaS).                                      |
| `public_token`      | Token acak 48 karakter untuk halaman publik `/pay/{token}` (bayar, status, tanda terima). Tidak bisa ditebak.                                        |
| Order id provider   | `CI-{team_id}-{invoice number}` — unik di akun Midtrans bersama, dan menjadi penanda routing webhook (`CI-` → Payment Lite, lainnya → SaaS billing). |
| `payment_events`    | Jejak notifikasi Midtrans + kunci idempotensi. Dipakai bersama tagihan langganan; jangan dihapus.                                                    |
| Status              | `draft` → `open` → `paid` → (opsional) `refunded`; `void` untuk gagal/kedaluwarsa/dibatalkan.                                                        |

Alur utama: draft dibuat → diterbitkan (`open`) → pelanggan membayar via link Snap → webhook `settlement` → `paid` + `provider_reference` → tanda terima publik. Transaksi `expire`/`deny`/`failure` → `void`. Refund dicatat manual setelah `paid` → `refunded`.

## 2. Konfigurasi yang menentukan perilaku

| Variabel                 | Nilai produksi     | Catatan                                                           |
| ------------------------ | ------------------ | ----------------------------------------------------------------- |
| `BILLING_DRIVER`         | `midtrans`         | `none` menyembunyikan tombol bayar dan menolak pembuatan link.    |
| `BILLING_PROVIDER`       | `midtrans`         | Disimpan ke `customer_invoices.provider` saat link dibuat.        |
| `MIDTRANS_SERVER_KEY`    | kunci live         | Wajib untuk membuat link Snap, webhook, dan verifikasi signature. |
| `MIDTRANS_CLIENT_KEY`    | kunci live         | Untuk halaman Snap di frontend.                                   |
| `MIDTRANS_IS_PRODUCTION` | `true`             | Default sandbox.                                                  |
| `APP_URL`                | `https://<domain>` | Dipakai untuk `callbacks` Snap dan tautan di email pengingat.     |

Jadwal pengingat adalah keputusan produk di `config/billing.php`:

| Kunci                                     | Default         | Arti                                                                                        |
| ----------------------------------------- | --------------- | ------------------------------------------------------------------------------------------- |
| `billing.customer_invoices.reminder_days` | `[-3, 0, 3, 7]` | Pengingat H-3, hari jatuh tempo, +3, dan +7 hari setelahnya. Negatif = sebelum jatuh tempo. |

## 3. Jadwal harian

| Jam   | Perintah                     | Fungsi                                                                                                           |
| ----- | ---------------------------- | ---------------------------------------------------------------------------------------------------------------- |
| 00:30 | `subscriptions:check-period` | Siklus langganan SaaS (tidak menyentuh invoice pelanggan).                                                       |
| 00:45 | `customer-invoices:remind`   | Kirim pengingat email (utama) dan WhatsApp (bila memungkinkan) untuk invoice pelanggan `open` yang masuk jadwal. |
| 01:00 | `billing:reconcile`          | Rekonsiliasi tagihan langganan SaaS saja.                                                                        |
| 02:00 | `db:backup`                  | Dump harian.                                                                                                     |
| 02:30 | `tenants:prune-expired`      | Hapus permanen tenant setelah retensi 30 hari.                                                                   |

Semua terdaftar di `routes/console.php`; jalankan dengan cron `* * * * * php artisan schedule:run`.

Arti kode keluar:

- `customer-invoices:remind` mengembalikan **exit 1** bila ada invoice yang gagal diproses; invoice lain tetap diproses. Cari baris `Gagal mengirim pengingat invoice pelanggan` untuk `invoice_id` yang bermasalah.

## 4. Log yang perlu dipantau

| Pesan                                                                                                | Arti                                                                          | Tindakan                                                                    |
| ---------------------------------------------------------------------------------------------------- | ----------------------------------------------------------------------------- | --------------------------------------------------------------------------- |
| `Invoice pelanggan dilunasi.`                                                                        | Pembayaran sukses diproses.                                                   | Tidak ada.                                                                  |
| `Transaksi gagal/kedaluwarsa; invoice pelanggan dibatalkan.`                                         | Transaksi `deny`/`expire`/`failure` → invoice `void`.                         | Terbitkan invoice baru bila pelanggan masih perlu membayar.                 |
| `Refusing to settle a customer invoice for a different amount.`                                      | Nominal notifikasi ≠ nominal invoice.                                         | Cek `payment_events.error` dan nominal invoice; jangan tandai lunas manual. |
| `Notifikasi pembayaran untuk invoice pelanggan yang tidak berstatus terbuka; perlu tinjauan manual.` | Settlement datang untuk draft/void/refunded.                                  | Tinjau manual; uang tidak diterapkan otomatis.                              |
| `Mengabaikan notifikasi pembayaran untuk invoice pelanggan yang tenantnya sudah dihapus.`            | Tenant sudah dihapus (soft delete).                                           | Tidak ada; event ditandai selesai.                                          |
| `Ignoring a Midtrans notification for an unknown customer invoice order.`                            | Order id `CI-...` tidak ditemukan (salah ketik/sandbox probe).                | Tidak ada; dijawab 200 agar tidak retry selamanya.                          |
| `Skipping a customer invoice reminder because no channel could deliver it.`                          | Tidak ada email/WhatsApp yang terkirim (kontak kosong atau WhatsApp ditolak). | Periksa kontak pelanggan dan koneksi WhatsApp tenant.                       |
| `WhatsApp reminder for a customer invoice was not sent; continuing with other channels.`             | Meta menolak pesan (di luar jendela 24 jam/template/rate limit).              | Email tetap terkirim; tidak perlu tindakan.                                 |
| `Sent a customer invoice payment reminder.`                                                          | Pengingat terkirim (menunjukkan kanal `email`/`whatsapp`).                    | Tidak ada.                                                                  |
| `Refund invoice pelanggan dicatat manual.`                                                           | Refund manual dicatat (aktor & alasan ada di log).                            | Tidak ada.                                                                  |
| `Gagal mengirim pengingat invoice pelanggan; akan dicoba lagi pada jadwal berikutnya.`               | Satu invoice gagal diproses job pengingat.                                    | Cek konteks `invoice_id`/`team_id`; jalankan ulang setelah diperbaiki.      |
| `Gagal membuat link pembayaran invoice pelanggan.`                                                   | Provider menolak/tidak terkonfigurasi saat pelanggan menekan Bayar.           | Cek kunci Midtrans & koneksi; pelanggan akan melihat pesan generik.         |

**Log keputusan pembayaran** ada di `CustomerInvoicePaymentApplication` (pelunasan/void) dan `CustomerInvoiceWebhookProcessor` (nominal, duplikat, order tak dikenal). Log refund ada di `CustomerInvoiceController::refund`.

## 5. Skenario pemulihan

### 5.1 Webhook tidak pernah datang

Berbeda dengan tagihan langganan SaaS (`billing:reconcile`), Payment Lite belum punya pull-reconcile otomatis.

1. Pastikan invoice masih `open` dan punya `payment_url`.
2. Cek status transaksi di dashboard Midtrans Sandbox/Production (order id = `CI-{team_id}-{number}`).
3. Bila Midtrans menyatakan `settlement`, tandai invoice lunas lewat tombol **Tandai Lunas** di daftar invoice (mencatat `paid_at`; `provider_reference` tidak terisi).
4. Bila Midtrans menyatakan `expire`/`deny`, batalkan lewat tombol **Batalkan** agar invoice tidak ditagih lagi.
5. Pastikan Notification URL di Midtrans mengarah ke `https://<domain>/webhooks/midtrans` agar kejadian berikutnya otomatis.

Jangan menandai lunas bila Midtrans belum mengonfirmasi.

### 5.2 Pembayaran masuk setelah invoice dibatalkan/kedaluwarsa

Gejala: webhook `settlement` untuk invoice `void` — log `Notifikasi pembayaran untuk invoice pelanggan yang tidak berstatus terbuka; perlu tinjauan manual.` dan status tidak berubah.

Ini bukan bug: invoice yang sudah final tidak boleh berubah diam-diam. Tindakan: tinjau pembayaran, terbitkan invoice baru (atau catat refund/kredit sesuai kebijakan bisnis).

### 5.3 Nominal tidak cocok

Gejala: `payment_events.error` berisi `Amount mismatch`.

1. Bandingkan `customer_invoices.amount` dengan nominal transaksi di dashboard Midtrans.
2. Jangan menerapkan pembayaran dengan nominal berbeda secara manual.
3. Buat invoice baru dengan nominal benar bila perlu.

### 5.4 Refund manual

1. Refund uang di luar aplikasi (transfer bank/tunai/dashboard Midtrans) sesuai kebijakan tenant.
2. Di daftar invoice, klik **Refund** pada invoice `paid`, isi alasan, simpan. Status menjadi `refunded` dan final; invoice tidak bisa dibayar/diubah lagi.
3. Refund yang tercatat adalah idempoten — mengirim ulang tidak menimpa catatan pertama.
4. Halaman publik menampilkan "Dana dikembalikan" tanpa membocorkan catatan internal.

### 5.5 Pelanggan tidak menerima pengingat

1. Pastikan `customer_email`/`customer_phone` terisi dan jadwal `reminder_days` cocok dengan tanggal jatuh tempo.
2. Periksa log `Skipping a customer invoice reminder...` (kontak tidak bisa dijangkau) atau `WhatsApp reminder ... was not sent` (jendela 24 jam/template).
3. Jalankan `php artisan customer-invoices:remind` setelah data diperbaiki; tahap yang sudah terkirim tidak diulang.

### 5.6 Halaman publik 404

Penyebab yang mungkin: token salah, invoice masih `draft` (tidak publik), atau tenant sudah dihapus. Token ada di kolom `customer_invoices.public_token`; tautan dari daftar invoice admin memakai token yang benar.

## 6. Keamanan & isolasi tenant

| Lapisan              | Pengaman                                                                                                                                     |
| -------------------- | -------------------------------------------------------------------------------------------------------------------------------------------- |
| Halaman publik       | Token acak 48 karakter (`public_token`), bukan id berurutan/nomor invoice. Draft → 404.                                                      |
| Aksi publik          | `POST /pay/{token}` dibatasi `throttle:10,1`; hanya membuat/memakai link yang sama (idempoten).                                              |
| Data publik          | Proyeksi publik tidak memuat `notes`, `refundNote`, id database, atau token provider.                                                        |
| Route tenant         | Semua aksi memakai `CustomerInvoice` yang terjaga `TeamScope`; akses lintas tenant → 404.                                                    |
| Webhook              | Satu middleware `VerifyMidtransSignature` (SHA-512) untuk semua order id; order id `CI-` dipetakan ke tenant lewat prefiks, bukan tebakan.   |
| Pemisahan namespace  | Order id langganan (`INV-...`) dan pelanggan (`CI-...`) tidak pernah saling melunasi meski nomor pendeknya sama.                             |
| Nominal              | Diverifikasi ulang terhadap `customer_invoices.amount` sebelum status disentuh.                                                              |
| `withoutTeamScope()` | Hanya di webhook (order id terverifikasi), halaman publik (lookup token), dan sweep command pengingat; masing-masing diberi komentar alasan. |

## 7. Checklist sandbox → produksi

1. Isi `BILLING_DRIVER=midtrans`, kunci live `MIDTRANS_SERVER_KEY`/`MIDTRANS_CLIENT_KEY`, `MIDTRANS_IS_PRODUCTION=true`, dan `APP_URL=https://<domain>`.
2. Daftarkan Notification URL `https://<domain>/webhooks/midtrans` di dashboard Midtrans (sama dengan billing SaaS).
3. `php artisan config:clear` (lokal) atau `php artisan config:cache` (produksi setelah `.env` final).
4. Pastikan cron `schedule:run` hidup dan `php artisan schedule:list` menampilkan `customer-invoices:remind` (00:45).
5. Buat satu invoice pelanggan bertanggal jatuh tempo dekat, bayar nominal kecil via Snap produksi, pastikan status `paid`, tanda terima publik benar, dan email pengingat tidak terkirim untuk invoice lunas.
6. Uji satu invoice lain sampai `expire`/`deny` → `void`, satu refund manual → `refunded`, dan satu notifikasi bertanda tangan salah → `403` tanpa perubahan data.
7. Verifikasi dari dua tenant berbeda bahwa daftar invoice dan halaman publik tidak saling bocor (token berbeda, akses lintas tenant 404).

## 8. Verifikasi cepat

```bash
php artisan schedule:list
php artisan migrate:status
php artisan customer-invoices:remind
```

Semua perintah aman dijalankan berulang: pengingat yang sudah terkirim tidak diulang untuk tahap yang sama, dan notifikasi yang sama tidak diterapkan dua kali.
