<?php

namespace Tests\Feature\Payment;

use App\Enums\CustomerInvoiceStatus;
use App\Enums\PaymentStatus;
use App\Enums\TeamRole;
use App\Models\CustomerInvoice;
use App\Models\Team;
use App\Models\User;
use App\Support\Payment\CustomerInvoicePayment;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Feature\Domain\DomainTestCase;

/**
 * Payment links for tenant customer invoices (B-5 Lite, tugas 08 Des).
 *
 * The real `MidtransGateway` is exercised with only the provider socket faked, so
 * the Snap payload, shared-account order id, and persisted link are what would
 * reach Midtrans sandbox in production.
 */
class CustomerInvoicePaymentTest extends DomainTestCase
{
    private const SERVER_KEY = 'SB-Mid-server-test';

    private const REDIRECT_URL = 'https://app.sandbox.midtrans.com/snap/v4/redirection/snap-token-1';

    protected function setUp(): void
    {
        parent::setUp();

        CarbonImmutable::setTestNow(CarbonImmutable::create(2026, 12, 8, 10, 0, 0));
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();

        parent::tearDown();
    }

    public function test_owner_can_create_a_payment_link_for_an_open_invoice(): void
    {
        $this->configureMidtrans();
        $this->fakeSnap('snap-token-1');

        $invoice = $this->openInvoice();

        $this->actingAs($this->owner)
            ->post($this->teamRoute('customer-invoices.pay', ['customerInvoice' => $invoice->id]))
            ->assertRedirect(self::REDIRECT_URL);

        $fresh = $invoice->fresh();

        $this->assertSame('midtrans', $fresh?->provider);
        $this->assertSame('snap-token-1', $fresh?->payment_token);
        $this->assertSame(self::REDIRECT_URL, $fresh?->payment_url);
        $this->assertNull($fresh?->provider_reference);

        $orderId = sprintf('CI-%d-INV-202612-0001', $this->team->id);

        Http::assertSent(function (Request $request) use ($orderId): bool {
            $payload = $request->data();

            return $request->url() === 'https://app.sandbox.midtrans.com/snap/v1/transactions'
                && $request->hasHeader('Authorization', 'Basic '.base64_encode(self::SERVER_KEY.':'))
                && $payload['transaction_details'] === [
                    'order_id' => $orderId,
                    'gross_amount' => 2_500_000,
                ]
                && $payload['item_details'][0]['id'] === $orderId
                && $payload['item_details'][0]['price'] === 2_500_000
                && $payload['item_details'][0]['name'] === 'Jasa pembuatan website - termin 1'
                && $payload['expiry'] === ['unit' => 'days', 'duration' => 14];
        });

        $statusUrl = route('public.invoice.status', ['invoiceToken' => $invoice->public_token]);

        Http::assertSent(fn (Request $request): bool => ($request->data()['callbacks'] ?? []) === [
            'finish' => $statusUrl,
            'unfinish' => $statusUrl,
            'error' => $statusUrl,
        ]);
    }

    public function test_two_tenants_with_the_same_invoice_number_get_different_provider_order_ids(): void
    {
        $mine = $this->openInvoice();
        $otherTeam = Team::factory()->create();
        $theirs = CustomerInvoice::factory()->create([
            'team_id' => $otherTeam->id,
            'number' => 'INV-202612-0001',
        ]);

        $this->assertNotSame($mine->providerOrderId(), $theirs->providerOrderId());
        $this->assertStringStartsWith('CI-'.$this->team->id.'-', $mine->providerOrderId());
        $this->assertStringStartsWith('CI-'.$otherTeam->id.'-', $theirs->providerOrderId());
    }

    public function test_asking_for_the_link_twice_does_not_open_a_second_transaction(): void
    {
        $this->configureMidtrans();
        $this->fakeSnap('snap-token-1');

        $invoice = $this->openInvoice();

        $this->actingAs($this->owner)
            ->post($this->teamRoute('customer-invoices.pay', ['customerInvoice' => $invoice->id]))
            ->assertRedirect(self::REDIRECT_URL);

        $this->actingAs($this->owner)
            ->post($this->teamRoute('customer-invoices.pay', ['customerInvoice' => $invoice->id]))
            ->assertRedirect(self::REDIRECT_URL);

        Http::assertSentCount(1);
        $this->assertSame(self::REDIRECT_URL, $invoice->fresh()?->payment_url);
    }

    public function test_draft_paid_and_void_invoices_cannot_be_given_a_payment_link(): void
    {
        $this->configureMidtrans();
        Http::fake();

        foreach ([CustomerInvoiceStatus::Draft, CustomerInvoiceStatus::Paid, CustomerInvoiceStatus::Void] as $status) {
            $invoice = CustomerInvoice::factory()->create([
                'team_id' => $this->team->id,
                'status' => $status,
            ]);

            $this->actingAs($this->owner)
                ->post($this->teamRoute('customer-invoices.pay', ['customerInvoice' => $invoice->id]))
                ->assertRedirect();

            $this->assertNull($invoice->fresh()?->payment_url);
        }

        Http::assertNothingSent();
    }

    public function test_a_member_cannot_create_a_payment_link_but_an_admin_can(): void
    {
        $this->configureMidtrans();
        $this->fakeSnap('snap-token-1');

        $invoice = $this->openInvoice();

        $this->actingAs($this->member)
            ->post($this->teamRoute('customer-invoices.pay', ['customerInvoice' => $invoice->id]))
            ->assertForbidden();

        Http::assertNothingSent();
        $this->assertNull($invoice->fresh()?->payment_url);

        $admin = User::factory()->create();
        $this->team->members()->attach($admin, ['role' => TeamRole::Admin->value]);
        $admin->switchTeam($this->team);

        $this->actingAs($admin)
            ->post($this->teamRoute('customer-invoices.pay', ['customerInvoice' => $invoice->id]))
            ->assertRedirect(self::REDIRECT_URL);

        Http::assertSentCount(1);
    }

    public function test_the_module_requires_the_payment_gateway_entitlement(): void
    {
        $this->configureMidtrans();
        $this->usePlan('basic');
        Http::fake();

        $invoice = $this->openInvoice();

        $this->actingAs($this->owner)
            ->post($this->teamRoute('customer-invoices.pay', ['customerInvoice' => $invoice->id]))
            ->assertForbidden();

        Http::assertNothingSent();
        $this->assertNull($invoice->fresh()?->payment_url);
    }

    public function test_another_tenants_invoice_is_not_found(): void
    {
        $this->configureMidtrans();
        Http::fake();

        $otherTeam = Team::factory()->create();
        $foreign = CustomerInvoice::factory()->open()->create(['team_id' => $otherTeam->id]);

        $this->actingAs($this->owner)
            ->post($this->teamRoute('customer-invoices.pay', ['customerInvoice' => $foreign->id]))
            ->assertNotFound();

        Http::assertNothingSent();
        $this->assertNull($foreign->fresh()?->payment_url);
    }

    public function test_payment_link_is_refused_when_no_provider_is_configured(): void
    {
        config(['billing.driver' => 'none']);
        Http::fake();

        $invoice = $this->openInvoice();

        $this->actingAs($this->owner)
            ->post($this->teamRoute('customer-invoices.pay', ['customerInvoice' => $invoice->id]))
            ->assertRedirect();

        Http::assertNothingSent();
        $this->assertNull($invoice->fresh()?->payment_url);
    }

    public function test_a_missing_server_key_is_reported_as_a_toast_not_a_link(): void
    {
        $this->configureMidtrans();
        config(['billing.midtrans.server_key' => '']);
        Http::fake();

        $invoice = $this->openInvoice();

        $this->actingAs($this->owner)
            ->post($this->teamRoute('customer-invoices.pay', ['customerInvoice' => $invoice->id]))
            ->assertRedirect();

        Http::assertNothingSent();
        $this->assertNull($invoice->fresh()?->payment_url);
    }

    public function test_a_provider_refusal_stores_no_link(): void
    {
        $this->configureMidtrans();
        Http::fake(['*' => Http::response(['status_message' => 'Invalid gross_amount'], 406)]);

        $invoice = $this->openInvoice();

        $this->actingAs($this->owner)
            ->post($this->teamRoute('customer-invoices.pay', ['customerInvoice' => $invoice->id]))
            ->assertRedirect();

        $this->assertNull($invoice->fresh()?->payment_url);
        $this->assertSame(CustomerInvoiceStatus::Open, $invoice->fresh()?->status);
    }

    public function test_production_mode_points_at_the_live_snap_host(): void
    {
        $this->configureMidtrans(production: true);
        Http::fake([
            'https://app.midtrans.com/snap/v1/transactions' => Http::response([
                'token' => 'snap-token-live',
                'redirect_url' => 'https://app.midtrans.com/snap/v4/redirection/snap-token-live',
            ], 201),
        ]);

        $invoice = $this->openInvoice();

        $this->actingAs($this->owner)
            ->post($this->teamRoute('customer-invoices.pay', ['customerInvoice' => $invoice->id]))
            ->assertRedirect('https://app.midtrans.com/snap/v4/redirection/snap-token-live');

        Http::assertSent(fn (Request $request): bool => $request->url() === 'https://app.midtrans.com/snap/v1/transactions');
    }

    public function test_status_can_be_read_with_the_prefixed_provider_order_id(): void
    {
        $this->configureMidtrans();
        $invoice = $this->openInvoice();

        Http::fake([
            'https://api.sandbox.midtrans.com/v2/*/status' => Http::response([
                'transaction_status' => 'settlement',
                'transaction_id' => 'midtrans-tx-9',
            ]),
        ]);

        $result = app(CustomerInvoicePayment::class)->refresh($invoice);

        $this->assertSame(PaymentStatus::Paid, $result->status);
        $this->assertSame('midtrans-tx-9', $result->transactionId);
        $this->assertSame(CustomerInvoiceStatus::Open, $invoice->fresh()?->status, 'Reading a status must not change the invoice.');

        Http::assertSent(fn (Request $request): bool => $request->url() === 'https://api.sandbox.midtrans.com/v2/'.rawurlencode($invoice->providerOrderId()).'/status');
    }

    public function test_index_exposes_payment_link_state_and_provider_switch(): void
    {
        $this->configureMidtrans();

        $invoice = CustomerInvoice::factory()->open()->create([
            'team_id' => $this->team->id,
            'payment_url' => self::REDIRECT_URL,
            'payment_token' => 'snap-token-1',
        ]);

        $this->actingAs($this->owner)
            ->get($this->teamRoute('customer-invoices.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/customer-invoices/Index')
                ->where('paymentEnabled', true)
                ->where('invoices.0.hasPaymentLink', true)
                ->where('invoices.0.paymentUrl', self::REDIRECT_URL));
    }

    private function configureMidtrans(bool $production = false): void
    {
        config([
            'billing.driver' => 'midtrans',
            'billing.provider' => 'midtrans',
            'billing.midtrans.server_key' => self::SERVER_KEY,
            'billing.midtrans.is_production' => $production,
            'billing.midtrans.timeout' => 5,
        ]);
    }

    private function fakeSnap(string $token): void
    {
        Http::fake([
            'https://app.sandbox.midtrans.com/snap/v1/transactions' => Http::response([
                'token' => $token,
                'redirect_url' => self::REDIRECT_URL,
            ], 201),
        ]);
    }

    private function openInvoice(): CustomerInvoice
    {
        return CustomerInvoice::factory()->open()->create([
            'team_id' => $this->team->id,
            'number' => 'INV-202612-0001',
            'description' => 'Jasa pembuatan website - termin 1',
            'amount' => 2_500_000,
            'due_at' => CarbonImmutable::parse('2026-12-22'),
        ]);
    }
}
