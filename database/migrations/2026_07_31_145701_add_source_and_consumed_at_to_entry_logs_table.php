<?php

// MIGRATION: dagdag na source at consumed_at sa entry_logs.
// - source: saan nanggaling ang tala — 'qr' (manual QR scan ng guard)
//   o 'yolo' (awtomatikong detection ng LAGDA-YOLO camera).
// - consumed_at: kung kailan "nagamit" ang isang recent scan — para ang
//   isang QR scan ay magagamit lang sa isang sasakyan (1 scan = 1 vehicle).

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('entry_logs', function (Blueprint $table) {
            // Where the log came from: 'qr' (guard QR scan) or 'yolo'
            // (automatic gate detection). Only 'qr' logs count as "recent scans".
            $table->string('source')->nullable()->index()->after('scanned_at');

            // Set when a recent scan is claimed by a vehicle pass, so one
            // QR scan can only be consumed once (1 scan = 1 vehicle).
            $table->timestamp('consumed_at')->nullable()->after('source');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('entry_logs', function (Blueprint $table) {
            $table->dropColumn(['source', 'consumed_at']);
        });
    }
};
