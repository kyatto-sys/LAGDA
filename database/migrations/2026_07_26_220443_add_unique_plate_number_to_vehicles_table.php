<?php

// MIGRATION: ginawang UNIQUE ang plate_number sa vehicles table.
// Hindi na pinapayagan ng database na magkaroon ng dalawang sasakyan
// ang may parehong plate number — ito ang proteksyon sa duplicate plates
// (bilang karagdagan sa check na nasa VerifyDocumentController).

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
