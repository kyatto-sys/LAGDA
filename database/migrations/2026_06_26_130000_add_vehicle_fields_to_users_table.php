<?php

// MIGRATION: dagdag na sr_code at sticker_no sa users table.
// - sr_code: ang school ID number ng estudyante (hal. 23-64458) — unique
// - sticker_no: ang kasalukuyang sticker number ng estudyante
// (Ang qr_code ng profile ay idinagdag sa ibang migration.)

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('sr_code')->nullable()->unique()->after('id');
            $table->string('sticker_no')->nullable()->after('department');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['sr_code', 'sticker_no']);
        });
    }
};
