<?php

// MIGRATION: added plate_number to entry_records (the offline/permanent log).
//
// The admin Manage Records list shows the PLATE NUMBER instead of the
// vehicle type, but entry_records only ever stored the type. The plate is
// snapshotted here at scan time for the same reason vehicle_type is:
// history must not change when the vehicle is later edited or removed.
//
// Existing rows are backfilled from vehicles via the sticker number
// (entry_records.sticker_no = vehicles.sticker_number).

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
        Schema::table('entry_records', function (Blueprint $table) {
            $table->string('plate_number')->nullable()->after('vehicle_type');
        });

        // Backfill what we can. Done in PHP (not one big JOIN UPDATE) so the
        // migration runs the same on MySQL (dev/prod) and SQLite (tests).
        if (Schema::hasTable('vehicles')) {
            $plates = \Illuminate\Support\Facades\DB::table('vehicles')
                ->whereNotNull('sticker_number')
                ->whereNotNull('plate_number')
                ->pluck('plate_number', 'sticker_number');

            foreach ($plates as $sticker => $plate) {
                \Illuminate\Support\Facades\DB::table('entry_records')
                    ->where('sticker_no', $sticker)
                    ->whereNull('plate_number')
                    ->update(['plate_number' => $plate]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('entry_records', function (Blueprint $table) {
            $table->dropColumn('plate_number');
        });
    }
};
