<?php

// MIGRATION: erase what vehicles removed BEFORE now left behind.
// Until this point "Remove Vehicle" only set deleted_at, so a removed car
// kept its plate, model, colour, type and QR sitting in the table — the
// plate still held the UNIQUE index, which is exactly why approving a fresh
// application for that same plate blew up and dumped the admin at the home
// page. Removal now wipes the row down to the tombstone, and this catches
// up the rows already sitting there.
//
// The tombstone (id + sticker_number) is deliberately kept: /api/sync/students
// sends it as `deleted_vehicles` so the OFFLINE kiosk can drop the vehicle
// from its cache. Everything else — the parts that DESCRIBE the vehicle —
// is gone, along with the gate visits logged against that sticker.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        foreach (DB::table('vehicles')->whereNotNull('deleted_at')->get() as $vehicle) {
            $sticker = $vehicle->sticker_number;

            // The removed vehicle's own visits go with it — unless a LIVE
            // vehicle has since been issued that sticker, in which case those
            // rows describe the vehicle still on the road and must stay.
            if ($sticker && !DB::table('vehicles')
                ->whereNull('deleted_at')
                ->where('sticker_number', $sticker)
                ->exists()) {
                DB::table('entry_records')->where('sticker_no', $sticker)->delete();
            }

            DB::table('vehicles')->where('id', $vehicle->id)->update([
                'plate_number'      => null,
                'model'             => null,
                'color'             => null,
                'vehicle_type'      => null,
                'qr_code'           => null,
                'qr_sticker_number' => null,
                'valid_until'       => null,
            ]);
        }
    }

    public function down(): void
    {
        // Nothing to restore — erasing it for good is the whole point.
    }
};
