<?php

use App\Models\TeamInvitation;
use Illuminate\Support\Facades\Schedule;

// Tinjauan lintas tenant (Fase 2, tugas 2.6.4): kedua tugas di bawah berjalan
// untuk SELURUH tenant sekaligus, dan keduanya memang boleh — tidak ada tugas
// yang butuh konteks tenant di sini.
//
// `team_invitations` sengaja TIDAK memakai BelongsToTeam (undangan bisa dibaca
// sebelum user punya tenant), jadi satu DELETE global sudah benar: mengiterasi
// tenant di sini hanya akan menambah query N+1 tanpa mengubah hasilnya.
//
// Kalau nanti ada tugas ber-scope tenant (mis. agregasi per tenant), jangan
// menyalin pola ini — bungkus tiap tenant dengan
// `TenantContext::runFor($team, ...)` atau dispatch `App\Jobs\TenantJob`.
Schedule::call(function () {
    TeamInvitation::query()
        ->whereNotNull('expires_at')
        ->where('expires_at', '<', now())
        ->delete();
})->daily()->description('Delete expired team invitations');

// P-5 — one database holds every tenant, so the daily dump is not optional.
// It only runs if the host has `php artisan schedule:run` on a cron; the README
// says so, because a scheduled command nobody runs is not a backup.
Schedule::command('db:backup')->dailyAt('02:00')->description('Backup database harian');

// B-2 — Midtrans hanya menagih satu transaksi (D-05), jadi periode langganan
// ditutup sendiri: invoice perpanjangan, masa tenggang, pengingat, lalu expire.
// Jamnya dipisah dari backup agar keduanya tidak berebut koneksi.
Schedule::command('subscriptions:check-period')->dailyAt('00:30')->description('Tutup periode langganan, terbitkan invoice, kirim pengingat');

// B-2 — webhook bisa terlewat (deploy, DNS, pengiriman ditolak), dan invoice
// yang sudah dibayar tapi masih `open` adalah ketidaksepakatan paling mahal:
// dunning terus menagih uang yang sudah masuk. Dijalankan setelah job periode
// supaya yang ditagih hari ini ikut diperiksa.
Schedule::command('billing:reconcile')->dailyAt('01:00')->description('Rekonsiliasi invoice dengan status transaksi provider');

// B-5 Lite — pengingat invoice pelanggan tenant (tugas 14 Des). Dijalankan
// setelah job periode langganan supaya jam pengingat kedua jenis tagihan tidak
// beririsan.
Schedule::command('customer-invoices:remind')->dailyAt('00:45')->description('Kirim pengingat invoice pelanggan yang jatuh tempo');

// B-2 — expired tenant data remains available for 30 days, then is removed
// permanently. The command queries all tenants explicitly and skips teams that
// have started a newer subscription.
Schedule::command('tenants:prune-expired')->dailyAt('02:30')->description('Hapus tenant kedaluwarsa setelah masa retensi');
