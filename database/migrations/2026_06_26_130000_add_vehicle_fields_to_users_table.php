<?php

// MIGRATION: added sr_code and sticker_no to the users table.
// - sr_code: the student's school ID number (e.g., 23-64458) — unique
// - sticker_no: the student's current sticker number
// (The profile qr_code was added in another migration.)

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
