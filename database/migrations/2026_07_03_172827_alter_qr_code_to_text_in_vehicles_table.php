<?php

// MIGRATION: changed qr_code to TEXT in the vehicles table.
// WHY? The QR code is stored as LARGE SVG text (thousands of
// characters) — it doesn't fit in the default string(255).

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vehicles', function (Blueprint $table) {
            $table->text('qr_code')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('vehicles', function (Blueprint $table) {
            $table->string('qr_code')->nullable()->change();
        });
    }
};
