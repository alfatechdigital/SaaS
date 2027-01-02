<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Per-user language override (TBU, Tahap A1).
     *
     * A column rather than a preference JSON: queued notifications are rendered
     * outside the request, so `User::preferredLocale()` must be readable from a
     * plain model query. Nullable — a user without a preference follows the
     * tenant's default, so no backfill is needed.
     *
     * @see \docs\implementation\tenant-backend-generalisasi.md §5.10
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('locale', 5)->nullable()->after('email');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('locale');
        });
    }
};
