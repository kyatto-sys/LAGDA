<?php

// MIGRATION: entry_logs table — ang ONLINE na tala ng pagpasok.
// Ito ang ginagawa kapag may direktang nag-scan sa browser ng guard,
// at ang pinagmumulan din ng "records" ng guard at ng flagged entries.
// (Ang scanned_at, source, consumed_at, at client_id ay idinagdag
// sa mga sumunod na migration.)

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
