<?php

namespace App\Support\Payment;

use App\Contracts\CustomerInvoicePaymentGateway;
use App\Data\PaymentStatusResult;
use App\Exceptions\CustomerInvoiceNotPayable;
use App\Exceptions\PaymentGatewayError;
use App\Models\CustomerInvoice;

/**
 * The tenant-facing side of paying a customer invoice (B-5 Lite, tugas 08 Des).
 *
 * Two guarantees this class exists for:
 *
 * 1. **One transaction per invoice.** The payment link is created once and stored
 *    on the invoice; asking again returns the same link instead of asking Midtrans
 *    to open a second transaction for the same invoice.
 * 2. **Only an issued, unpaid invoice can be paid.** Drafts have not been sent,
 *    paid invoices are settled, and voided ones no longer describe a debt.
 *
 * Reading the status does not change anything: applying it belongs to the
 * verified webhook (tugas 09 Des).
 */
final class CustomerInvoicePayment
{
    public function __construct(private readonly CustomerInvoicePaymentGateway $gateway) {}

    /**
     * Create (or return) the payment link for the customer invoice.
     *
     * @throws CustomerInvoiceNotPayable when the invoice is not open
     * @throws PaymentGatewayError when the provider refuses
     */
    public function start(CustomerInvoice $invoice): CustomerInvoice
    {
        if (! $invoice->isOpen()) {
            throw CustomerInvoiceNotPayable::for($invoice);
        }

        if ($invoice->hasPaymentLink()) {
            return $invoice;
        }

        $transaction = $this->gateway->createTransaction($invoice);

        $invoice->provider = (string) config('billing.provider', 'midtrans');
        $invoice->payment_token = $transaction->token;
        $invoice->payment_url = $transaction->redirectUrl;
        $invoice->save();

        return $invoice;
    }

    /**
     * Ask the provider what happened to the invoice's transaction.
     *
     * @throws PaymentGatewayError when the provider cannot answer
     */
    public function refresh(CustomerInvoice $invoice): PaymentStatusResult
    {
        return $this->gateway->fetchStatus($invoice->providerOrderId());
    }
}
