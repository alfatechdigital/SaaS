<?php

namespace App\Contracts;

use App\Data\PaymentStatusResult;
use App\Data\PaymentTransaction;
use App\Exceptions\PaymentGatewayError;
use App\Models\CustomerInvoice;
use App\Models\Invoice;

/**
 * Payment gateway for invoices a tenant issues to its own customers (B-5 Lite).
 *
 * Separate from {@see PaymentGateway}, which is typed to the platform's
 * subscription {@see Invoice}. Keeping the contracts apart is what
 * stops a customer invoice from ever being treated as a subscription bill.
 *
 * Creating a transaction is idempotent at our level: the provider order id is
 * derived from the invoice ({@see CustomerInvoice::providerOrderId()}), and the
 * resulting link is stored so a repeated request returns the same link instead
 * of charging twice.
 */
interface CustomerInvoicePaymentGateway
{
    /**
     * Ask the provider to create a payable transaction for a customer invoice.
     *
     * @throws PaymentGatewayError when not configured or refused
     */
    public function createTransaction(CustomerInvoice $invoice): PaymentTransaction;

    /**
     * Ask the provider what happened to the transaction with this order id.
     *
     * @throws PaymentGatewayError when the provider cannot answer
     */
    public function fetchStatus(string $orderId): PaymentStatusResult;
}
