<?php

// MIGRATION: split the guest's full name into first and last name on the
// guest_slots table, so the admin assigns them as two fields instead of one.
// The guest_name column is kept and populated as "first last" so the Pi
// kiosk and guard scan logic (which read $slot->guest_name as full_name)
// continue to work unchanged.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('guest_slots', function (Blueprint $table) {
            $table->string('first_name')->nullable()->after('slot_code');
            $table->string('last_name')->nullable()->after('first_name');
        });
    }

    public function down(): void
    {
        Schema::table('guest_slots', function (Blueprint $table) {
            $table->dropColumn(['first_name', 'last_name']);
        });
    }
};
