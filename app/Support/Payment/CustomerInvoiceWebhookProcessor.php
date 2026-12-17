<?php

namespace App\Support\Payment;

use App\Models\CustomerInvoice;
use App\Models\PaymentEvent;
use App\Support\Billing\MidtransNotification;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Applies one verified Midtrans notification to a tenant customer invoice
 * (B-5 Lite, tugas 09 Des).
 *
 * The shared webhook endpoint verifies the signature once; this processor owns
 * the delivery rules for customer invoices:
 *
 * 1. **Unknown order** -> log and accept 200 so Midtrans does not retry forever.
 * 2. **Duplicate delivery** -> the event row already reached a decision, stop.
 * 3. **Amount mismatch** -> record the decision and never change the invoice.
 * 4. **Apply** -> paid settles the invoice; failed/expired voids it so the dead
 *    link is not chased anymore.
 *
 * Customer invoice order ids carry the tenant id (`CI-{team_id}-{number}`), but
 * `customer_invoices` is tenant-owned and a provider callback has no request
 * tenant, hence the explicit cross-tenant lookup by the verified key.
 */
final class CustomerInvoiceWebhookProcessor
{
    public function __construct(private readonly CustomerInvoicePaymentApplication $application) {}

    /**
     * @throws Throwable when applying failed; the caller must answer 5xx so the
     *                   provider retries
     */
    public function process(MidtransNotification $notification): void
    {
        $parsed = CustomerInvoice::parseProviderOrderId($notification->orderId);

        if ($parsed === null) {
            Log::warning('Ignoring a Midtrans notification with an invalid customer invoice order id.', [
                'order_id' => $notification->orderId,
                'transaction_status' => $notification->transactionStatus,
            ]);

            return;
        }

        [$teamId, $number] = $parsed;

        $invoice = CustomerInvoice::query()
            // A provider webhook has no tenant context; the signed order id is the
            // only way to find the owning ledger, so scope is lifted explicitly.
            ->withoutTeamScope()
            ->where('team_id', $teamId)
            ->where('number', $number)
            ->first();

        if (! $invoice instanceof CustomerInvoice) {
            Log::warning('Ignoring a Midtrans notification for an unknown customer invoice order.', [
                'order_id' => $notification->orderId,
                'transaction_status' => $notification->transactionStatus,
            ]);

            return;
        }

        $event = PaymentEvent::query()->firstOrCreate(
            [
                'provider' => 'midtrans',
                'order_id' => $notification->orderId,
                'transaction_id' => $notification->transactionId,
                'transaction_status' => $notification->transactionStatus,
            ],
            ['payload' => $notification->payload],
        );

        if ($event->isProcessed()) {
            Log::info('Ignoring a duplicate Midtrans notification for a customer invoice.', [
                'order_id' => $notification->orderId,
                'transaction_status' => $notification->transactionStatus,
            ]);

            return;
        }

        if ($notification->amount() !== $invoice->amount) {
            $this->decide($event, sprintf(
                'Amount mismatch: notification says %d, invoice says %d.',
                $notification->amount(),
                $invoice->amount,
            ));

            Log::error('Refusing to settle a customer invoice for a different amount.', [
                'invoice' => $invoice->number,
                'notified_amount' => $notification->amount(),
                'invoice_amount' => $invoice->amount,
            ]);

            return;
        }

        try {
            $this->application->apply(
                $invoice,
                $notification->status,
                $notification->transactionId,
                'webhook',
            );
        } catch (Throwable $exception) {
            $event->fill(['error' => Str::limit($exception->getMessage(), 250)])->save();

            throw $exception;
        }

        $event->fill([
            'processed_at' => CarbonImmutable::now(),
            'error' => null,
        ])->save();
    }

    /**
     * Record a final decision that is not a status change (e.g. an amount mismatch).
     */
    private function decide(PaymentEvent $event, string $reason): void
    {
        $event->fill([
            'processed_at' => CarbonImmutable::now(),
            'error' => Str::limit($reason, 250),
        ])->save();
    }
}
