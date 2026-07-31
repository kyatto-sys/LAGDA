<?php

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
