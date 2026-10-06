<?php

// MIGRATION: vehicles.vehicle_type becomes nullable.
// WHY? Removing a vehicle now ERASES everything that describes it — plate,
// model, colour, QR and type all go — so only the tombstone the gate needs
// survives. vehicle_type was the one column left NOT NULL, which forced a
// fabricated value onto a row that is supposed to say nothing.
// The entry_records copy is untouched: that is history, not the vehicle.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vehicles', function (Blueprint $table) {
            $table->string('vehicle_type')->nullable()->change();
        });
    }

    public function down(): void
    {
        // Cannot restore NOT NULL without inventing a type for rows already
        // wiped, so put back the value every live vehicle is issued and let
        // MySQL reject anything left empty.
        DB::table('vehicles')->whereNull('vehicle_type')->update(['vehicle_type' => 'Car']);

        Schema::table('vehicles', function (Blueprint $table) {
            $table->string('vehicle_type')->nullable(false)->change();
        });
    }
};
