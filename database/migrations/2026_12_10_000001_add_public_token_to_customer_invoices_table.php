<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Opaque public link for a tenant customer invoice (B-5 Lite, tugas 10 Des).
     *
     * The public payment/status/receipt pages cannot require a login, so the URL
     * carries a random token instead of the sequential id or the invoice number.
     * Existing rows are backfilled in place; uniqueness is guaranteed by the
     * database index, not by trusting the random generator.
     */
    public function up(): void
    {
        Schema::table('customer_invoices', function (Blueprint $table) {
            $table->string('public_token', 64)->nullable()->unique()->after('number');
        });

        DB::table('customer_invoices')
            ->whereNull('public_token')
            ->chunkById(100, function ($rows): void {
                foreach ($rows as $row) {
                    DB::table('customer_invoices')
                        ->where('id', $row->id)
                        ->update(['public_token' => Str::random(48)]);
                }
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('customer_invoices', function (Blueprint $table) {
            $table->dropUnique(['public_token']);
            $table->dropColumn('public_token');
        });
    }
};
