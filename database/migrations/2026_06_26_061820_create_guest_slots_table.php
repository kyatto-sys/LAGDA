<?php

// MIGRATION: guest_slots table — ang mga pwesto para sa mga bisita.
// Bawat slot ay may unique na slot_code (hal. GUEST-001). Ang status:
// 'EMPTY' (walang naka-assign), 'OCCUPIED' (may bisita na), o
// 'DEACTIVATED' (na-disable ng admin). Idinagdag ang qr_code sa ibang migration.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('guest_slots', function (Blueprint $table) {
            $table->id();
            $table->string('slot_code')->unique();
            $table->string('guest_name')->nullable();
            $table->string('status')->default('EMPTY');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('guest_slots');
    }
};
