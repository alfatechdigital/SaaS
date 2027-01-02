<?php

namespace App\Enums;

/**
 * Lifecycle of an invoice a tenant issues to its own customer (B-5 Lite).
 *
 * A draft is an invoice that has not been sent yet: it can still be edited or
 * deleted. Issuing it moves it to `open`, where it waits for payment and becomes
 * read-only. `paid` and `void` are final. Overdue is a matter of time, not a
 * status, just like the subscription invoice.
 */
enum CustomerInvoiceStatus: string
{
    case Draft = 'draft';
    case Open = 'open';
    case Paid = 'paid';
    case Void = 'void';
    case Refunded = 'refunded';

    public function label(): string
    {
        return match ($this) {
            self::Draft => __('Draft'),
            self::Open => __('Unpaid'),
            self::Paid => __('Paid'),
            self::Void => __('Cancelled'),
            self::Refunded => __('Refunded'),
        };
    }

    /**
     * Whether the invoice has not been issued yet.
     */
    public function isDraft(): bool
    {
        return $this === self::Draft;
    }

    /**
     * Whether the invoice is issued and still waiting for payment.
     */
    public function isOpen(): bool
    {
        return $this === self::Open;
    }

    /**
     * Whether the invoice was settled.
     */
    public function isPaid(): bool
    {
        return $this === self::Paid;
    }

    /**
     * Whether the money was returned to the customer.
     */
    public function isRefunded(): bool
    {
        return $this === self::Refunded;
    }

    /**
     * Whether nothing can change anymore: a paid, voided, or refunded invoice is
     * history.
     */
    public function isFinal(): bool
    {
        return $this === self::Paid || $this === self::Void || $this === self::Refunded;
    }
}
