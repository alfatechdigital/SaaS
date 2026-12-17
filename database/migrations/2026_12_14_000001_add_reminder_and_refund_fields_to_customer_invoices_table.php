<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Reminder progress and manual refund records for customer invoices
     * (B-5 Lite, tugas 14 Des).
     *
     * `reminders_sent` mirrors the subscription invoice dunning: progress is
     * stored on the row, so a daily job that runs twice cannot message a
     * customer twice for the same stage. Refund columns record a manual refund
     * the tenant performed outside the provider (transfer back, cash, etc.).
     */
    public function up(): void
    {
        Schema::table('customer_invoices', function (Blueprint $table) {
            $table->unsignedTinyInteger('reminders_sent')->default(0)->after('paid_at');
            $table->timestamp('reminded_at')->nullable()->after('reminders_sent');
            $table->timestamp('refunded_at')->nullable()->after('reminded_at');
            $table->string('refund_note', 500)->nullable()->after('refunded_at');
            $table->foreignId('refunded_by_id')->nullable()->after('refund_note')->constrained('users')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('customer_invoices', function (Blueprint $table) {
            $table->dropConstrainedForeignId('refunded_by_id');
            $table->dropColumn(['reminders_sent', 'reminded_at', 'refunded_at', 'refund_note']);
        });
    }
};
