<?php

namespace Tests\Feature\Payment;

use App\Enums\CustomerInvoiceStatus;
use App\Enums\InvoiceStatus;
use App\Models\CustomerInvoice;
use App\Models\Invoice;
use App\Models\Subscription;
use App\Models\Team;
use App\Notifications\Payment\CustomerInvoiceReminder as CustomerInvoiceReminderNotification;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Notification;
use Tests\Feature\Domain\DomainTestCase;

/**
 * Edge-case hardening for Payment Lite (B-5 Lite, tugas 16 Des).
 *
 * The normal flows live in the dedicated tests; this file covers the abuse and
 * failure paths: a deleted tenant during the reminder sweep, rate limiting on
 * the public pay endpoint, malformed provider order ids, and proving the
 * subscription invoice namespace (`INV-...`) and the customer invoice namespace
 * (`CI-{team}-...`) can never settle each other's rows even when their numbers
 * look identical.
 */
class CustomerInvoiceHardeningTest extends DomainTestCase
{
    private const SERVER_KEY = 'SB-Mid-server-hardening';

    protected function setUp(): void
    {
        parent::setUp();

        CarbonImmutable::setTestNow(CarbonImmutable::create(2026, 12, 16, 9, 0));

        config([
            'billing.driver' => 'midtrans',
            'billing.provider' => 'midtrans',
            'billing.midtrans.server_key' => self::SERVER_KEY,
            'billing.midtrans.is_production' => false,
        ]);

        Notification::fake();
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();

        parent::tearDown();
    }

    public function test_the_reminder_sweep_skips_a_deleted_tenant_and_still_reminds_the_others(): void
    {
        $otherTeam = Team::factory()->create();

        $mine = $this->openInvoice($this->team, ['customer_email' => 'saya@example.test']);
        $theirs = $this->openInvoice($otherTeam, ['customer_email' => 'mereka@example.test']);

        $otherTeam->delete();

        $this->artisan('customer-invoices:remind')->assertSuccessful();

        Notification::assertSentOnDemand(
            CustomerInvoiceReminderNotification::class,
            fn (CustomerInvoiceReminderNotification $notification, array $channels, object $notifiable): bool => ($notifiable->routes['mail'] ?? null) === 'saya@example.test',
        );
        Notification::assertSentOnDemandTimes(CustomerInvoiceReminderNotification::class, 1);

        $this->assertSame(1, $this->fresh($mine)->reminders_sent);
        $this->assertSame(0, $this->fresh($theirs)->reminders_sent);
    }

    public function test_the_public_pay_endpoint_is_rate_limited(): void
    {
        config(['billing.driver' => 'none']);

        $invoice = $this->openInvoice($this->team);
        $url = route('public.invoice.pay', ['invoiceToken' => $invoice->public_token]);

        for ($attempt = 1; $attempt <= 10; $attempt++) {
            $this->post($url)->assertRedirect();
        }

        $this->post($url)->assertStatus(429);
        $this->assertNull($this->fresh($invoice)->payment_url);
    }

    public function test_malformed_provider_order_ids_are_ignored_without_side_effects(): void
    {
        $invoice = $this->openInvoice($this->team);

        foreach (['CI-', 'CI-1-', 'CI-abc-INV-202612-0001', 'CI--INV-202612-0001'] as $orderId) {
            $payload = $this->signedPayload($orderId, 'settlement', 'tx-malformed');
            $this->postJson('/webhooks/midtrans', $payload)->assertOk();
        }

        $this->assertDatabaseCount('payment_events', 0);
        $this->assertSame(CustomerInvoiceStatus::Open, $this->fresh($invoice)->status);
        $this->assertNull($this->fresh($invoice)->paid_at);
    }

    public function test_subscription_and_customer_invoice_order_namespaces_never_settle_each_other(): void
    {
        $number = 'INV-202612-0001';

        $subscriptionInvoice = $this->subscriptionInvoice($this->team, $number);
        $customerInvoice = $this->openInvoice($this->team, ['number' => $number]);

        // A customer-invoice webhook (`CI-...`) must not touch the subscription
        // invoice that happens to share the short number.
        $this->postJson('/webhooks/midtrans', $this->signedPayload(
            $customerInvoice->providerOrderId(),
            'settlement',
            'hardening-tx-ci',
        ))->assertOk();

        $this->assertSame(CustomerInvoiceStatus::Paid, $this->fresh($customerInvoice)->status);

        $subscriptionAfterCi = Invoice::query()->withoutTeamScope()->whereKey($subscriptionInvoice->id)->sole();
        $this->assertSame(InvoiceStatus::Open, $subscriptionAfterCi->status);
        $this->assertNull($subscriptionAfterCi->paid_at);

        // And a subscription webhook (`INV-...`) must not touch the customer invoice.
        $before = $this->fresh($customerInvoice);

        $this->postJson('/webhooks/midtrans', $this->signedPayload(
            $number,
            'settlement',
            'hardening-tx-sub',
        ))->assertOk();

        $subscriptionAfterSub = Invoice::query()->withoutTeamScope()->whereKey($subscriptionInvoice->id)->sole();
        $this->assertSame(InvoiceStatus::Paid, $subscriptionAfterSub->status);

        $after = $this->fresh($customerInvoice);
        $this->assertSame(CustomerInvoiceStatus::Paid, $after->status);
        $this->assertSame('hardening-tx-ci', $after->provider_reference);
        $this->assertTrue($before->paid_at?->equalTo($after->paid_at));
    }

    public function test_a_paid_invoice_ignores_a_late_settlement_from_a_second_transaction(): void
    {
        $invoice = $this->openInvoice($this->team);

        $this->postJson('/webhooks/midtrans', $this->signedPayload(
            $invoice->providerOrderId(),
            'settlement',
            'hardening-tx-first',
        ))->assertOk();

        $paid = $this->fresh($invoice);

        $this->postJson('/webhooks/midtrans', $this->signedPayload(
            $invoice->providerOrderId(),
            'settlement',
            'hardening-tx-second',
        ))->assertOk();

        $after = $this->fresh($invoice);

        $this->assertSame('hardening-tx-first', $after->provider_reference);
        $this->assertTrue($paid->paid_at?->equalTo($after->paid_at));
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function openInvoice(Team $team, array $overrides = []): CustomerInvoice
    {
        return CustomerInvoice::factory()->open()->create([
            'team_id' => $team->id,
            'number' => 'INV-202612-0001',
            'customer_email' => 'pelanggan@example.test',
            'amount' => 2_500_000,
            'due_at' => CarbonImmutable::parse('2026-12-18'),
            ...$overrides,
        ]);
    }

    private function subscriptionInvoice(Team $team, string $number): Invoice
    {
        $subscription = Subscription::factory()->for($team)->active()->create(['plan_code' => 'plus']);

        $start = CarbonImmutable::parse('2026-12-01 00:00:00');

        return Invoice::factory()->for($subscription)->create([
            'team_id' => $team->id,
            'number' => $number,
            'amount' => 2_500_000,
            'period_start' => $start,
            'period_end' => $start->addMonthNoOverflow(),
            'due_at' => $start,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function signedPayload(string $orderId, string $transactionStatus, string $transactionId): array
    {
        $payload = [
            'order_id' => $orderId,
            'status_code' => '200',
            'gross_amount' => '2500000.00',
            'transaction_status' => $transactionStatus,
            'transaction_id' => $transactionId,
            'fraud_status' => 'accept',
            'payment_type' => 'qris',
        ];

        $payload['signature_key'] = hash(
            'sha512',
            $payload['order_id'].$payload['status_code'].$payload['gross_amount'].self::SERVER_KEY,
        );

        return $payload;
    }

    private function fresh(CustomerInvoice $invoice): CustomerInvoice
    {
        return CustomerInvoice::query()->withoutTeamScope()->whereKey($invoice->id)->sole();
    }
}
