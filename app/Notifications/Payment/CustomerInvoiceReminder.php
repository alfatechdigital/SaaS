<?php

namespace App\Notifications\Payment;

use App\Models\CustomerInvoice;
use App\Models\Team;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * A reminder that a tenant-issued customer invoice is approaching or past its
 * due date (B-5 Lite, tugas 14 Des).
 *
 * Sent directly, not queued: a reminder that silently sat in a dead queue would
 * defeat the point of sending it. The customer receives a link to the public
 * invoice page, which works without a login.
 */
class CustomerInvoiceReminder extends Notification
{
    /**
     * The recipient is the tenant's customer, not a user of this application, so
     * `HasLocalePreference` cannot apply: the sender sets the tenant language
     * explicitly (TBU 5.12).
     */
    public function __construct(
        public readonly CustomerInvoice $invoice,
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
        $overdue = $this->invoice->due_at->isPast();

        return (new MailMessage)
            ->subject(__('Invoice reminder :number', ['number' => $this->invoice->number]))
            ->greeting(__('Invoice from :issuer', ['issuer' => $this->team->name]))
            ->line(__('Invoice: :number', ['number' => $this->invoice->number]))
            ->line(__('Description: :description', ['description' => $this->invoice->description]))
            ->line(__('Amount: Rp:amount', ['amount' => number_format($this->invoice->amount, 0, ',', '.')]))
            ->line($overdue
                ? __('The due date passed on :date.', ['date' => $this->invoice->due_at->translatedFormat('j F Y')])
                : __('Due date: :date.', ['date' => $this->invoice->due_at->translatedFormat('j F Y')]))
            ->action(
                __('View invoice'),
                route('public.invoice.show', ['invoiceToken' => $this->invoice->public_token]),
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
