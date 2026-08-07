<?php

// MIGRATION: entry_logs table — the ONLINE entry log.
// This is created when someone scans directly in the guard's browser,
// and it is also the source of the guard's "records" and flagged entries.
// (scanned_at, source, consumed_at, and client_id were added
// in later migrations.)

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
        Schema::create('entry_logs', function (Blueprint $table) {
            $table->id();
            $table->string('sr_code');
            $table->string('full_name');
            $table->string('department')->nullable();
            $table->string('vehicle_type')->nullable();
            $table->string('flag_reason')->nullable();
            $table->boolean('is_flagged')->default(false);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('entry_logs');
    }
};
