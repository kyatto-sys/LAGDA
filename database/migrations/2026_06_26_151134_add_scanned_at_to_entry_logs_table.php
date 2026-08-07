<?php

// MIGRATION: added scanned_at (timestamp) to entry_logs.
// This is the ACTUAL time the QR was scanned — separate from created_at
// so we have control over when it is recorded (especially for synced entries).

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('entry_logs', function (Blueprint $table) {
            $table->timestamp('scanned_at')->nullable()->after('is_flagged');
        });
    }

    public function down(): void
    {
        Schema::table('entry_logs', function (Blueprint $table) {
            $table->dropColumn('scanned_at');
        });
    }
};
