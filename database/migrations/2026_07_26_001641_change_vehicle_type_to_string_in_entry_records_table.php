<?php

// MIGRATION: changed vehicle_type to STRING in entry_records.
// WHY? The ENUM is strict (Car/Motorcycle/Tricycle only), but the
// kiosk may send other vehicle types. A string
// is more flexible and won't error out in that case.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('entry_records', function (Blueprint $table) {
            $table->string('vehicle_type')->change();
        });
    }

    public function down(): void
    {
        Schema::table('entry_records', function (Blueprint $table) {
            $table->enum('vehicle_type', ['Car', 'Motorcycle', 'Tricycle'])->change();
        });
    }
};
