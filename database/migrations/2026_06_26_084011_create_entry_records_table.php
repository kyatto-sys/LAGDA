<?php

// MIGRATION: entry_records table — the OFFLINE entry log.
// This is what the Pi kiosk sends to the server when it syncs.
// (Note: entry_status was removed in another migration, vehicle_type
// was changed to string, and client_id was added to prevent duplicates.)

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
        Schema::create('entry_records', function (Blueprint $table) {
            $table->id();
            $table->string('sr_code');
            $table->string('full_name');
            $table->string('dept');
            $table->enum('vehicle_type', ['Car', 'Motorcycle', 'Tricycle']);
            $table->date('entry_date');
            $table->time('entry_time');
            $table->string('entry_status');
            $table->string('sticker_no');
            $table->enum('sticker_validity', ['Valid', 'Invalid', 'Expired']);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('entry_records');
    }
};
