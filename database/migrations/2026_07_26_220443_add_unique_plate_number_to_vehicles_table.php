<?php

// MIGRATION: made plate_number UNIQUE in the vehicles table.
// The database no longer allows two vehicles
// to have the same plate number — this is the protection against duplicate plates
// (in addition to the check in VerifyDocumentController).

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
        Schema::table('vehicles', function (Blueprint $table) {
            $table->unique('plate_number');
        });
    }

    public function down(): void
    {
        Schema::table('vehicles', function (Blueprint $table) {
            $table->dropUnique(['plate_number']);
        });
    }
};
