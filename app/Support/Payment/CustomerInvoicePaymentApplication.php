<?php

namespace App\Support\Payment;

use App\Enums\PaymentStatus;
use App\Models\CustomerInvoice;
use App\Models\Team;
use App\Support\TenantContext;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Log;

/**
 * Turns a verified provider status into customer invoice state (B-5 Lite, 09 Des).
 *
 * Mirrors the subscription billing `PaymentApplication`: every step is idempotent
 * so a retried webhook cannot move `paid_at` twice, and a paid invoice is never
 * voided by a later failure/expiry notification. A notification for an invoice
 * whose status does not fit (e.g. a draft that somehow received a settlement) is
 * recorded for manual follow-up instead of throwing a 5xx retry loop.
 */
final class CustomerInvoicePaymentApplication
{
    public function __construct(private readonly CustomerInvoiceService $invoices) {}

    /**
     * Apply one provider status to the customer invoice it belongs to.
     *
     * @param  string  $source  who reported it, for the log trail ("webhook")
     */
    public function apply(CustomerInvoice $invoice, PaymentStatus $status, ?string $transactionId, string $source): void
    {
        $team = Team::query()->find($invoice->team_id);

        // A tenant deleted by the platform keeps its rows (soft delete). There is
        // no context to open and no one to notify; record and accept the delivery.
        if (! $team instanceof Team) {
            Log::warning('Mengabaikan notifikasi pembayaran untuk invoice pelanggan yang tenantnya sudah dihapus.', [
                'invoice' => $invoice->number,
                'status' => $status->value,
                'source' => $source,
            ]);

            return;
        }

        app(TenantContext::class)->runFor($team, function () use ($invoice, $status, $transactionId, $source): void {
            switch ($status) {
                case PaymentStatus::Paid:
                    $this->applyPaid($invoice, $transactionId, $source);
                    break;

                case PaymentStatus::Failed:
                case PaymentStatus::Expired:
                    $this->applyUnpaid($invoice, $source);
                    break;

                case PaymentStatus::Refunded:
                    // Refunds/chargebacks are a manual decision; do not silently
                    // rewrite an invoice that already recorded money.
                    Log::warning('Refund/chargeback invoice pelanggan perlu tindak lanjut manual.', [
                        'invoice' => $invoice->number,
                        'source' => $source,
                    ]);
                    break;

                case PaymentStatus::Pending:
                    break;
            }
        });
    }

    private function applyPaid(CustomerInvoice $invoice, ?string $transactionId, string $source): void
    {
        if ($invoice->status->isPaid()) {
            Log::info('Notifikasi pelunasan untuk invoice pelanggan yang sudah lunas diabaikan.', [
                'invoice' => $invoice->number,
                'transaction_id' => $transactionId,
                'source' => $source,
            ]);

            return;
        }

        if (! $invoice->isOpen()) {
            Log::warning('Notifikasi pembayaran untuk invoice pelanggan yang tidak berstatus terbuka; perlu tinjauan manual.', [
                'invoice' => $invoice->number,
                'status' => $invoice->status->value,
                'transaction_id' => $transactionId,
                'source' => $source,
            ]);

            return;
        }

        $paidAt = CarbonImmutable::now();

        $this->invoices->markPaid($invoice, $paidAt, $transactionId);

        Log::info('Invoice pelanggan dilunasi.', [
            'invoice' => $invoice->number,
            'team_id' => (int) $invoice->team_id,
            'transaction_id' => $transactionId,
            'source' => $source,
        ]);
    }

    private function applyUnpaid(CustomerInvoice $invoice, string $source): void
    {
        if (! $invoice->isOpen()) {
            Log::info('Notifikasi gagal/kedaluwarsa diabaikan untuk invoice pelanggan yang tidak terbuka.', [
                'invoice' => $invoice->number,
                'status' => $invoice->status->value,
                'source' => $source,
            ]);

            return;
        }

        $this->invoices->void($invoice);

        Log::info('Transaksi gagal/kedaluwarsa; invoice pelanggan dibatalkan.', [
            'invoice' => $invoice->number,
            'source' => $source,
        ]);
    }
}
