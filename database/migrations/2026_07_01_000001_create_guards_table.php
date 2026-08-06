<?php

// MIGRATION: guards table — ang mga guard account (bantay sa gate).
// Hiwalay ito sa admins at users, na may sariling guard ('guard').
// Ginagawa ang mga ito sa pamamagitan ng GuardSeeder (php artisan db:seed).

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('guards', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->rememberToken();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('guards');
    }
};
