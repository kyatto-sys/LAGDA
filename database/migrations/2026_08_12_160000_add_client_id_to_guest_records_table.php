<?php

// MIGRATION: added client_id to guest_records — so the Pi's offline
// guest entries can be deduplicated on upload (same as entry_logs).
// Old guest rows (created live by apiLookup) keep client_id = NULL.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('guest_records', function (Blueprint $table) {
            $table->string('client_id')->nullable()->unique()->after('entry_time');
        });
    }

    public function down(): void
    {
        Schema::table('guest_records', function (Blueprint $table) {
            $table->dropUnique(['client_id']);
            $table->dropColumn('client_id');
        });
    }
};