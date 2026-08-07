<?php

// MIGRATION: added qr_code to the guest_slots table.
// Each guest slot has its own QR (a text format that must be
// TEXT because the content is SVG) — its content is `guest|<slot_code>`
// and is encrypted once it is in use at the gate.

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
        Schema::table('guest_slots', function (Blueprint $table) {
            $table->text('qr_code')->nullable()->after('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('guest_slots', function (Blueprint $table) {
            $table->dropColumn('qr_code');
        });
    }
};
