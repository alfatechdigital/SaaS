<?php

namespace App\Support\Payment;

use App\Data\OutgoingWhatsAppMessage;
use App\Enums\Feature;
use App\Exceptions\TemplateRequired;
use App\Exceptions\WhatsAppDeliveryFailed;
use App\Exceptions\WhatsAppRateLimited;
use App\Models\CustomerInvoice;
use App\Models\Team;
use App\Notifications\Payment\CustomerInvoiceReminder as CustomerInvoiceReminderNotification;
use App\Support\Locale;
use App\Support\WhatsApp\WhatsAppSender;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use InvalidArgumentException;

/**
 * Reminds customers about unpaid tenant invoices (B-5 Lite, tugas 14 Des).
 *
 * The schedule lives in `config('billing.customer_invoices.reminder_days')`,
 * counted from the due date; progress is stored on the invoice
 * (`reminders_sent`), so a daily job that runs twice cannot message the same
 * customer twice for the same stage.
 *
 * **Email is the primary channel**: it goes to `customer_email` with a link to
 * the public invoice page. WhatsApp is attempted when the tenant has a connected
 * number and the plan includes the bot, but Meta's rules (24-hour service
 * window, template requirement) mean it can legitimately be refused; such a
 * refusal is logged and never blocks the email or fails the job.
 *
 * An invoice with no reachable contact is skipped and logged rather than
 * counted, so it is not silently lost from the sequence.
 */
final class CustomerInvoiceReminder
{
    public function __construct(private readonly WhatsAppSender $whatsapp) {}

    /**
     * Send the next reminder when its day has arrived.
     *
     * @return bool whether a reminder was sent
     */
    public function remindIfDue(CustomerInvoice $invoice, CarbonImmutable $now): bool
    {
        if (! $invoice->isOpen()) {
            return false;
        }

        /** @var array<int, int> $schedule */
        $schedule = config('billing.customer_invoices.reminder_days');

        $next = $schedule[$invoice->reminders_sent] ?? null;

        if ($next === null) {
            return false;
        }

        // Positive = days after the due date, negative = days before it.
        $daysPastDue = (int) $invoice->due_at->startOfDay()->diffInDays($now->startOfDay(), false);

        if ($daysPastDue < $next) {
            return false;
        }

        $email = is_string($invoice->customer_email) ? trim($invoice->customer_email) : '';
        $phone = is_string($invoice->customer_phone) ? trim($invoice->customer_phone) : '';
        $hasEmail = $email !== '';
        $hasPhone = $phone !== '';

        $emailSent = false;
        $whatsappSent = false;

        if ($hasEmail) {
            Notification::route('mail', $email)->notify(
                (new CustomerInvoiceReminderNotification($invoice, $invoice->team))
                    ->locale(Locale::forTenant($invoice->team)),
            );

            $emailSent = true;
        }

        if ($hasPhone) {
            $whatsappSent = $this->sendWhatsApp($invoice, $phone);
        }

        if (! $emailSent && ! $whatsappSent) {
            Log::warning('Skipping a customer invoice reminder because no channel could deliver it.', [
                'invoice_id' => (int) $invoice->getKey(),
                'team_id' => (int) $invoice->team_id,
                'has_email' => $hasEmail,
                'has_phone' => $hasPhone,
            ]);

            return false;
        }

        $invoice->reminders_sent = $invoice->reminders_sent + 1;
        $invoice->reminded_at = $now;
        $invoice->save();

        Log::info('Sent a customer invoice payment reminder.', [
            'invoice_id' => (int) $invoice->getKey(),
            'team_id' => (int) $invoice->team_id,
            'reminders_sent' => (int) $invoice->reminders_sent,
            'email' => $emailSent,
            'whatsapp' => $whatsappSent,
        ]);

        return true;
    }

    /**
     * Attempt the WhatsApp reminder; a guard refusal is informational, not fatal.
     */
    private function sendWhatsApp(CustomerInvoice $invoice, string $phone): bool
    {
        $team = Team::query()->find($invoice->team_id);

        if (! $team instanceof Team || ! $team->isWhatsAppConnected() || ! $team->can(Feature::WhatsAppBot)) {
            return false;
        }

        $body = __('Pengingat tagihan :number dari :issuer sebesar Rp:amount, jatuh tempo :date. Lihat invoice: :url', [
            'number' => $invoice->number,
            'issuer' => $team->name,
            'amount' => number_format($invoice->amount, 0, ',', '.'),
            'date' => $invoice->due_at->translatedFormat('j F Y'),
            'url' => route('public.invoice.show', ['invoiceToken' => $invoice->public_token]),
        ]);

        try {
            $result = $this->whatsapp->sendFor($team, OutgoingWhatsAppMessage::text($phone, $body));

            return $result->sent;
        } catch (TemplateRequired|WhatsAppRateLimited|WhatsAppDeliveryFailed|InvalidArgumentException $exception) {
            Log::info('WhatsApp reminder for a customer invoice was not sent; continuing with other channels.', [
                'invoice_id' => (int) $invoice->getKey(),
                'team_id' => (int) $invoice->team_id,
                'reason' => $exception->getMessage(),
            ]);

            return false;
        }
    }
}
