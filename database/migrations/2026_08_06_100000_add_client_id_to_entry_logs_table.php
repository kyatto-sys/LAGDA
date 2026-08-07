<?php

// MIGRATION: added client_id to entry_logs — the most important
// column for OFFLINE SYNC. The Pi kiosk generates its own
// unique ID for each entry, so even if the upload is repeated
// (because the network dropped), there will be NO duplicates.
// (SyncController uses it as a duplicate detector.)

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
        Schema::table('entry_logs', function (Blueprint $table) {
            // Pi-generated unique ID so offline entries can be uploaded
            // safely without duplicates when the network flakes mid-sync.
            $table->string('client_id')->nullable()->unique()->after('id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('entry_logs', function (Blueprint $table) {
            $table->dropColumn('client_id');
        });
    }
};
