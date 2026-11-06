<?php

// MIGRATION: Add client_id to captured_frames table for Pi dedupe support.
// This allows the Pi kiosk to upload frames and deduplicate based on client_id,
// mirroring the pattern used for entries/vehicle-logs in /api/sync/entries.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('captured_frames', function (Blueprint $table) {
            $table->string('client_id')->after('captured_time')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('captured_frames', function (Blueprint $table) {
            $table->dropColumn('client_id');
        });
    }
};