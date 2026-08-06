<?php

// MIGRATION: nilinis ang lahat ng qr_code sa vehicles table.
// Ginawa ito nang baguhin natin ang QR format — ang mga lumang QR
// ay hindi na tugma, kaya tinanggal para mabuo uli ang mga bago
// (awtomatikong mabubuo kapag binisita ng estudyante ang QR page).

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
