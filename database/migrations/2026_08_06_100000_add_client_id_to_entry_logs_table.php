<?php

// MIGRATION: dagdag na client_id sa entry_logs — ang pinakamahalagang
// column para sa OFFLINE SYNC. Ang Pi kiosk ang gumagawa ng sariling
// unique ID para sa bawat entry, kaya kahit maulit ang pag-upload
// (kasi nahinto ang network) ay HINDI magkakaroon ng duplicate.
// (Ginagamit ito ng SyncController bilang duplicate detector.)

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
