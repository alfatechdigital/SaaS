<?php

namespace App\Notifications\Billing;

use App\Models\Invoice;
use App\Models\Team;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * A reminder that a subscription invoice is still unpaid (B-2, tugas 19 Nov).
 *
 * Sent directly rather than queued: §B.4.3 promises three reminders before the
 * tenant is cut off, and a reminder lost to a dead worker would break that
 * promise silently.
 */
class SubscriptionPaymentReminder extends Notification
{
    public function __construct(
        public readonly Invoice $invoice,
        public readonly Team $team,
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $graceDeadline = $this->invoice->due_at->addDays((int) config('billing.grace_days'));

        return (new MailMessage)
            ->subject(__('Subscription payment reminder :number', ['number' => $this->invoice->number]))
            ->greeting(__('The :team subscription is unpaid', ['team' => $this->team->name]))
            ->line(__('Invoice: :number', ['number' => $this->invoice->number]))
            ->line(__('Amount: Rp:amount', ['amount' => number_format($this->invoice->amount, 0, ',', '.')]))
            ->line(__('Due date: :date', ['date' => $this->invoice->due_at->translatedFormat('j F Y')]))
            ->line(__('Feature access stays active until :date.', ['date' => $graceDeadline->translatedFormat('j F Y')]))
            ->line(__('After that date the subscription ends automatically and data is kept according to the retention policy.'))
            ->action(
                __('View invoices'),
                route('billing.show', ['current_team' => $this->team->slug]),
            );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'invoice_id' => $this->invoice->id,
            'team_id' => $this->team->id,
            'amount' => $this->invoice->amount,
        ];
    }
}
