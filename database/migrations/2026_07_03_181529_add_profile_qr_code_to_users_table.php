<?php

// MIGRATION: dagdag na profile_qr_code sa users table.
// Ang PROFILE QR ay isang hiwalay na QR ng ESTUDYANTE mismo (hindi ng
// sasakyan) — ang laman ay encrypted JSON ng pangalan, sr_code, at
// plate number. Ginagamit ito kapag walang vehicle QR (bagong estudyante).

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->text('profile_qr_code')->nullable()->after('photo');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('profile_qr_code');
        });
    }
};
