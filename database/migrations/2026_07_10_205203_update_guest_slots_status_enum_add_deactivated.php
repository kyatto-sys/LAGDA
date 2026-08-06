<?php

// MIGRATION: dagdag na 'DEACTIVATED' sa status ENUM ng guest_slots.
// Kapag na-deactivate ang isang slot, hindi na magagamit ang QR nito sa gate.
// (SQLite check: hindi kaya ng SQLite ang ALTER ENUM, kaya tinatanggihan.)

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
