<?php

// MIGRATION: vehicles table — ang mga sasakyan ng mga estudyante.
// Ang sticker_number (hal. S26-001) at qr_code (encrypted QR data) ay
// itinatalaga ng admin kapag na-approve ang registration.
// Ang valid_until ay ang petsa ng expiry ng sticker (1 taon).

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vehicles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('vehicle_type');
            $table->string('sticker_number')->nullable();
            $table->string('plate_number')->nullable();
            $table->string('model')->nullable();
            $table->string('color')->nullable();
            $table->string('status')->default('pending');
            $table->string('qr_code')->nullable();
            $table->date('valid_until')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicles');
    }
};
