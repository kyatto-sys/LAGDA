<?php

// MIGRATION: registration_requests table — the student applications.
// Type: 'registration' / 'renewal' (plus: 'additional_vehicle' in another migration).
// Status: 'pending' -> 'approved' or 'rejected'.
// The documents and form_data are JSON (array of file paths and form answers).
// (user_id was made nullable in another migration — because the first
// registration happens before the student even has an account.)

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