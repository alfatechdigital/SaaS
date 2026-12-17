<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The Snap artifacts of a customer invoice payment link (B-5 Lite, tugas 08 Des).
     *
     * Stored on the invoice so the same link can be reopened instead of opening a
     * second provider transaction. `provider` and `provider_reference` record
     * which provider handled it and its transaction id once the provider reports
     * one; `payment_token` is what Snap.js needs and `payment_url` is the hosted
     * redirect page.
     *
     * A separate migration rather than an edit of `create_customer_invoices_table`,
     * because that migration is already committed and may have run somewhere.
     */
    public function up(): void
    {
        Schema::table('customer_invoices', function (Blueprint $table) {
            $table->string('provider', 32)->nullable()->after('status');
            $table->string('provider_reference')->nullable()->after('provider');
            $table->string('payment_token')->nullable()->after('provider_reference');
            $table->string('payment_url')->nullable()->after('payment_token');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('customer_invoices', function (Blueprint $table) {
            $table->dropColumn(['provider', 'provider_reference', 'payment_token', 'payment_url']);
        });
    }
};
