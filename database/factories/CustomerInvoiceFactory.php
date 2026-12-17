<?php

namespace Database\Factories;

use App\Enums\CustomerInvoiceStatus;
use App\Models\CustomerInvoice;
use App\Models\Team;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CustomerInvoice>
 */
class CustomerInvoiceFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'team_id' => Team::factory(),
            'number' => 'INV-'.fake()->unique()->numerify('######-####'),
            'status' => CustomerInvoiceStatus::Draft,
            'customer_name' => fake()->company(),
            'customer_email' => fake()->unique()->companyEmail(),
            'customer_phone' => fake()->numerify('08##-####-####'),
            'description' => fake()->sentence(6),
            'amount' => fake()->numberBetween(10, 100) * 100_000,
            'currency' => 'IDR',
            'provider' => null,
            'provider_reference' => null,
            'payment_token' => null,
            'payment_url' => null,
            'issued_at' => null,
            'due_at' => now()->addDays(14),
            'paid_at' => null,
            'reminders_sent' => 0,
            'reminded_at' => null,
            'refunded_at' => null,
            'refund_note' => null,
            'refunded_by_id' => null,
            'notes' => null,
        ];
    }

    /**
     * Indicate that the invoice has been issued and is waiting for payment.
     */
    public function open(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => CustomerInvoiceStatus::Open,
            'issued_at' => now(),
        ]);
    }

    /**
     * Indicate that the invoice has been paid.
     */
    public function paid(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => CustomerInvoiceStatus::Paid,
            'issued_at' => now()->subDays(3),
            'paid_at' => now(),
        ]);
    }

    /**
     * Indicate that the invoice was voided.
     */
    public function void(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => CustomerInvoiceStatus::Void,
        ]);
    }

    /**
     * Indicate that the invoice was paid and then refunded manually.
     */
    public function refunded(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => CustomerInvoiceStatus::Refunded,
            'issued_at' => now()->subDays(10),
            'paid_at' => now()->subDays(5),
            'refunded_at' => now(),
            'refund_note' => 'Dikembalikan via transfer manual.',
        ]);
    }
}
