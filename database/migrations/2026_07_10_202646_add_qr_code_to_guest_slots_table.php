<?php

// MIGRATION: dagdag na qr_code sa guest_slots table.
// Bawat guest slot ay may sariling QR (text format na kailangang
// TEXT dahil SVG ang laman) — ang laman nito ay `guest|<slot_code>`
// na naka-encrypt kapag nagagamit na sa gate.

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
