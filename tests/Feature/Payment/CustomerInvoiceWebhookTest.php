<?php

namespace Tests\Feature\Payment;

use App\Enums\CustomerInvoiceStatus;
use App\Models\CustomerInvoice;
use App\Models\PaymentEvent;
use App\Models\Team;
use App\Support\TenantContext;
use Closure;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Midtrans webhook for tenant customer invoices (B-5 Lite, tugas 09 Des).
 *
 * Shares the verified `/webhooks/midtrans` endpoint with subscription billing but
 * resolves the invoice from the `CI-{team_id}-{number}` order id. The assertions
 * below cover the delivery guarantees the schedule asks for: signature check,
 * idempotency, amount guard, status synchronisation and expiry handling.
 */
class CustomerInvoiceWebhookTest extends TestCase
{
    use RefreshDatabase;

    private const SERVER_KEY = 'SB-Mid-server-test';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'billing.driver' => 'midtrans',
            'billing.provider' => 'midtrans',
            'billing.midtrans.server_key' => self::SERVER_KEY,
        ]);
    }

    public function test_a_settlement_settles_the_customer_invoice(): void
    {
        [$invoice, $team] = $this->openInvoice();

        $this->postJson('/webhooks/midtrans', $this->payload($invoice))->assertOk();

        $settled = $this->forTeam($team, fn (): CustomerInvoice => CustomerInvoice::query()->whereKey($invoice->id)->sole());
        $event = PaymentEvent::query()->sole();

        $this->assertSame(CustomerInvoiceStatus::Paid, $settled->status);
        $this->assertSame('midtrans-tx-1', $settled->provider_reference);
        $this->assertNotNull($settled->paid_at);
        $this->assertTrue($event->isProcessed());
        $this->assertNull($event->error);
    }

    public function test_a_duplicate_delivery_changes_nothing(): void
    {
        [$invoice, $team] = $this->openInvoice();
        $payload = $this->payload($invoice);

        $this->postJson('/webhooks/midtrans', $payload)->assertOk();

        $paidAt = $this->forTeam($team, fn () => CustomerInvoice::query()->whereKey($invoice->id)->sole()->paid_at);

        $this->postJson('/webhooks/midtrans', $payload)->assertOk();

        $afterDuplicate = $this->forTeam($team, fn (): CustomerInvoice => CustomerInvoice::query()->whereKey($invoice->id)->sole());

        $this->assertSame(1, PaymentEvent::query()->count());
        $this->assertTrue($paidAt->equalTo($afterDuplicate->paid_at));
        $this->assertSame('midtrans-tx-1', $afterDuplicate->provider_reference);
    }

    public function test_a_second_settlement_with_another_transaction_id_keeps_the_first_payment(): void
    {
        [$invoice, $team] = $this->openInvoice();

        $this->postJson('/webhooks/midtrans', $this->payload($invoice))->assertOk();

        $paidAt = $this->forTeam($team, fn () => CustomerInvoice::query()->whereKey($invoice->id)->sole()->paid_at);

        $this->postJson('/webhooks/midtrans', $this->payload($invoice, [
            'transaction_id' => 'midtrans-tx-2',
        ]))->assertOk();

        $after = $this->forTeam($team, fn (): CustomerInvoice => CustomerInvoice::query()->whereKey($invoice->id)->sole());

        $this->assertTrue($paidAt->equalTo($after->paid_at));
        $this->assertSame('midtrans-tx-1', $after->provider_reference);
        $this->assertSame(2, PaymentEvent::query()->count());
    }

    public function test_an_expired_transaction_voids_the_customer_invoice(): void
    {
        [$invoice, $team] = $this->openInvoice();

        $this->postJson('/webhooks/midtrans', $this->payload($invoice, [
            'transaction_status' => 'expire',
            'fraud_status' => null,
        ]))->assertOk();

        $voided = $this->forTeam($team, fn (): CustomerInvoice => CustomerInvoice::query()->whereKey($invoice->id)->sole());

        $this->assertSame(CustomerInvoiceStatus::Void, $voided->status);
        $this->assertTrue(PaymentEvent::query()->sole()->isProcessed());
    }

    public function test_a_denied_transaction_voids_the_customer_invoice(): void
    {
        [$invoice, $team] = $this->openInvoice();

        $this->postJson('/webhooks/midtrans', $this->payload($invoice, [
            'transaction_status' => 'deny',
        ]))->assertOk();

        $this->assertSame(CustomerInvoiceStatus::Void, $this->forTeam($team, fn (): CustomerInvoice => CustomerInvoice::query()->whereKey($invoice->id)->sole())->status);
    }

    public function test_a_pending_transaction_changes_nothing(): void
    {
        [$invoice, $team] = $this->openInvoice();

        $this->postJson('/webhooks/midtrans', $this->payload($invoice, [
            'transaction_status' => 'pending',
            'fraud_status' => null,
        ]))->assertOk();

        $this->assertSame(CustomerInvoiceStatus::Open, $this->forTeam($team, fn (): CustomerInvoice => CustomerInvoice::query()->whereKey($invoice->id)->sole())->status);
        $this->assertTrue(PaymentEvent::query()->sole()->isProcessed());
    }

    public function test_a_refund_or_expiry_after_payment_leaves_a_paid_invoice_alone(): void
    {
        [$invoice, $team] = $this->openInvoice();

        $this->postJson('/webhooks/midtrans', $this->payload($invoice))->assertOk();

        $this->postJson('/webhooks/midtrans', $this->payload($invoice, [
            'transaction_status' => 'refund',
        ]))->assertOk();

        $afterRefund = $this->forTeam($team, fn (): CustomerInvoice => CustomerInvoice::query()->whereKey($invoice->id)->sole());
        $this->assertSame(CustomerInvoiceStatus::Paid, $afterRefund->status);

        $this->postJson('/webhooks/midtrans', $this->payload($invoice, [
            'transaction_status' => 'expire',
            'transaction_id' => 'midtrans-tx-3',
        ]))->assertOk();

        $afterExpire = $this->forTeam($team, fn (): CustomerInvoice => CustomerInvoice::query()->whereKey($invoice->id)->sole());
        $this->assertSame(CustomerInvoiceStatus::Paid, $afterExpire->status);
        $this->assertSame(3, PaymentEvent::query()->count());
    }

    public function test_a_bad_signature_is_refused(): void
    {
        [$invoice, $team] = $this->openInvoice();

        $this->postJson('/webhooks/midtrans', $this->payload($invoice, [], 'wrong-key'))
            ->assertForbidden();

        $this->assertSame(CustomerInvoiceStatus::Open, $this->forTeam($team, fn (): CustomerInvoice => CustomerInvoice::query()->whereKey($invoice->id)->sole())->status);
        $this->assertSame(0, PaymentEvent::query()->count());
    }

    public function test_a_missing_server_key_answers_service_unavailable(): void
    {
        config(['billing.midtrans.server_key' => '']);

        [$invoice, $team] = $this->openInvoice();

        $this->postJson('/webhooks/midtrans', $this->payload($invoice))
            ->assertStatus(503);

        $this->assertSame(CustomerInvoiceStatus::Open, $this->forTeam($team, fn (): CustomerInvoice => CustomerInvoice::query()->whereKey($invoice->id)->sole())->status);
        $this->assertSame(0, PaymentEvent::query()->count());
    }

    public function test_an_unknown_customer_invoice_order_is_accepted_without_recording_anything(): void
    {
        $this->postJson('/webhooks/midtrans', [
            'order_id' => 'CI-999-INV-202612-0001',
            'status_code' => '200',
            'gross_amount' => '2500000.00',
            'transaction_status' => 'settlement',
            'transaction_id' => 'midtrans-tx-unknown',
            'fraud_status' => 'accept',
            'signature_key' => hash('sha512', 'CI-999-INV-202612-0001'.'200'.'2500000.00'.self::SERVER_KEY),
        ])->assertOk();

        $this->assertSame(0, PaymentEvent::query()->count());
    }

    public function test_an_amount_mismatch_never_settles_the_customer_invoice(): void
    {
        [$invoice, $team] = $this->openInvoice();

        $this->postJson('/webhooks/midtrans', $this->payload($invoice, ['gross_amount' => '1.00']))
            ->assertOk();

        $event = PaymentEvent::query()->sole();

        $this->assertSame(CustomerInvoiceStatus::Open, $this->forTeam($team, fn (): CustomerInvoice => CustomerInvoice::query()->whereKey($invoice->id)->sole())->status);
        $this->assertTrue($event->isProcessed());
        $this->assertStringContainsString('Amount mismatch', (string) $event->error);
    }

    public function test_a_settlement_for_a_draft_invoice_is_recorded_but_does_not_change_it(): void
    {
        $team = Team::factory()->create();
        $invoice = CustomerInvoice::factory()->create([
            'team_id' => $team->id,
            'number' => 'INV-202612-0042',
        ]);

        $this->postJson('/webhooks/midtrans', $this->payload($invoice))->assertOk();

        $draft = $this->forTeam($team, fn (): CustomerInvoice => CustomerInvoice::query()->whereKey($invoice->id)->sole());

        $this->assertSame(CustomerInvoiceStatus::Draft, $draft->status);
        $this->assertTrue(PaymentEvent::query()->sole()->isProcessed());
    }

    public function test_a_notification_for_a_deleted_tenant_is_accepted_without_crashing(): void
    {
        [$invoice, $team] = $this->openInvoice();

        $team->delete();

        $this->postJson('/webhooks/midtrans', $this->payload($invoice))->assertOk();

        $event = PaymentEvent::query()->sole();
        $untouched = CustomerInvoice::query()->withoutTeamScope()->whereKey($invoice->id)->sole();

        $this->assertTrue($event->isProcessed());
        $this->assertSame(CustomerInvoiceStatus::Open, $untouched->status);
    }

    public function test_an_incomplete_payload_is_a_bad_request(): void
    {
        $this->postJson('/webhooks/midtrans', ['order_id' => 'CI-1-INV-202612-0001'])
            ->assertStatus(400);

        $this->assertSame(0, PaymentEvent::query()->count());
    }

    /**
     * @return array{0: CustomerInvoice, 1: Team}
     */
    private function openInvoice(): array
    {
        $team = Team::factory()->create();

        $invoice = CustomerInvoice::factory()->open()->create([
            'team_id' => $team->id,
            'number' => 'INV-202612-0001',
            'amount' => 2_500_000,
        ]);

        return [$invoice, $team];
    }

    /**
     * A signed Midtrans notification for the customer invoice.
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(CustomerInvoice $invoice, array $overrides = [], string $serverKey = self::SERVER_KEY): array
    {
        $payload = array_merge([
            'order_id' => $invoice->providerOrderId(),
            'status_code' => '200',
            'gross_amount' => number_format($invoice->amount, 2, '.', ''),
            'transaction_status' => 'settlement',
            'transaction_id' => 'midtrans-tx-1',
            'fraud_status' => 'accept',
            'payment_type' => 'bank_transfer',
        ], $overrides);

        $payload['signature_key'] = hash(
            'sha512',
            $payload['order_id'].$payload['status_code'].$payload['gross_amount'].$serverKey,
        );

        return $payload;
    }

    /**
     * Run a callback with the team's context active.
     *
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     */
    private function forTeam(Team $team, Closure $callback): mixed
    {
        return app(TenantContext::class)->runFor($team, $callback);
    }
}
