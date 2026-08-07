<?php

// MIGRATION: guest_slots table — the slots for guests.
// Each slot has a unique slot_code (e.g., GUEST-001). The status:
// 'EMPTY' (nothing assigned), 'OCCUPIED' (has a guest), or
// 'DEACTIVATED' (disabled by the admin). The qr_code was added in another migration.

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
