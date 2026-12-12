<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Installation-wide settings owned by the platform, not by a tenant.
     *
     * The first consumer is the public landing page (tugas 04 Des): its copy is
     * edited from the SaaS dashboard, so marketing changes do not need a deploy.
     * Key/value keeps the door open for the next platform-level setting without a
     * migration each time, while the JSON column keeps one section atomic.
     *
     * Deliberately not tenant-owned: there is exactly one landing page for the
     * installation, and no `team_id` may ever scope it.
     */
    public function up(): void
    {
        Schema::create('platform_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key', 64)->unique();
            $table->json('value')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('platform_settings');
    }
};
