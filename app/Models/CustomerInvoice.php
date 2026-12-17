<?php

namespace App\Models;

use App\Concerns\BelongsToTeam;
use App\Enums\CustomerInvoiceStatus;
use Carbon\CarbonImmutable;
use Database\Factories\CustomerInvoiceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * An invoice a tenant issues to one of its own customers (B-5 Lite, tugas 07 Des).
 *
 * Tenant-owned through {@see BelongsToTeam}. Separate from {@see Invoice}, which
 * belongs to the platform's subscription billing and is tied to a subscription
 * period; this one is simply a bill with a customer, a due date, and a lifecycle
 * that the tenant controls.
 *
 * @property int $id
 * @property int $team_id
 * @property string $number
 * @property string|null $public_token
 * @property CustomerInvoiceStatus $status
 * @property string $customer_name
 * @property string|null $customer_email
 * @property string|null $customer_phone
 * @property string $description
 * @property int $amount
 * @property string $currency
 * @property string|null $provider
 * @property string|null $provider_reference
 * @property string|null $payment_token
 * @property string|null $payment_url
 * @property CarbonImmutable|null $issued_at
 * @property CarbonImmutable $due_at
 * @property CarbonImmutable|null $paid_at
 * @property int $reminders_sent
 * @property CarbonImmutable|null $reminded_at
 * @property CarbonImmutable|null $refunded_at
 * @property string|null $refund_note
 * @property int|null $refunded_by_id
 * @property string|null $notes
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Team $team
 */
#[Fillable([
    'team_id',
    'number',
    'status',
    'customer_name',
    'customer_email',
    'customer_phone',
    'description',
    'amount',
    'currency',
    'provider',
    'provider_reference',
    'payment_token',
    'payment_url',
    'issued_at',
    'due_at',
    'paid_at',
    'notes',
])]
class CustomerInvoice extends Model
{
    /** @use HasFactory<CustomerInvoiceFactory> */
    use BelongsToTeam, HasFactory;

    /**
     * @var string
     */
    protected $table = 'customer_invoices';

    /**
     * Give every new invoice an opaque public token for the unauthenticated
     * payment/status/receipt pages. Not fillable: no request may choose it.
     */
    protected static function booted(): void
    {
        static::creating(function (CustomerInvoice $invoice): void {
            if (! is_string($invoice->public_token) || $invoice->public_token === '') {
                $invoice->public_token = Str::random(48);
            }
        });
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => CustomerInvoiceStatus::class,
            'amount' => 'integer',
            'reminders_sent' => 'integer',
            'due_at' => 'datetime',
            'issued_at' => 'datetime',
            'paid_at' => 'datetime',
            'reminded_at' => 'datetime',
            'refunded_at' => 'datetime',
        ];
    }

    /**
     * Whether the money was returned to the customer.
     */
    public function isRefunded(): bool
    {
        return $this->status->isRefunded();
    }

    /**
     * Whether the invoice is still editable.
     */
    public function isDraft(): bool
    {
        return $this->status->isDraft();
    }

    /**
     * Whether the invoice is waiting for payment.
     */
    public function isOpen(): bool
    {
        return $this->status->isOpen();
    }

    /**
     * Whether the due date has passed while the invoice is still open.
     */
    public function isOverdue(CarbonImmutable $now): bool
    {
        return $this->isOpen() && $this->due_at->lessThan($now);
    }

    /**
     * Whether a provider payment link has already been created for this invoice.
     */
    public function hasPaymentLink(): bool
    {
        return is_string($this->payment_url) && $this->payment_url !== '';
    }

    /**
     * The order id sent to the payment provider.
     *
     * The invoice number is only unique per tenant, while a Midtrans merchant
     * account is shared by every tenant, so the team id is prefixed here. The
     * `CI-` marker also lets the webhook tell a customer invoice apart from a
     * subscription invoice (`INV-...`) with the same order id space.
     */
    public function providerOrderId(): string
    {
        return sprintf('CI-%d-%s', $this->team_id, $this->number);
    }

    /**
     * Split a provider order id back into `[team id, invoice number]`, or null.
     *
     * @return array{0: int, 1: string}|null
     */
    public static function parseProviderOrderId(string $orderId): ?array
    {
        if (preg_match('/^CI-(\d+)-(.+)$/', $orderId, $matches) !== 1) {
            return null;
        }

        return [(int) $matches[1], $matches[2]];
    }

    /**
     * How many days the payment link stays open.
     *
     * Aligned with the invoice due date (never less than one day), so a link made
     * before the due date does not expire earlier than the bill it pays.
     */
    public function paymentExpiryDays(): int
    {
        $days = (int) ceil((float) now()->diffInDays($this->due_at, false));

        return max(1, $days);
    }

    /**
     * Invoices still waiting for a payment.
     *
     * @param  Builder<$this>  $query
     * @return Builder<$this>
     */
    public function scopeOpen(Builder $query): Builder
    {
        return $query->where('status', CustomerInvoiceStatus::Open->value);
    }
}
