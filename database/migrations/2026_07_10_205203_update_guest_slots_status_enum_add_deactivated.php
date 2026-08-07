<?php

// MIGRATION: added 'DEACTIVATED' to the status ENUM of guest_slots.
// When a slot is deactivated, its QR can no longer be used at the gate.
// (SQLite check: SQLite cannot ALTER an ENUM, so it is skipped.)

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            DB::statement("ALTER TABLE guest_slots MODIFY COLUMN status ENUM('OCCUPIED', 'EMPTY', 'DEACTIVATED') NOT NULL DEFAULT 'EMPTY'");
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            DB::statement("ALTER TABLE guest_slots MODIFY COLUMN status ENUM('OCCUPIED', 'EMPTY') NOT NULL DEFAULT 'EMPTY'");
        }
    }
};
