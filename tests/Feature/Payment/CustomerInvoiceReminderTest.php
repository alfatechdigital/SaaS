<?php

namespace Tests\Feature\Payment;

use App\Models\CustomerInvoice;
use App\Models\Team;
use App\Notifications\Payment\CustomerInvoiceReminder as CustomerInvoiceReminderNotification;
use App\Support\WhatsApp\WhatsAppQuota;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Tests\Feature\Domain\DomainTestCase;

/**
 * Reminder jadwal invoice pelanggan tenant (B-5 Lite, tugas 14 Des).
 *
 * The schedule runs daily from the scheduler; these tests drive the real
 * `customer-invoices:remind` command with frozen time to prove the stages,
 * idempotency, channel rules, and cross-tenant execution behave as designed.
 */
class CustomerInvoiceReminderTest extends DomainTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();

        parent::tearDown();
    }

    public function test_a_reminder_is_sent_three_days_before_the_due_date(): void
    {
        CarbonImmutable::setTestNow(CarbonImmutable::create(2026, 12, 14, 8, 0));

        $invoice = $this->invoice(['due_at' => CarbonImmutable::parse('2026-12-17'), 'customer_email' => 'tagihan@pelanggan.example']);

        $this->artisan('customer-invoices:remind')->assertSuccessful();

        $this->assertRemindedTo('tagihan@pelanggan.example');

        $fresh = $this->fresh($invoice);
        $this->assertSame(1, $fresh->reminders_sent);
        $this->assertNotNull($fresh->reminded_at);
    }

    public function test_no_reminder_is_sent_before_the_first_stage(): void
    {
        CarbonImmutable::setTestNow(CarbonImmutable::create(2026, 12, 14, 8, 0));

        $invoice = $this->invoice(['due_at' => CarbonImmutable::parse('2026-12-18'), 'customer_email' => 'tagihan@pelanggan.example']);

        $this->artisan('customer-invoices:remind')->assertSuccessful();

        Notification::assertNothingSent();
        $this->assertSame(0, $this->fresh($invoice)->reminders_sent);
    }

    public function test_the_schedule_advances_one_reminder_at_a_time_and_never_duplicates(): void
    {
        $invoice = $this->invoice(['due_at' => CarbonImmutable::parse('2026-12-17'), 'customer_email' => 'tagihan@pelanggan.example']);

        // H-3
        CarbonImmutable::setTestNow(CarbonImmutable::create(2026, 12, 14, 8, 0));
        $this->artisan('customer-invoices:remind')->assertSuccessful();
        Notification::assertSentOnDemandTimes(CustomerInvoiceReminderNotification::class, 1);

        // Same day again: nothing new.
        $this->artisan('customer-invoices:remind')->assertSuccessful();
        Notification::assertSentOnDemandTimes(CustomerInvoiceReminderNotification::class, 1);
        $this->assertSame(1, $this->fresh($invoice)->reminders_sent);

        // Due date
        CarbonImmutable::setTestNow(CarbonImmutable::create(2026, 12, 17, 8, 0));
        $this->artisan('customer-invoices:remind')->assertSuccessful();
        $this->assertSame(2, $this->fresh($invoice)->reminders_sent);

        // +3 and +7
        CarbonImmutable::setTestNow(CarbonImmutable::create(2026, 12, 20, 8, 0));
        $this->artisan('customer-invoices:remind')->assertSuccessful();
        $this->assertSame(3, $this->fresh($invoice)->reminders_sent);

        CarbonImmutable::setTestNow(CarbonImmutable::create(2026, 12, 24, 8, 0));
        $this->artisan('customer-invoices:remind')->assertSuccessful();
        $this->assertSame(4, $this->fresh($invoice)->reminders_sent);

        // After the last stage nothing more is sent.
        CarbonImmutable::setTestNow(CarbonImmutable::create(2026, 12, 25, 8, 0));
        $this->artisan('customer-invoices:remind')->assertSuccessful();
        $this->assertSame(4, $this->fresh($invoice)->reminders_sent);
        Notification::assertSentOnDemandTimes(CustomerInvoiceReminderNotification::class, 4);
    }

    public function test_only_open_invoices_are_reminded(): void
    {
        CarbonImmutable::setTestNow(CarbonImmutable::create(2026, 12, 14, 8, 0));
        $due = CarbonImmutable::parse('2026-12-17');

        $open = $this->invoice(['due_at' => $due, 'customer_email' => 'open@pelanggan.example']);
        $draft = CustomerInvoice::factory()->create(['team_id' => $this->team->id, 'due_at' => $due, 'customer_email' => 'draft@pelanggan.example']);
        $paid = CustomerInvoice::factory()->paid()->create(['team_id' => $this->team->id, 'due_at' => $due, 'customer_email' => 'paid@pelanggan.example']);
        $void = CustomerInvoice::factory()->void()->create(['team_id' => $this->team->id, 'due_at' => $due, 'customer_email' => 'void@pelanggan.example']);

        $this->artisan('customer-invoices:remind')->assertSuccessful();

        $this->assertRemindedTo('open@pelanggan.example');
        Notification::assertSentOnDemandTimes(CustomerInvoiceReminderNotification::class, 1);

        $this->assertSame(1, $this->fresh($open)->reminders_sent);
        $this->assertSame(0, $this->fresh($draft)->reminders_sent);
        $this->assertSame(0, $this->fresh($paid)->reminders_sent);
        $this->assertSame(0, $this->fresh($void)->reminders_sent);
    }

    public function test_an_invoice_without_contact_details_is_not_counted(): void
    {
        CarbonImmutable::setTestNow(CarbonImmutable::create(2026, 12, 14, 8, 0));

        $invoice = $this->invoice([
            'due_at' => CarbonImmutable::parse('2026-12-17'),
            'customer_email' => null,
            'customer_phone' => null,
        ]);

        $this->artisan('customer-invoices:remind')->assertSuccessful();

        Notification::assertNothingSent();
        $this->assertSame(0, $this->fresh($invoice)->reminders_sent);
    }

    public function test_whatsapp_is_used_when_connected_within_the_service_window(): void
    {
        CarbonImmutable::setTestNow(CarbonImmutable::create(2026, 12, 14, 8, 0));

        $this->team->connectWhatsApp('109999999999999', 'EAAG-token', 'WABA-1');
        $this->team->whatsappConversations()->create([
            'contact_number' => '628123456789',
            'state' => 'new',
            'last_inbound_at' => now()->subHour(),
        ]);

        $invoice = $this->invoice([
            'due_at' => CarbonImmutable::parse('2026-12-17'),
            'customer_email' => null,
            'customer_phone' => '08123456789',
        ]);

        $this->artisan('customer-invoices:remind')->assertSuccessful();

        Notification::assertNothingSent();
        $this->assertSame(1, $this->fresh($invoice)->reminders_sent);

        $used = (int) DB::table('usage_counters')
            ->where('team_id', $this->team->id)
            ->where('metric', WhatsAppQuota::METRIC)
            ->value('used');

        $this->assertSame(1, $used);
    }

    public function test_a_refused_whatsapp_message_does_not_block_the_email_reminder(): void
    {
        CarbonImmutable::setTestNow(CarbonImmutable::create(2026, 12, 14, 8, 0));

        // Connected number but no conversation inside the 24-hour service window:
        // Meta would refuse free text outside the window.
        $this->team->connectWhatsApp('109999999999999', 'EAAG-token', 'WABA-1');

        $invoice = $this->invoice([
            'due_at' => CarbonImmutable::parse('2026-12-17'),
            'customer_email' => 'tagihan@pelanggan.example',
            'customer_phone' => '08123456789',
        ]);

        $this->artisan('customer-invoices:remind')->assertSuccessful();

        $this->assertRemindedTo('tagihan@pelanggan.example');
        $this->assertSame(1, $this->fresh($invoice)->reminders_sent);
    }

    public function test_reminders_run_across_tenants_independently(): void
    {
        CarbonImmutable::setTestNow(CarbonImmutable::create(2026, 12, 14, 8, 0));

        $otherTeam = Team::factory()->create();

        $mine = $this->invoice(['due_at' => CarbonImmutable::parse('2026-12-17'), 'customer_email' => 'saya@pelanggan.example']);
        $theirs = CustomerInvoice::factory()->open()->create([
            'team_id' => $otherTeam->id,
            'number' => 'INV-202612-0099',
            'due_at' => CarbonImmutable::parse('2026-12-17'),
            'customer_email' => 'mereka@pelanggan.example',
        ]);

        $this->artisan('customer-invoices:remind')->assertSuccessful();

        $this->assertRemindedTo('saya@pelanggan.example');
        $this->assertRemindedTo('mereka@pelanggan.example');
        $this->assertSame(1, $this->fresh($mine)->reminders_sent);
        $this->assertSame(1, $this->fresh($theirs)->reminders_sent);
    }

    private function assertRemindedTo(string $email): void
    {
        Notification::assertSentOnDemand(
            CustomerInvoiceReminderNotification::class,
            fn (CustomerInvoiceReminderNotification $notification, array $channels, object $notifiable): bool => ($notifiable->routes['mail'] ?? null) === $email,
        );
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function invoice(array $overrides = []): CustomerInvoice
    {
        return CustomerInvoice::factory()->open()->create([
            'team_id' => $this->team->id,
            'number' => 'INV-202612-0001',
            'customer_name' => 'PT Pelanggan',
            'customer_email' => 'tagihan@pelanggan.example',
            'amount' => 2_500_000,
            ...$overrides,
        ]);
    }

    private function fresh(CustomerInvoice $invoice): CustomerInvoice
    {
        return CustomerInvoice::query()->withoutTeamScope()->whereKey($invoice->id)->sole();
    }
}
