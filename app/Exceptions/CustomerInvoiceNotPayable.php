<?php

namespace App\Exceptions;

use App\Models\CustomerInvoice;
use RuntimeException;

/**
 * Thrown when a tenant asks for a payment link for an invoice that cannot be paid.
 *
 * Only an issued (`open`) invoice can be paid. A draft has not been sent, a paid
 * invoice is settled, and a voided one no longer describes a debt; all three are
 * refused before the provider is called, so no stray transaction is created.
 */
final class CustomerInvoiceNotPayable extends RuntimeException
{
    public static function for(CustomerInvoice $invoice): self
    {
        return new self(sprintf(
            'Customer invoice [%s] cannot be paid while it is [%s].',
            $invoice->number,
            $invoice->status->value,
        ));
    }
}
