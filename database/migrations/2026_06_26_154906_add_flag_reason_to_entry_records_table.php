<?php

// MIGRATION: dagdag na flag_reason sa entry_records (ang offline na tala).
// Ito ang dahilan kung bakit na-flag ang isang entry (hal. 'Expired sticker').
// (Sa EntryLog ay mayroon na ito mula sa simula.)

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('entry_records', function (Blueprint $table) {
            $table->string('flag_reason')->nullable()->after('sticker_validity');
        });
    }

    public function down(): void
    {
        Schema::table('entry_records', function (Blueprint $table) {
            $table->dropColumn('flag_reason');
        });
    }
};