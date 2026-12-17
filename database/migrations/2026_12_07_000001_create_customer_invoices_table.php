<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Invoices a tenant issues to its own customers (B-5 Lite, tugas 07 Des).
     *
     * Deliberately a separate table from `invoices`: that one is the SaaS
     * subscription bill between the platform and a tenant (`subscription_id` is
     * required there, Midtrans treats it as one period per subscription). A
     * tenant's customer invoice has no subscription and must never be picked up
     * by subscription billing, dunning, or reconciliation.
     *
     * `number` is unique per tenant, not globally: the provider order id will be
     * derived with `team_id` in front when the payment link is built (tugas 08
     * Des), so two tenants can share the same human-readable number without
     * colliding at Midtrans.
     */
    public function up(): void
    {
        Schema::create('customer_invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained()->cascadeOnDelete();
            // Per-tenant sequence, e.g. INV-202612-0001.
            $table->string('number', 40);
            $table->string('status', 16);
            $table->string('customer_name', 255);
            $table->string('customer_email', 255)->nullable();
            $table->string('customer_phone', 50)->nullable();
            $table->string('description', 500);
            // Whole rupiah, no subunit (ADR-04).
            $table->unsignedBigInteger('amount');
            $table->string('currency', 3)->default('IDR');
            // Null while the invoice is still a draft.
            $table->timestamp('issued_at')->nullable();
            $table->timestamp('due_at');
            $table->timestamp('paid_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            // The sequence is per tenant; the unique index is the last guard
            // against a double number when two requests create at once.
            $table->unique(['team_id', 'number']);
            $table->index(['team_id', 'status']);
            $table->index(['status', 'due_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('customer_invoices');
    }
};
