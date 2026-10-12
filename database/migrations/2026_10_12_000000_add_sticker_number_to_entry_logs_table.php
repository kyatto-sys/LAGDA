<?php

// MIGRATION: add sticker_number to entry_logs.
//
// The student dashboard reads its recent entry logs from entry_logs and
// shows each row's sticker number. The table had no sticker column, so the
// view fell back to the log's `vehicle` relation — a HasOneThrough that
// always returns the student's FIRST vehicle. A student with an additional
// vehicle therefore saw the wrong sticker on the newer vehicle's entries.
// Saving the scanned sticker on the row itself fixes every entry path
// (guard scan, kiosk API, Pi sync, YOLO) with one column.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('entry_logs', function (Blueprint $table) {
            $table->string('sticker_number')->nullable()->after('vehicle_type');
        });
    }

    public function down(): void
    {
        Schema::table('entry_logs', function (Blueprint $table) {
            $table->dropColumn('sticker_number');
        });
    }
};
