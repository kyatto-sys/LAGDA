<?php

// MIGRATION: backfill ng qr_code sa lahat ng guest slots.
// Ang QR ng bawat slot ay `Crypt::encryptString('guest|' . slot_code)`
// na nire-render bilang SVG. (Ang laman ng QR ay ENCRYPTED — hindi
// mababasa ng basta-basta kung walang susi ng server.)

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
