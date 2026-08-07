<?php

// MIGRATION: added profile_qr_code to the users table.
// The PROFILE QR is a separate QR of the STUDENT himself (not the
// vehicle) — its content is encrypted JSON of the name, sr_code, and
// plate number. It is used when there is no vehicle QR (new student).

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
