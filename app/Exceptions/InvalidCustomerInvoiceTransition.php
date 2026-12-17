<?php

namespace App\Exceptions;

use App\Models\CustomerInvoice;
use RuntimeException;

/**
 * Thrown when a tenant asks a customer invoice to make a move its status does
 * not allow (B-5 Lite, tugas 07 Des).
 *
 * The same rule is enforced on the screen by hiding disallowed buttons, but the
 * server remains the authority: a stale tab or a direct POST must not publish,
 * settle, or void an invoice out of order.
 */
final class InvalidCustomerInvoiceTransition extends RuntimeException
{
    public static function cannotIssue(CustomerInvoice $invoice): self
    {
        return new self(sprintf(
            'Invoice [%s] cannot be issued while it is [%s].',
            $invoice->number,
            $invoice->status->value,
        ));
    }

    public static function cannotMarkPaid(CustomerInvoice $invoice): self
    {
        return new self(sprintf(
            'Invoice [%s] cannot be marked paid while it is [%s].',
            $invoice->number,
            $invoice->status->value,
        ));
    }

    public static function cannotVoid(CustomerInvoice $invoice): self
    {
        return new self(sprintf(
            'Invoice [%s] cannot be voided while it is [%s].',
            $invoice->number,
            $invoice->status->value,
        ));
    }

    public static function cannotRefund(CustomerInvoice $invoice): self
    {
        return new self(sprintf(
            'Invoice [%s] cannot be refunded while it is [%s].',
            $invoice->number,
            $invoice->status->value,
        ));
    }
}
