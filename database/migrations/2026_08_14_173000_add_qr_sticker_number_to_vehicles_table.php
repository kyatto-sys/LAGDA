<?php

// MIGRATION: added qr_sticker_number to the vehicles table.
// Tracks which sticker number the current qr_code was generated with, so the
// QR is only regenerated when the sticker number actually changes
// (e.g. renewal with a new auto-incremented sticker, or admin update).

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vehicles', function (Blueprint $table) {
            $table->string('qr_sticker_number')->nullable()->after('qr_code');
        });
    }

    public function down(): void
    {
        Schema::table('vehicles', function (Blueprint $table) {
            $table->dropColumn('qr_sticker_number');
        });
    }
};
