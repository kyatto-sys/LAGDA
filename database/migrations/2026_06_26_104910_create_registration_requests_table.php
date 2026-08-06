<?php

// MIGRATION: registration_requests table — ang mga application ng estudyante.
// Type: 'registration' / 'renewal' (dagdag: 'additional_vehicle' sa ibang migration).
// Status: 'pending' -> 'approved' o 'rejected'.
// Ang documents at form_data ay JSON (array ng file paths at ng mga sagot sa form).
// (Ang user_id ay ginawang nullable sa ibang migration — kasi ang unang
// registration ay ginagawa bago pa magkaroon ng account ang estudyante.)

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('registration_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->enum('type', ['registration', 'renewal']);
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
            $table->json('documents')->nullable(); // stores array of {label, path, type}
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('registration_requests');
    }
};