<?php

namespace Tests\Feature\Billing;

use App\Enums\InvoiceStatus;
use App\Enums\SubscriptionStatus;
use App\Enums\TeamRole;
use App\Models\Invoice;
use App\Models\Subscription;
use App\Models\Team;
use App\Models\User;
use App\Support\Billing\InvoiceService;
use App\Support\Billing\SubscriptionService;
use Carbon\CarbonImmutable;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * The full billing lifecycle against the sandbox provider (B-2, tugas 01 Des).
 *
 * These tests drive the real HTTP surface — registration, the pay button, the
 * signed Midtrans webhook, the daily period check, reconciliation and retention —
 * with the real `MidtransGateway`. Only the provider's socket is faked, so the
 * request that would reach Midtrans sandbox (hosts, Basic auth, Snap payload,
 * status lookup) is executed exactly as in production.
 *
 * Scenarios from the schedule: new subscription, renewal, failed payment, and
 * cancellation.
 */
class BillingSandboxEndToEndTest extends TestCase
{
    use RefreshDatabase;

    private const SERVER_KEY = 'SB-Mid-server-e2e';

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PlanSeeder::class);
        Notification::fake();

        config([
            'billing.driver' => 'midtrans',
            'billing.midtrans.server_key' => self::SERVER_KEY,
            'billing.midtrans.is_production' => false,
            'billing.midtrans.timeout' => 5,
        ]);
    }

    public function test_a_new_subscription_pays_from_registration_to_a_paid_period(): void
    {
        $this->fakeSnap('e2e-token-1');

        $this->post(route('register.store'), [
            'name' => 'Owner Baru',
            'email' => 'owner@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'team_name' => 'Tenant Baru',
        ])->assertRedirect(route('dashboard'));

        $owner = User::where('email', 'owner@example.com')->sole();
        $team = $owner->currentTeam;
        $subscription = $this->subscription($team);
        $invoice = $this->invoice($team);

        $this->assertSame(SubscriptionStatus::Trialing, $subscription->status);
        $this->assertSame(InvoiceStatus::Open, $invoice->status);
        $this->assertTrue($invoice->period_start->equalTo($subscription->trial_ends_at));

        $owner->markEmailAsVerified();

        $this->actingAs($owner)
            ->post($this->payUrl($team, $invoice))
            ->assertRedirect('https://app.sandbox.midtrans.com/snap/v4/redirection/e2e-token-1');

        $this->assertSame(
            'https://app.sandbox.midtrans.com/snap/v4/redirection/e2e-token-1',
            $this->invoice($team)->payment_url,
        );

        $this->webhook($invoice, 'settlement', 'e2e-tx-1')->assertOk();

        $paid = $this->invoice($team);
        $active = $this->subscription($team);

        $this->assertSame(InvoiceStatus::Paid, $paid->status);
        $this->assertSame('e2e-tx-1', $paid->provider_reference);
        $this->assertSame(SubscriptionStatus::Active, $active->status);
        $this->assertTrue($paid->period_start->equalTo($active->current_period_start));
        $this->assertTrue($paid->period_end->equalTo($active->current_period_end));
        $this->assertFalse($team->fresh()->isSuspended());
    }

    public function test_a_renewal_is_invoiced_at_period_close_and_extends_the_paid_period(): void
    {
        $this->fakeSnap('e2e-token-renewal');

        $start = CarbonImmutable::parse('2026-12-01 00:00:00');
        $this->travelTo($start);

        [$owner, $team] = $this->tenant();
        $subscription = app(SubscriptionService::class)->startTrial($team, 'plus', $start);
        $first = app(InvoiceService::class)->issueNext($subscription);

        $this->webhook($first, 'settlement', 'e2e-tx-first')->assertOk();

        $this->assertSame(SubscriptionStatus::Active, $this->subscription($team)->status);
        $firstEnd = $this->subscription($team)->current_period_end;

        $this->travelTo($firstEnd->addDay());

        $this->artisan('subscriptions:check-period')->assertSuccessful();

        $renewal = $this->openInvoice($team);

        $this->assertSame(SubscriptionStatus::PastDue, $this->subscription($team)->status);
        $this->assertTrue($renewal->period_start->equalTo($firstEnd));

        $this->actingAs($owner)
            ->post($this->payUrl($team, $renewal))
            ->assertRedirect('https://app.sandbox.midtrans.com/snap/v4/redirection/e2e-token-renewal');

        $this->webhook($renewal, 'settlement', 'e2e-tx-renewal')->assertOk();

        $settled = $this->invoiceById($team, $renewal->id);
        $active = $this->subscription($team);

        $this->assertSame(InvoiceStatus::Paid, $settled->status);
        $this->assertSame(SubscriptionStatus::Active, $active->status);
        $this->assertTrue($settled->period_start->equalTo($active->current_period_start));
        $this->assertTrue($settled->period_end->equalTo($active->current_period_end));
        $this->assertTrue($active->current_period_end->greaterThan($firstEnd));
        $this->assertSame(2, $this->invoiceCount($team));
    }

    public function test_a_failed_payment_keeps_grace_then_expires_suspends_and_prunes_the_tenant(): void
    {
        $start = CarbonImmutable::parse('2026-12-01 00:00:00');
        $this->travelTo($start);

        [, $team] = $this->tenant();
        $subscription = app(SubscriptionService::class)->startTrial($team, 'basic', $start);
        $first = app(InvoiceService::class)->issueNext($subscription);

        $this->webhook($first, 'settlement', 'e2e-tx-first')->assertOk();
        $periodEnd = $this->subscription($team)->current_period_end;

        $this->travelTo($periodEnd->addDay());
        $this->artisan('subscriptions:check-period')->assertSuccessful();

        $renewal = $this->openInvoice($team);

        $this->webhook($renewal, 'deny', 'e2e-tx-denied')->assertOk();

        $this->assertSame(InvoiceStatus::Void, $this->invoiceById($team, $renewal->id)->status);
        $this->assertSame(SubscriptionStatus::PastDue, $this->subscription($team)->status);
        $this->assertFalse($team->fresh()->isSuspended());

        $graceEnd = $periodEnd->addDays((int) config('billing.grace_days'));
        $this->travelTo($graceEnd->addDay());

        $this->artisan('subscriptions:check-period')->assertSuccessful();

        $this->assertSame(SubscriptionStatus::Expired, $this->subscription($team)->status);
        $this->assertTrue($team->fresh()->isSuspended());

        $this->travelTo($graceEnd->addDays((int) config('billing.retention_days') + 2));

        $this->artisan('tenants:prune-expired')->assertSuccessful();

        $this->assertDatabaseMissing('teams', ['id' => $team->id]);
    }

    public function test_a_canceled_subscription_ends_at_period_close_without_a_renewal_invoice(): void
    {
        $start = CarbonImmutable::parse('2026-12-01 00:00:00');
        $this->travelTo($start);

        [, $team] = $this->tenant();
        $subscription = app(SubscriptionService::class)->startTrial($team, 'plus', $start);
        $first = app(InvoiceService::class)->issueNext($subscription);

        $this->webhook($first, 'settlement', 'e2e-tx-first')->assertOk();

        $active = $this->subscription($team);
        app(SubscriptionService::class)->cancel($active, $start->addDays(5));

        $this->assertSame(SubscriptionStatus::Active, $this->subscription($team)->status);
        $this->assertNotNull($this->subscription($team)->canceled_at);

        $this->travelTo($active->current_period_end->addDay());

        $this->artisan('subscriptions:check-period')->assertSuccessful();

        $this->assertSame(SubscriptionStatus::Canceled, $this->subscription($team)->status);
        $this->assertSame(1, $this->invoiceCount($team));
        $this->assertTrue($team->fresh()->isSuspended());
    }

    public function test_reconciliation_settles_a_payment_whose_webhook_never_arrived(): void
    {
        Http::fake([
            'https://api.sandbox.midtrans.com/v2/*/status' => Http::response([
                'transaction_status' => 'settlement',
                'transaction_id' => 'e2e-tx-late',
                'fraud_status' => 'accept',
            ]),
        ]);

        $start = CarbonImmutable::parse('2026-12-01 00:00:00');
        $this->travelTo($start);

        [, $team] = $this->tenant();
        $subscription = app(SubscriptionService::class)->startTrial($team, 'basic', $start);
        $invoice = app(InvoiceService::class)->issueNext($subscription);

        // The tenant opened the Snap page, so a link exists; the webhook was lost.
        $invoice->update([
            'payment_token' => 'e2e-token-late',
            'payment_url' => 'https://app.sandbox.midtrans.com/snap/v4/redirection/e2e-token-late',
        ]);

        $this->artisan('billing:reconcile')->assertSuccessful();

        $settled = $this->invoiceById($team, $invoice->id);

        $this->assertSame(InvoiceStatus::Paid, $settled->status);
        $this->assertSame('e2e-tx-late', $settled->provider_reference);
        $this->assertSame(SubscriptionStatus::Active, $this->subscription($team)->status);
    }

    private function fakeSnap(string $token): void
    {
        Http::fake([
            'https://app.sandbox.midtrans.com/snap/v1/transactions' => Http::response([
                'token' => $token,
                'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v4/redirection/'.$token,
            ], 201),
        ]);
    }

    /**
     * @return array{0: User, 1: Team}
     */
    private function tenant(): array
    {
        $owner = User::factory()->create();
        $team = Team::factory()->create();
        $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);
        $owner->switchTeam($team);

        return [$owner, $team];
    }

    private function payUrl(Team $team, Invoice $invoice): string
    {
        return route('billing.pay', [
            'current_team' => $team->slug,
            'invoice' => $invoice->id,
        ]);
    }

    /**
     * Deliver a signed Midtrans notification for the invoice.
     */
    private function webhook(Invoice $invoice, string $transactionStatus, string $transactionId): TestResponse
    {
        $payload = [
            'order_id' => $invoice->number,
            'status_code' => $transactionStatus === 'settlement' ? '200' : '202',
            'gross_amount' => number_format($invoice->amount, 2, '.', ''),
            'transaction_status' => $transactionStatus,
            'transaction_id' => $transactionId,
            'fraud_status' => 'accept',
            'payment_type' => 'bank_transfer',
        ];

        $payload['signature_key'] = hash(
            'sha512',
            $payload['order_id'].$payload['status_code'].$payload['gross_amount'].self::SERVER_KEY,
        );

        return $this->postJson('/webhooks/midtrans', $payload);
    }

    private function subscription(Team $team): Subscription
    {
        return Subscription::withoutTeamScope()
            ->where('team_id', $team->id)
            ->latest('id')
            ->sole();
    }

    private function invoice(Team $team): Invoice
    {
        return Invoice::withoutTeamScope()
            ->where('team_id', $team->id)
            ->latest('id')
            ->sole();
    }

    private function invoiceById(Team $team, int $id): Invoice
    {
        return Invoice::withoutTeamScope()
            ->where('team_id', $team->id)
            ->whereKey($id)
            ->sole();
    }

    private function openInvoice(Team $team): Invoice
    {
        return Invoice::withoutTeamScope()
            ->where('team_id', $team->id)
            ->where('status', InvoiceStatus::Open->value)
            ->latest('id')
            ->sole();
    }

    private function invoiceCount(Team $team): int
    {
        return Invoice::withoutTeamScope()->where('team_id', $team->id)->count();
    }
}
