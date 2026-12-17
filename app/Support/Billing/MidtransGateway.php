<?php

namespace App\Support\Billing;

use App\Contracts\CustomerInvoicePaymentGateway;
use App\Contracts\PaymentGateway;
use App\Data\PaymentStatusResult;
use App\Data\PaymentTransaction;
use App\Exceptions\PaymentGatewayError;
use App\Models\CustomerInvoice;
use App\Models\Invoice;
use App\Models\Team;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * Midtrans, as the subscription billing provider (D-05).
 *
 * Midtrans is **not** a subscription engine: it creates one payable transaction per
 * order and reports what happened to it. Everything about periods, dunning, and
 * status lives in `subscriptions`/`invoices`; this driver only translates.
 *
 * The invoice number is used as the Midtrans `order_id`, which is what makes a
 * repeated `createTransaction` for the same invoice detectable by the provider
 * instead of charging twice.
 *
 * Sandbox is the default. Production requires both MIDTRANS_IS_PRODUCTION=true and
 * a live server key — a misconfigured environment fails loudly instead of charging
 * the wrong account.
 *
 * The same driver also serves invoices a tenant issues to its own customers
 * (B-5 Lite): the order id is prefixed with the team id so the shared merchant
 * account never collides, and the link expires with the invoice due date.
 *
 * @see \docs\implementation\phase-05-fitur-masa-depan.md B-2.4, B-5 Lite
 */
final class MidtransGateway implements CustomerInvoicePaymentGateway, PaymentGateway
{
    /**
     * Snap lives on `app.*`; the status/transaction API lives on `api.*`. They are
     * different hosts, and mixing them up fails with a 404 the provider calls
     * "unexpected", not with a hint about the host.
     */
    private const SNAP_SANDBOX_URL = 'https://app.sandbox.midtrans.com';

    private const SNAP_PRODUCTION_URL = 'https://app.midtrans.com';

    private const API_SANDBOX_URL = 'https://api.sandbox.midtrans.com';

    private const API_PRODUCTION_URL = 'https://api.midtrans.com';

    public function createTransaction(Invoice|CustomerInvoice $invoice): PaymentTransaction
    {
        $orderId = $invoice instanceof CustomerInvoice
            ? $invoice->providerOrderId()
            : $invoice->number;

        $payload = [
            'transaction_details' => [
                'order_id' => $orderId,
                'gross_amount' => $invoice->amount,
            ],
            'item_details' => [[
                'id' => $orderId,
                'price' => $invoice->amount,
                'quantity' => 1,
                'name' => $invoice instanceof CustomerInvoice
                    ? mb_substr($invoice->description, 0, 50)
                    : 'Langganan '.$invoice->billing_interval->label(),
            ]],
            // Subscription links close at the end of the grace period so an
            // abandoned link cannot be paid after the tenant expired. A customer
            // invoice link stays open until its due date instead.
            'expiry' => [
                'unit' => 'days',
                'duration' => $invoice instanceof CustomerInvoice
                    ? $invoice->paymentExpiryDays()
                    : (int) config('billing.grace_days'),
            ],
        ];

        // Without callbacks Midtrans sends the payer to its documentation
        // default (example.com) after a successful payment. Send them back to
        // the page that owns the invoice instead.
        $callbacks = $this->callbacksFor($invoice);

        if ($callbacks !== []) {
            $payload['callbacks'] = $callbacks;
        }

        $response = $this->client()->post($this->snapBaseUrl().'/snap/v1/transactions', $payload);

        if ($response->failed()) {
            throw PaymentGatewayError::requestFailed('Midtrans', $this->describe($response));
        }

        $token = $response->json('token');
        $redirectUrl = $response->json('redirect_url');

        if (! is_string($token) || $token === '' || ! is_string($redirectUrl) || $redirectUrl === '') {
            throw PaymentGatewayError::unexpectedResponse('Midtrans', 'token and redirect_url are missing.');
        }

        return new PaymentTransaction($orderId, $token, $redirectUrl);
    }

    public function fetchStatus(string $orderId): PaymentStatusResult
    {
        $response = $this->client()->get($this->apiBaseUrl().'/v2/'.rawurlencode($orderId).'/status');

        if ($response->failed()) {
            throw PaymentGatewayError::requestFailed('Midtrans', $this->describe($response));
        }

        $transactionStatus = $response->json('transaction_status');

        if (! is_string($transactionStatus) || $transactionStatus === '') {
            throw PaymentGatewayError::unexpectedResponse('Midtrans', 'transaction_status is missing.');
        }

        $transactionId = $response->json('transaction_id');

        return new PaymentStatusResult(
            MidtransStatusMap::toPaymentStatus($transactionStatus, $response->json('fraud_status')),
            is_string($transactionId) && $transactionId !== '' ? $transactionId : null,
        );
    }

    /**
     * Where Snap returns the payer after finish, unfinish, or error.
     *
     * @return array{finish: string, unfinish: string, error: string}|array{}
     */
    private function callbacksFor(Invoice|CustomerInvoice $invoice): array
    {
        if ($invoice instanceof CustomerInvoice) {
            $token = $invoice->public_token;

            if (! is_string($token) || $token === '') {
                return [];
            }

            $url = route('public.invoice.status', ['invoiceToken' => $token]);

            return ['finish' => $url, 'unfinish' => $url, 'error' => $url];
        }

        $slug = Team::query()->whereKey($invoice->team_id)->value('slug');

        if (! is_string($slug) || $slug === '') {
            return [];
        }

        $url = route('billing.show', ['current_team' => $slug]);

        return ['finish' => $url, 'unfinish' => $url, 'error' => $url];
    }

    private function client(): PendingRequest
    {
        return Http::withBasicAuth($this->serverKey(), '')
            ->acceptJson()
            ->asJson()
            ->timeout((int) config('billing.midtrans.timeout', 15));
    }

    private function snapBaseUrl(): string
    {
        return config('billing.midtrans.is_production') === true
            ? self::SNAP_PRODUCTION_URL
            : self::SNAP_SANDBOX_URL;
    }

    private function apiBaseUrl(): string
    {
        return config('billing.midtrans.is_production') === true
            ? self::API_PRODUCTION_URL
            : self::API_SANDBOX_URL;
    }

    private function serverKey(): string
    {
        $key = config('billing.midtrans.server_key');

        if (! is_string($key) || $key === '') {
            throw PaymentGatewayError::missingServerKey();
        }

        return $key;
    }

    /**
     * A short, secret-free description for the exception message.
     */
    private function describe(Response $response): string
    {
        $message = $response->json('status_message');

        if (is_string($message) && $message !== '') {
            return sprintf('%s (HTTP %d)', $message, $response->status());
        }

        return sprintf('HTTP %d', $response->status());
    }
}
