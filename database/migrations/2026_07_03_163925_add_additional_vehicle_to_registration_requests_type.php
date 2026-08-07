<?php

// MIGRATION: added 'additional_vehicle' to the type ENUM of registration_requests.
// (Note: for SQLite — used in tests — SQLite cannot
// ALTER an ENUM, so there is a check: `if (DB::getDriverName() !== 'sqlite')`.)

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
