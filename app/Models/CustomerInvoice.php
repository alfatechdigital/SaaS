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
 * @property CustomerInvoiceStatus $status
 * @property string $customer_name
 * @property string|null $customer_email
 * @property string|null $customer_phone
 * @property string $description
 * @property int $amount
 * @property string $currency
 * @property CarbonImmutable|null $issued_at
 * @property CarbonImmutable $due_at
 * @property CarbonImmutable|null $paid_at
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
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => CustomerInvoiceStatus::class,
            'amount' => 'integer',
            'due_at' => 'datetime',
            'issued_at' => 'datetime',
            'paid_at' => 'datetime',
        ];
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
