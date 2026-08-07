<?php

// MIGRATION: removed entry_status from entry_records.
// This column is no longer used (the status is now based
// on sticker_validity and flag_reason), so the table was cleaned up.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('entry_records', function (Blueprint $table) {
            $table->dropColumn('entry_status');
        });
    }

    public function down(): void
    {
        Schema::table('entry_records', function (Blueprint $table) {
            $table->string('entry_status');
        });
    }
};
