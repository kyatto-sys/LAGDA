<?php

// MIGRATION: added flag_reason to entry_records (the offline log).
// This is the reason why an entry was flagged (e.g., 'Expired sticker').
// (EntryLog already had this from the start.)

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