<?php

// MIGRATION: ginawang STRING ang vehicle_type sa entry_records.
// BAKIT? Ang ENUM ay mahigpit (Car/Motorcycle/Tricycle lang), pero ang
// kiosk ay maaaring magpadala ng iba pang uri ng sasakyan. Ang string
// ay mas flexible at hindi mag-e-error sa ganoong kaso.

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
