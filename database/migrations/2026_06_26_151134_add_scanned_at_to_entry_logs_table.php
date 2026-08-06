<?php

// MIGRATION: dagdag na scanned_at (timestamp) sa entry_logs.
// Ito ang ACTUAL na oras na na-scan ang QR — hiwalay sa created_at
// para may kontrol tayo kung kailan itatala (lalo na sa synced entries).

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('entry_logs', function (Blueprint $table) {
            $table->timestamp('scanned_at')->nullable()->after('is_flagged');
        });
    }

    public function down(): void
    {
        Schema::table('entry_logs', function (Blueprint $table) {
            $table->dropColumn('scanned_at');
        });
    }
};
