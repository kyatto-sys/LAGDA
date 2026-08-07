<?php

// MIGRATION: backfills the qr_code of all guest slots.
// Each slot's QR is `Crypt::encryptString('guest|' . slot_code)`
// rendered as SVG. (The QR content is ENCRYPTED — it cannot
// be read just like that without the server's key.)

use Illuminate\Database\Migrations\Migration;
use App\Models\GuestSlot;
use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Writer\SvgWriter;
use Illuminate\Support\Facades\Crypt;

return new class extends Migration
{
    public function up(): void
    {
        $slots = GuestSlot::whereNull('qr_code')->orWhere('qr_code', '')->get();

        foreach ($slots as $slot) {
            $qrData = Crypt::encryptString('guest|' . $slot->slot_code);
            $result = (new Builder(
                data: $qrData,
                writer: new SvgWriter(),
                size: 200,
            ))->build();

            $slot->update(['qr_code' => $result->getString()]);
        }
    }

    public function down(): void {}
};
