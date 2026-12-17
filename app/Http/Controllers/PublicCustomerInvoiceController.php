<?php

namespace App\Http\Controllers;

use App\Exceptions\CustomerInvoiceNotPayable;
use App\Exceptions\PaymentGatewayError;
use App\Models\CompanyProfile;
use App\Models\CustomerInvoice;
use App\Models\Team;
use App\Support\CurrentTeam;
use App\Support\Payment\CustomerInvoicePayment;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

/**
 * Public, unauthenticated payment page for a tenant customer invoice (B-5 Lite,
 * tugas 10 Des).
 *
 * The URL carries an opaque `public_token`, never the sequential id or invoice
 * number, so a customer cannot guess a neighbouring invoice. Drafts are not public
 * at all. Creating a payment link uses the same `CustomerInvoicePayment` service
 * as the tenant dashboard, so the same idempotency and provider rules apply.
 */
final class PublicCustomerInvoiceController extends Controller
{
    /**
     * Show the payment page for a published customer invoice.
     */
    public function show(string $invoiceToken): Response
    {
        [$invoice, $team] = $this->resolve($invoiceToken);

        return Inertia::render('public/invoice', [
            'invoice' => $this->invoicePayload($invoice, $this->paymentEnabled()),
            'tenant' => $this->tenantPayload($team),
            'urls' => $this->urls($invoice),
        ]);
    }

    /**
     * Show the payment status page (refreshable while a payment is in progress).
     */
    public function status(string $invoiceToken): Response
    {
        [$invoice, $team] = $this->resolve($invoiceToken);

        return Inertia::render('public/invoice-status', [
            'invoice' => $this->invoicePayload($invoice, $this->paymentEnabled()),
            'tenant' => $this->tenantPayload($team),
            'urls' => $this->urls($invoice),
        ]);
    }

    /**
     * Show the receipt for a paid invoice.
     */
    public function receipt(string $invoiceToken): Response|RedirectResponse
    {
        [$invoice, $team] = $this->resolve($invoiceToken);

        if (! $invoice->status->isPaid()) {
            return to_route('public.invoice.status', ['invoiceToken' => $invoiceToken]);
        }

        return Inertia::render('public/invoice-receipt', [
            'invoice' => $this->invoicePayload($invoice, false),
            'tenant' => $this->tenantPayload($team),
            'urls' => $this->urls($invoice),
        ]);
    }

    /**
     * Create (or reuse) the provider payment link and send the customer to Snap.
     */
    public function pay(string $invoiceToken): RedirectResponse|SymfonyResponse
    {
        [$invoice] = $this->resolve($invoiceToken);

        if (! $invoice->isOpen()) {
            return to_route('public.invoice.status', ['invoiceToken' => $invoiceToken]);
        }

        try {
            $payable = app(CustomerInvoicePayment::class)->start($invoice);
        } catch (CustomerInvoiceNotPayable) {
            return to_route('public.invoice.status', ['invoiceToken' => $invoiceToken]);
        } catch (PaymentGatewayError $exception) {
            Log::error('Gagal membuat link pembayaran invoice pelanggan.', [
                'invoice' => $invoice->number,
                'error' => $exception->getMessage(),
            ]);

            Inertia::flash('toast', [
                'type' => 'error',
                'message' => __('Link pembayaran belum dapat dibuat. Silakan coba beberapa saat lagi.'),
            ]);

            return back();
        }

        return Inertia::location((string) $payable->payment_url);
    }

    /**
     * Resolve a published invoice from its opaque token and activate its tenant.
     *
     * @return array{0: CustomerInvoice, 1: Team}
     */
    private function resolve(string $invoiceToken): array
    {
        $invoice = CustomerInvoice::query()
            // The public request has no tenant context; the opaque token is the
            // only selector, and the owning team is activated right below.
            ->withoutTeamScope()
            ->where('public_token', $invoiceToken)
            ->first();

        abort_unless($invoice instanceof CustomerInvoice, 404);
        abort_if($invoice->status->isDraft(), 404);

        $team = Team::query()->find($invoice->team_id);

        abort_unless($team instanceof Team, 404);

        CurrentTeam::activate($team);

        return [$invoice, $team];
    }

    private function paymentEnabled(): bool
    {
        return (string) config('billing.driver') !== 'none';
    }

    /**
     * Public projection of the invoice: no internal notes, ids, or provider tokens.
     *
     * @return array<string, mixed>
     */
    private function invoicePayload(CustomerInvoice $invoice, bool $paymentEnabled): array
    {
        return [
            'number' => $invoice->number,
            'status' => $invoice->status->value,
            'statusLabel' => $invoice->status->label(),
            'customerName' => $invoice->customer_name,
            'description' => $invoice->description,
            'amount' => $invoice->amount,
            'currency' => $invoice->currency,
            'issuedAt' => $invoice->issued_at?->toISOString(),
            'dueAt' => $invoice->due_at->toISOString(),
            'paidAt' => $invoice->paid_at?->toISOString(),
            'refundedAt' => $invoice->refunded_at?->toISOString(),
            'isOverdue' => $invoice->isOverdue(CarbonImmutable::now()),
            'hasPaymentLink' => $invoice->hasPaymentLink(),
            'canPay' => $invoice->isOpen() && $paymentEnabled,
            'transactionReference' => $invoice->provider_reference,
        ];
    }

    /**
     * The issuer's public identity, taken from the company profile when present.
     *
     * @return array{name: string, email: string|null, phone: string|null, address: string|null, websiteUrl: string|null}
     */
    private function tenantPayload(Team $team): array
    {
        $profile = CompanyProfile::query()->first();

        $name = $profile?->company_name;

        return [
            'name' => is_string($name) && $name !== '' ? $name : $team->name,
            'email' => $profile?->email,
            'phone' => $profile?->phone,
            'address' => $profile?->address,
            'websiteUrl' => $team->isPublicPageVisible()
                ? route('public.company-profile', ['team' => $team->slug])
                : null,
        ];
    }

    /**
     * @return array{show: string, status: string, receipt: string, pay: string}
     */
    private function urls(CustomerInvoice $invoice): array
    {
        $token = $invoice->public_token;

        return [
            'show' => route('public.invoice.show', ['invoiceToken' => $token]),
            'status' => route('public.invoice.status', ['invoiceToken' => $token]),
            'receipt' => route('public.invoice.receipt', ['invoiceToken' => $token]),
            'pay' => route('public.invoice.pay', ['invoiceToken' => $token]),
        ];
    }
}
