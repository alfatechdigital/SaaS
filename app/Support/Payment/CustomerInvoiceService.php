<?php

namespace App\Support\Payment;

use App\Enums\CustomerInvoiceStatus;
use App\Exceptions\InvalidCustomerInvoiceTransition;
use App\Models\CustomerInvoice;
use App\Models\Team;
use App\Support\TenantContext;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * The only writer of `customer_invoices` status and numbers (B-5 Lite, tugas 07 Des).
 *
 * Two rules keep tenant invoicing consistent:
 *
 * 1. **A number is issued once, per tenant, per month.** Drafts get their number
 *    on creation and keep it when issued, so a sent invoice never changes its
 *    identity.
 * 2. **Status only moves forward.** Draft -> Open -> Paid, with Void available
 *    before payment. A paid invoice is never silently voided.
 *
 * The service runs in the target tenant's context, because `customer_invoices`
 * is tenant-owned and callers may be jobs or commands without a request tenant.
 */
final class CustomerInvoiceService
{
    /**
     * Create a draft invoice with the next number for its tenant and month.
     *
     * @param  array<string, mixed>  $attributes  validated payload (customer_name, description, amount, due_at, ...)
     */
    public function create(Team $team, array $attributes): CustomerInvoice
    {
        return app(TenantContext::class)->runFor($team, function () use ($team, $attributes): CustomerInvoice {
            return DB::transaction(function () use ($team, $attributes): CustomerInvoice {
                // Serialise numbering per tenant so two simultaneous drafts never
                // read the same "last number". The unique index backs this up.
                Team::query()->whereKey($team->id)->lockForUpdate()->first();

                $now = CarbonImmutable::now();

                return CustomerInvoice::create([
                    ...$attributes,
                    'team_id' => $team->id,
                    'number' => $this->nextNumber($team, $now),
                    'status' => CustomerInvoiceStatus::Draft,
                    'currency' => 'IDR',
                    'issued_at' => null,
                    'paid_at' => null,
                    // A date input arrives as YYYY-MM-DD; store the start of that day.
                    'due_at' => CarbonImmutable::parse((string) $attributes['due_at'])->startOfDay(),
                ]);
            });
        });
    }

    /**
     * Publish a draft so it can be paid. Issuing twice is a no-op.
     *
     * @throws InvalidCustomerInvoiceTransition when the invoice is already final
     */
    public function issue(CustomerInvoice $invoice): CustomerInvoice
    {
        if ($invoice->status->isOpen()) {
            return $invoice;
        }

        if (! $invoice->status->isDraft()) {
            throw InvalidCustomerInvoiceTransition::cannotIssue($invoice);
        }

        $invoice->status = CustomerInvoiceStatus::Open;
        $invoice->issued_at = CarbonImmutable::now();
        $invoice->save();

        return $invoice;
    }

    /**
     * Settle an open invoice. Settling twice is a no-op.
     *
     * `providerReference` is the provider's transaction id when the settlement
     * came from a verified webhook; manual recording leaves it null.
     *
     * @throws InvalidCustomerInvoiceTransition when the invoice is not open
     */
    public function markPaid(
        CustomerInvoice $invoice,
        ?CarbonImmutable $paidAt = null,
        ?string $providerReference = null,
    ): CustomerInvoice {
        if ($invoice->status->isPaid()) {
            return $invoice;
        }

        if (! $invoice->status->isOpen()) {
            throw InvalidCustomerInvoiceTransition::cannotMarkPaid($invoice);
        }

        $invoice->status = CustomerInvoiceStatus::Paid;
        $invoice->paid_at = $paidAt ?? CarbonImmutable::now();

        if ($providerReference !== null) {
            $invoice->provider_reference = $providerReference;
        }

        $invoice->save();

        return $invoice;
    }

    /**
     * Record a manual refund of a paid invoice. Refunding twice is a no-op.
     *
     * The refund itself happens outside the provider (bank transfer, cash, or
     * the provider dashboard); this only records the decision on the invoice and
     * moves it to `refunded`, which is final like `paid`.
     *
     * @throws InvalidCustomerInvoiceTransition when the invoice was not paid
     */
    public function markRefunded(
        CustomerInvoice $invoice,
        string $note,
        ?int $refundedBy = null,
        ?CarbonImmutable $refundedAt = null,
    ): CustomerInvoice {
        if ($invoice->status->isRefunded()) {
            return $invoice;
        }

        if (! $invoice->status->isPaid()) {
            throw InvalidCustomerInvoiceTransition::cannotRefund($invoice);
        }

        $invoice->status = CustomerInvoiceStatus::Refunded;
        $invoice->refunded_at = $refundedAt ?? CarbonImmutable::now();
        $invoice->refund_note = $note;
        $invoice->refunded_by_id = $refundedBy;
        $invoice->save();

        return $invoice;
    }

    /**
     * Cancel an invoice that has not been paid. Voiding twice is a no-op.
     *
     * @throws InvalidCustomerInvoiceTransition when the invoice was already paid
     */
    public function void(CustomerInvoice $invoice): CustomerInvoice
    {
        if ($invoice->status === CustomerInvoiceStatus::Void) {
            return $invoice;
        }

        if ($invoice->status->isPaid()) {
            throw InvalidCustomerInvoiceTransition::cannotVoid($invoice);
        }

        $invoice->status = CustomerInvoiceStatus::Void;
        $invoice->save();

        return $invoice;
    }

    /**
     * The next number for the tenant and month, e.g. INV-202612-0001.
     *
     * The suffix is parsed rather than sorted as a string so the sequence keeps
     * counting past 9999 instead of lexicographic order picking the wrong maximum.
     */
    private function nextNumber(Team $team, CarbonImmutable $now): string
    {
        $prefix = sprintf('INV-%s-', $now->format('Ym'));

        $last = CustomerInvoice::query()
            ->where('number', 'like', $prefix.'%')
            ->pluck('number')
            ->map(static fn (mixed $number): int => (int) substr((string) $number, strlen($prefix)))
            ->max() ?? 0;

        return $prefix.sprintf('%04d', $last + 1);
    }
}
