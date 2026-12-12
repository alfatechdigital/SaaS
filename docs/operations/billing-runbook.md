# Runbook Operasional — Billing & Langganan

> Untuk operator platform dan siapa pun yang menjaga instalasi ini saat produksi.
> Semua transisi status langganan **hanya** lewat `App\Support\Billing\SubscriptionService`;
> jangan pernah mengubah kolom `subscriptions.status` langsung dari database.

## 1. Model singkat

| Konsep               | Arti                                                                    |
| -------------------- | ----------------------------------------------------------------------- |
| `subscriptions`      | Sumber kebenaran. "Berjalan" = `ended_at IS NULL`, bukan status.        |
| `invoices`           | Satu tagihan per periode; nomornya dipakai sebagai `order_id` Midtrans. |
| `payment_events`     | Jejak notifikasi provider + kunci idempotensi. Jangan dihapus.          |
| `teams.suspended_at` | Penanda tenant nonaktif: situs publik mati dan login ditolak.           |

Alur: trial 30 hari → (bayar invoice pertama) `active` → periode habis tanpa bayar → `past_due` + grace 7 hari → `expired` + suspend → data dihapus setelah 30 hari.

## 2. Konfigurasi yang menentukan perilaku

| Variabel                 | Nilai produksi | Catatan                                      |
| ------------------------ | -------------- | -------------------------------------------- |
| `BILLING_DRIVER`         | `midtrans`     | `none` menolak semua panggilan pembayaran.   |
| `BILLING_PROVIDER`       | `midtrans`     | Disalin ke setiap baris langganan.           |
| `MIDTRANS_SERVER_KEY`    | kunci live     | Wajib untuk Snap, webhook, dan rekonsiliasi. |
| `MIDTRANS_CLIENT_KEY`    | kunci live     | Untuk halaman Snap di frontend.              |
| `MIDTRANS_IS_PRODUCTION` | `true`         | Jangan lupa; default-nya sandbox.            |

Durasi (trial/grace/retensi) adalah keputusan produk di `config/billing.php`, bukan pengaturan deployment.

## 3. Jadwal harian

| Jam   | Perintah                     | Fungsi                                                            |
| ----- | ---------------------------- | ----------------------------------------------------------------- |
| 00:30 | `subscriptions:check-period` | Tutup periode, terbitkan invoice, `past_due`, `expired`, dunning. |
| 01:00 | `billing:reconcile`          | Tarik status transaksi untuk invoice terbuka yang punya link.     |
| 02:00 | `db:backup`                  | Dump harian.                                                      |
| 02:30 | `tenants:prune-expired`      | Hapus permanen tenant yang lewat masa retensi.                    |

Ketiganya terdaftar di `routes/console.php`; jalankan dengan cron `* * * * * php artisan schedule:run`.

### Arti kode keluar

- `check-period` mengembalikan **exit 1** bila ada tenant yang gagal diproses; tenant lain tetap diproses. Cari baris `Gagal menutup periode langganan` untuk `subscription_id` yang bermasalah.
- `billing:reconcile` mengembalikan **exit 1** bila `MIDTRANS_SERVER_KEY` kosong; tidak ada request yang dikirim.

## 4. Log yang perlu dipantau

| Pesan                                                                           | Arti                                               | Tindakan                                                          |
| ------------------------------------------------------------------------------- | -------------------------------------------------- | ----------------------------------------------------------------- |
| `Invoice dilunasi dan langganan diaktifkan.`                                    | Pembayaran sukses diproses.                        | Tidak ada.                                                        |
| `Invoice dibayar tetapi langganan tidak perlu aktivasi; perlu tinjauan manual.` | Uang masuk setelah langganan `expired`/`canceled`. | Tinjau manual; lihat §5.2.                                        |
| `Mengabaikan notifikasi pembayaran untuk invoice yang tenantnya sudah dihapus.` | Tenant dihapus platform, invoice masih ada.        | Tidak ada; uang tidak diterapkan.                                 |
| `Refusing to settle an invoice for a different amount.`                         | Nominal notifikasi ≠ nominal invoice.              | Lihat §5.3.                                                       |
| `Reconciliation could not read a transaction status.`                           | Satu invoice gagal ditanyakan.                     | Cek koneksi/kunci; jalankan ulang besok.                          |
| `Skipping a subscription reminder because the tenant has no owner.`             | Data tenant tidak punya owner.                     | Perbaiki kepemilikan tenant.                                      |
| `Gagal menutup periode langganan`                                               | Satu tenant gagal di job harian.                   | Lihat konteks `team_id`; biasanya harga paket hilang dari config. |

## 5. Skenario pemulihan

### 5.1 Webhook tidak pernah datang

1. Pastikan invoice masih `open` dan punya `payment_url`.
2. Jalankan `php artisan billing:reconcile`.
3. Periksa ringkasan: `lunas` berarti sudah diterapkan, `gagal` berarti provider tidak bisa ditanyai.

Jangan menandai invoice lunas manual jika provider belum mengonfirmasi.

### 5.2 Pembayaran masuk setelah langganan berakhir

Gejala: invoice `paid`, langganan `expired`, tenant `suspended`.

Ini bukan bug status — sistem sengaja tidak mengaktifkan langganan yang sudah final. Keputusan memperpanjang adalah keputusan bisnis; belum ada tombol "perpanjang manual" (gelombang 2). Eskalasi ke pemilik produk sebelum menyentuh data.

### 5.3 Nominal tidak cocok

Gejala: `payment_events.error` berisi `Amount mismatch`.

1. Bandingkan `invoices.amount` dengan harga di `config/billing.php` dan `plans`.
2. Perbaiki konfigurasi, lalu minta tenant membayar ulang (link lama tetap hidup sampai kedaluwarsa).
3. Jangan menerapkan pembayaran dengan nominal berbeda secara manual.

### 5.4 Refund / chargeback

Provider melaporkan `refund`/`chargeback`; sistem hanya menulis peringatan dan tidak mencabut periode (sengaja, gelombang 2). Tindak lanjut manual: catat di audit platform, tentukan apakah tenant dinonaktifkan.

### 5.5 Tenant disuspend

Dua penyebab berbeda:

- `teams.suspended_at` diisi platform → tindakan moderasi; aktifkan kembali dari panel platform.
- langganan `expired` → `suspended_at` diisi otomatis. Jangan dihapus tanpa langganan aktif; login tetap ditolak sampai ada langganan.

### 5.6 Retensi dan penghapusan

`tenants:prune-expired` menghapus permanen tenant yang `expired` lebih dari 30 hari **dan** tidak punya langganan berjalan yang lebih baru. Backup harian adalah satu-satunya jalan pemulihan setelah ini berjalan.

## 6. Checklist sandbox → produksi

1. Isi `MIDTRANS_SERVER_KEY`, `MIDTRANS_CLIENT_KEY`, `MIDTRANS_IS_PRODUCTION=true`, `BILLING_DRIVER=midtrans`.
2. Daftarkan URL webhook publik: `https://<domain>/webhooks/midtrans` (sandbox boleh lewat ngrok).
3. `php artisan config:clear` (lokal) atau `php artisan config:cache` (produksi setelah `.env` final).
4. Pastikan cron `schedule:run` hidup dan `php artisan schedule:list` menampilkan empat perintah di §3.
5. Jalankan satu transaksi nominal kecil di mode produksi, lalu cek invoice `paid`, langganan `active`, dan baris `payment_events` bertanda `processed_at`.
6. Uji satu notifikasi bertanda tangan salah: harus `403` dan tidak ada perubahan data.

## 7. Verifikasi cepat

```bash
php artisan schedule:list
php artisan migrate:status
php artisan subscriptions:check-period
php artisan billing:reconcile
```

Semua perintah aman dijalankan berulang: periode yang sama tidak menghasilkan invoice ganda, dan notifikasi yang sama tidak diterapkan dua kali.
