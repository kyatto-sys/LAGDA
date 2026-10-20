<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// The GUEST pass now carries the visitor's VEHICLE PLATE NUMBER, so the
// guard can match the vehicle at the gate to the pass being scanned — the
// plate shows on the Generate QR for Guest page (form + table), on the
// guard's scan card, and on the Pi kiosk's granted screen (via the sync
// payload). Nullable: slots assigned before this column existed keep
// working and simply show no plate until they are returned and re-assigned.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('guest_slots', function (Blueprint $table) {
            $table->string('plate_number')->nullable()->after('guest_name');
        });
    }

    public function down(): void
    {
        Schema::table('guest_slots', function (Blueprint $table) {
            $table->dropColumn('plate_number');
        });
    }
};
