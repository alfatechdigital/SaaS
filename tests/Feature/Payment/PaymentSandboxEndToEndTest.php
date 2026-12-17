<?php

namespace Tests\Feature\Payment;

use App\Enums\CustomerInvoiceStatus;
use App\Models\CustomerInvoice;
use App\Models\Team;
use App\Models\User;
use App\Notifications\Payment\CustomerInvoiceReminder as CustomerInvoiceReminderNotification;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Feature\Domain\TenantIsolationTestCase;

/**
 * End-to-end Payment Lite against the sandbox-driver shape (B-5 Lite, tugas 15 Des).
 *
 * Drives the real HTTP surface: the tenant dashboard routes that create, issue,
 * and start payment, the public payment/status/receipt pages, the signed
 * Midtrans webhook, and manual refunds. The real `MidtransGateway` runs; only the
 * provider socket is faked, so host, Basic auth, payload and order id are what
 * would reach Midtrans sandbox.
 *
 * Scenarios from the schedule: paid success, failed, expired, refund, plus
 * tenant isolation on every invoice surface.
 */
class PaymentSandboxEndToEndTest extends TenantIsolationTestCase
{
    private const SERVER_KEY = 'SB-Mid-server-e2e';

    private const SNAP_REDIRECT = 'https://app.sandbox.midtrans.com/snap/v4/redirection/e2e-ci-token';

    protected function setUp(): void
    {
        parent::setUp();

        CarbonImmutable::setTestNow(CarbonImmutable::create(2026, 12, 15, 10, 0));

        config([
            'billing.driver' => 'midtrans',
            'billing.provider' => 'midtrans',
            'billing.midtrans.server_key' => self::SERVER_KEY,
            'billing.midtrans.is_production' => false,
            'billing.midtrans.timeout' => 5,
        ]);

        Notification::fake();
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();

        parent::tearDown();
    }

    public function test_a_customer_invoice_is_paid_from_draft_to_a_public_receipt(): void
    {
        $this->fakeSnap();

        $invoice = $this->createAndIssue($this->team, $this->owner, [
            'due_at' => '2026-12-20',
            'amount' => 2_500_000,
            'customer_email' => 'pelanggan@example.test',
        ]);

        $this->actingAs($this->owner)
            ->post($this->teamRoute('customer-invoices.pay', ['customerInvoice' => $invoice->id]))
            ->assertRedirect(self::SNAP_REDIRECT);

        $this->assertSame(1, $this->midtransRequests());

        $linked = $this->fresh($invoice);
        $this->assertSame('midtrans', $linked->provider);
        $this->assertSame(self::SNAP_REDIRECT, $linked->payment_url);

        // The public page works without login and can start the same payment.
        $this->get(route('public.invoice.show', ['invoiceToken' => $linked->public_token]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('public/invoice')
                ->where('invoice.status', 'open')
                ->where('invoice.canPay', true));

        $this->post(route('public.invoice.pay', ['invoiceToken' => $linked->public_token]))
            ->assertRedirect(self::SNAP_REDIRECT);

        $this->assertSame(1, $this->midtransRequests(), 'The public pay button must reuse the existing Snap link.');

        $this->webhook($linked, 'settlement', 'e2e-ci-tx-1')->assertOk();

        $settled = $this->fresh($invoice);
        $this->assertSame(CustomerInvoiceStatus::Paid, $settled->status);
        $this->assertSame('e2e-ci-tx-1', $settled->provider_reference);
        $this->assertNotNull($settled->paid_at);

        $this->get(route('public.invoice.receipt', ['invoiceToken' => $settled->public_token]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('public/invoice-receipt')
                ->where('invoice.status', 'paid')
                ->where('invoice.transactionReference', 'e2e-ci-tx-1')
                ->where('invoice.canPay', false));

        $this->get(route('public.invoice.status', ['invoiceToken' => $settled->public_token]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('public/invoice-status')
                ->where('invoice.status', 'paid'));
    }

    public function test_a_denied_payment_voids_the_invoice_and_cannot_be_reopened(): void
    {
        $this->fakeSnap();

        $invoice = $this->createAndIssue($this->team, $this->owner);
        $this->startPayment($invoice);
        $linked = $this->fresh($invoice);
        $this->assertSame(1, $this->midtransRequests());

        $this->webhook($linked, 'deny', 'e2e-ci-tx-denied')->assertOk();

        $voided = $this->fresh($invoice);
        $this->assertSame(CustomerInvoiceStatus::Void, $voided->status);

        // A dead link is not reopened from either surface.
        $this->post(route('public.invoice.pay', ['invoiceToken' => $voided->public_token]))
            ->assertRedirect(route('public.invoice.status', ['invoiceToken' => $voided->public_token]));

        $this->actingAs($this->owner)
            ->post($this->teamRoute('customer-invoices.pay', ['customerInvoice' => $voided->id]))
            ->assertRedirect();

        $this->assertSame(1, $this->midtransRequests());

        $this->get(route('public.invoice.show', ['invoiceToken' => $voided->public_token]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('public/invoice')
                ->where('invoice.status', 'void')
                ->where('invoice.canPay', false));

        // Manual "mark paid" is refused for a voided invoice.
        $this->actingAs($this->owner)
            ->post($this->teamRoute('customer-invoices.mark-paid', ['customerInvoice' => $voided->id]))
            ->assertRedirect();

        $this->assertSame(CustomerInvoiceStatus::Void, $this->fresh($invoice)->status);
    }

    public function test_an_expired_transaction_voids_the_invoice(): void
    {
        $this->fakeSnap();

        $invoice = $this->createAndIssue($this->team, $this->owner, ['due_at' => '2026-12-18']);
        $this->startPayment($invoice);
        $linked = $this->fresh($invoice);

        $this->webhook($linked, 'expire', 'e2e-ci-tx-expired')->assertOk();

        $expired = $this->fresh($invoice);
        $this->assertSame(CustomerInvoiceStatus::Void, $expired->status);
        $this->assertNull($expired->paid_at);

        $this->get(route('public.invoice.status', ['invoiceToken' => $expired->public_token]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('public/invoice-status')
                ->where('invoice.status', 'void')
                ->where('invoice.canPay', false));
    }

    public function test_a_paid_invoice_is_refunded_manually_and_public_pages_follow(): void
    {
        $this->fakeSnap();

        $invoice = $this->createAndIssue($this->team, $this->owner);
        $this->startPayment($invoice);
        $linked = $this->fresh($invoice);

        $this->webhook($linked, 'settlement', 'e2e-ci-tx-1')->assertOk();
        $this->assertSame(CustomerInvoiceStatus::Paid, $this->fresh($invoice)->status);

        $this->actingAs($this->owner)
            ->post($this->teamRoute('customer-invoices.refund', ['customerInvoice' => $invoice->id]), [
                'reason' => 'Dikembalikan via transfer BCA tanggal 15 Des.',
            ])
            ->assertRedirect();

        $refunded = $this->fresh($invoice);
        $this->assertSame(CustomerInvoiceStatus::Refunded, $refunded->status);
        $this->assertSame('Dikembalikan via transfer BCA tanggal 15 Des.', $refunded->refund_note);
        $this->assertSame($this->owner->id, $refunded->refunded_by_id);

        $this->get(route('public.invoice.status', ['invoiceToken' => $refunded->public_token]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('public/invoice-status')
                ->where('invoice.status', 'refunded')
                ->where('invoice.canPay', false));

        $this->get(route('public.invoice.receipt', ['invoiceToken' => $refunded->public_token]))
            ->assertRedirect(route('public.invoice.status', ['invoiceToken' => $refunded->public_token]));

        // A late expiry notification must not touch an invoice that was already refunded.
        $this->webhook($refunded, 'expire', 'e2e-ci-tx-late')
            ->assertOk();

        $this->assertSame(CustomerInvoiceStatus::Refunded, $this->fresh($invoice)->status);
    }

    public function test_reminders_stop_once_the_invoice_is_paid_by_the_webhook(): void
    {
        $this->fakeSnap();

        $invoice = $this->createAndIssue($this->team, $this->owner, [
            'due_at' => '2026-12-18',
            'customer_email' => 'pelanggan@example.test',
        ]);
        $this->startPayment($invoice);

        $this->artisan('customer-invoices:remind')->assertSuccessful();
        Notification::assertSentOnDemandTimes(CustomerInvoiceReminderNotification::class, 1);

        $this->webhook($this->fresh($invoice), 'settlement', 'e2e-ci-tx-1')->assertOk();

        CarbonImmutable::setTestNow(CarbonImmutable::create(2026, 12, 18, 10, 0));
        $this->artisan('customer-invoices:remind')->assertSuccessful();

        Notification::assertSentOnDemandTimes(CustomerInvoiceReminderNotification::class, 1);
        $this->assertSame(1, $this->fresh($invoice)->reminders_sent);
    }

    public function test_invoices_are_isolated_between_tenants_across_every_surface(): void
    {
        $this->fakeSnap();

        $mine = $this->createAndIssue($this->team, $this->owner, ['customer_name' => 'Pelanggan Saya']);
        $theirs = $this->createAndIssue($this->otherTeam, $this->otherOwner, ['customer_name' => 'Pelanggan Lain']);

        // Both tenants get their own numbering sequence and their own opaque token.
        $this->assertSame('INV-202612-0001', $mine->number);
        $this->assertSame('INV-202612-0001', $theirs->number);
        $this->assertNotSame($mine->public_token, $theirs->public_token);

        // Index only shows the active tenant's invoices.
        $this->actingAs($this->owner)
            ->get($this->teamRoute('customer-invoices.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/customer-invoices/Index')
                ->has('invoices', 1)
                ->where('invoices.0.id', $mine->id)
                ->where('invoices.0.customerName', 'Pelanggan Saya'));

        // Cross-tenant writes through every tenant route return 404.
        $foreignRoutes = [
            ['put', 'customer-invoices.update', $this->payload(['customer_name' => 'Diubah'])],
            ['delete', 'customer-invoices.destroy', []],
            ['post', 'customer-invoices.issue', []],
            ['post', 'customer-invoices.pay', []],
            ['post', 'customer-invoices.mark-paid', []],
            ['post', 'customer-invoices.cancel', []],
            ['post', 'customer-invoices.refund', ['reason' => 'Coba.']],
        ];

        foreach ($foreignRoutes as [$method, $name, $body]) {
            $this->actingAs($this->owner)
                ->{$method}($this->teamRoute($name, ['customerInvoice' => $theirs->id]), $body)
                ->assertNotFound();
        }

        $this->assertSame(CustomerInvoiceStatus::Open, $this->fresh($theirs)->status);
        $this->assertSame('Pelanggan Lain', $this->fresh($theirs)->customer_name);
        $this->assertSame(0, $this->midtransRequests());

        // Public pages are addressed by token and show only their own invoice.
        $this->get(route('public.invoice.show', ['invoiceToken' => $mine->public_token]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('public/invoice')
                ->where('invoice.customerName', 'Pelanggan Saya'));

        $this->get(route('public.invoice.show', ['invoiceToken' => $theirs->public_token]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('public/invoice')
                ->where('invoice.customerName', 'Pelanggan Lain'));

        // A webhook for one tenant's order settles exactly that tenant's invoice.
        $this->webhook($this->fresh($mine), 'settlement', 'e2e-ci-tx-mine')->assertOk();

        $this->assertSame(CustomerInvoiceStatus::Paid, $this->fresh($mine)->status);
        $this->assertSame(CustomerInvoiceStatus::Open, $this->fresh($theirs)->status);
        $this->assertNull($this->fresh($theirs)->paid_at);
    }

    /**
     * Create a draft through the dashboard route and publish it.
     *
     * @param  array<string, mixed>  $overrides
     */
    private function createAndIssue(Team $team, User $owner, array $overrides = []): CustomerInvoice
    {
        $this->actingAs($owner)
            ->post(route('customer-invoices.store', ['current_team' => $team->slug]), $this->payload($overrides))
            ->assertRedirect();

        $invoice = CustomerInvoice::query()
            ->withoutTeamScope()
            ->where('team_id', $team->id)
            ->latest('id')
            ->sole();

        $this->actingAs($owner)
            ->post(route('customer-invoices.issue', ['current_team' => $team->slug, 'customerInvoice' => $invoice->id]))
            ->assertRedirect();

        return $this->fresh($invoice);
    }

    private function startPayment(CustomerInvoice $invoice): void
    {
        $this->actingAs($this->owner)
            ->post($this->teamRoute('customer-invoices.pay', ['customerInvoice' => $invoice->id]))
            ->assertRedirect(self::SNAP_REDIRECT);
    }

    private function fakeSnap(): void
    {
        Http::fake([
            'https://app.sandbox.midtrans.com/snap/v1/transactions' => Http::response([
                'token' => 'e2e-ci-token',
                'redirect_url' => self::SNAP_REDIRECT,
            ], 201),
        ]);
    }

    /**
     * Count only provider calls, ignoring the Inertia SSR sidecar requests.
     */
    private function midtransRequests(): int
    {
        return Http::recorded(
            static fn ($request): bool => str_contains($request->url(), 'midtrans.com'),
        )->count();
    }

    /**
     * Deliver a signed Midtrans notification for a customer invoice.
     */
    private function webhook(CustomerInvoice $invoice, string $transactionStatus, string $transactionId): TestResponse
    {
        $payload = [
            'order_id' => $invoice->providerOrderId(),
            'status_code' => '200',
            'gross_amount' => number_format($invoice->amount, 2, '.', ''),
            'transaction_status' => $transactionStatus,
            'transaction_id' => $transactionId,
            'fraud_status' => 'accept',
            'payment_type' => 'qris',
        ];

        $payload['signature_key'] = hash(
            'sha512',
            $payload['order_id'].$payload['status_code'].$payload['gross_amount'].self::SERVER_KEY,
        );

        return $this->postJson('/webhooks/midtrans', $payload);
    }

    private function fresh(CustomerInvoice $invoice): CustomerInvoice
    {
        return CustomerInvoice::query()->withoutTeamScope()->whereKey($invoice->id)->sole();
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return [
            'customer_name' => 'PT Pelanggan',
            'customer_email' => 'pelanggan@example.test',
            'customer_phone' => '0812-0000-0000',
            'description' => 'Jasa pembuatan website - termin 1',
            'amount' => 2_500_000,
            'due_at' => '2026-12-22',
            'notes' => 'Transfer ke rekening BCA',
            ...$overrides,
        ];
    }
}
