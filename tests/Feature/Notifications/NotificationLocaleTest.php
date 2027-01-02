<?php

namespace Tests\Feature\Notifications;

use App\Models\CustomerInvoice;
use App\Models\Team;
use App\Models\User;
use App\Notifications\Payment\CustomerInvoiceReminder as CustomerInvoiceReminderNotification;
use App\Support\Payment\CustomerInvoiceReminder;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * Mail that leaves the application must be written in the right language
 * (TBU Tahap E3, spec 5.7 and 5.12).
 *
 * A user of this application follows `HasLocalePreference`; a tenant's customer
 * is not a user, so the sender has to name the language explicitly.
 */
class NotificationLocaleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
    }

    public function test_a_customer_invoice_reminder_uses_the_tenant_language(): void
    {
        $team = Team::factory()->create();
        $team->setSetting('locale', 'id');

        $invoice = CustomerInvoice::factory()->create([
            'team_id' => $team->id,
            'status' => 'open',
            'customer_email' => 'pelanggan@example.com',
            'customer_phone' => null,
            'reminders_sent' => 0,
            'due_at' => CarbonImmutable::parse('2026-12-01 00:00:00'),
        ]);

        app(CustomerInvoiceReminder::class)->remindIfDue(
            $invoice,
            CarbonImmutable::parse('2026-12-03 08:00:00'),
        );

        Notification::assertSentOnDemand(
            CustomerInvoiceReminderNotification::class,
            function (CustomerInvoiceReminderNotification $notification, array $channels, object $notifiable): bool {
                return $notification->locale === 'id'
                    && ($notifiable->routes['mail'] ?? null) === 'pelanggan@example.com';
            },
        );
    }

    public function test_a_user_notification_keeps_using_the_user_preference(): void
    {
        $user = User::factory()->create(['locale' => 'en']);

        $this->assertSame('en', $user->preferredLocale());
    }
}
