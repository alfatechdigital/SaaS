<?php

namespace App\Http\Resources;

use App\Models\CustomerInvoice;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin CustomerInvoice
 */
class CustomerInvoiceResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'number' => $this->number,
            'status' => $this->status->value,
            'statusLabel' => $this->status->label(),
            'customerName' => $this->customer_name,
            'customerEmail' => $this->customer_email,
            'customerPhone' => $this->customer_phone,
            'publicUrl' => is_string($this->public_token) && $this->public_token !== ''
                ? route('public.invoice.show', ['invoiceToken' => $this->public_token])
                : null,
            'description' => $this->description,
            'amount' => $this->amount,
            'currency' => $this->currency,
            'hasPaymentLink' => $this->hasPaymentLink(),
            'paymentUrl' => $this->payment_url,
            'issuedAt' => $this->issued_at?->toISOString(),
            'dueAt' => $this->due_at->toISOString(),
            'paidAt' => $this->paid_at?->toISOString(),
            'remindersSent' => $this->reminders_sent,
            'remindedAt' => $this->reminded_at?->toISOString(),
            'refundedAt' => $this->refunded_at?->toISOString(),
            'refundNote' => $this->refund_note,
            'notes' => $this->notes,
            'isOverdue' => $this->isOverdue(CarbonImmutable::now()),
            'createdAt' => $this->created_at?->toISOString(),
            'updatedAt' => $this->updated_at?->toISOString(),
        ];
    }
}
