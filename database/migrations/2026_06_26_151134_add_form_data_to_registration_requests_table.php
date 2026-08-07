<?php

// MIGRATION: added form_data (JSON) to registration_requests.
// ALL of the student's form answers are saved here
// (name, address, plate number, etc.) — so even if the student
// has no account yet, the admin can still see the full details.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('registration_requests', function (Blueprint $table) {
            $table->json('form_data')->nullable()->after('documents');
        });
    }

    public function down(): void
    {
        Schema::table('registration_requests', function (Blueprint $table) {
            $table->dropColumn('form_data');
        });
    }
};
