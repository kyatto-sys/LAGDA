<?php

// MIGRATION: dagdag na 'additional_vehicle' sa type ENUM ng registration_requests.
// (Tandaan: para sa SQLite — ginagamit sa tests — hindi kaya ng SQLite ang
// ALTER ng ENUM, kaya may check na `if (DB::getDriverName() !== 'sqlite')`.)

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            DB::statement("ALTER TABLE registration_requests MODIFY COLUMN type ENUM('registration', 'renewal', 'additional_vehicle') NOT NULL");
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            DB::statement("ALTER TABLE registration_requests MODIFY COLUMN type ENUM('registration', 'renewal') NOT NULL");
        }
    }
};
