<?php

// MIGRATION: cleared all qr_code values in the vehicles table.
// This was done when we changed the QR format — the old QRs
// are no longer compatible, so they were removed so new ones can be built again
// (they regenerate automatically when the student visits the QR page).

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('vehicles')->update(['qr_code' => null]);
    }

    public function down(): void
    {
        // QR codes will be regenerated when students visit the QR page
    }
};
