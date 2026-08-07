<?php

// MIGRATION: changed the slot_code format to the 'GUEST-001' style
// and regenerated the QR codes (because the codes changed).
// This change makes the format of all guest slots uniform.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Writer\SvgWriter;
use Illuminate\Support\Facades\Crypt;

return new class extends Migration
{
    public function up(): void
    {
        $slots = DB::table('guest_slots')->orderBy('id')->get();

        foreach ($slots as $index => $slot) {
            $newCode = 'GUEST-' . str_pad($index + 1, 3, '0', STR_PAD_LEFT);

            $qrData = Crypt::encryptString('guest|' . $newCode);
            $result = (new Builder(
                data: $qrData,
                writer: new SvgWriter(),
                size: 200,
            ))->build();

            DB::table('guest_slots')
                ->where('id', $slot->id)
                ->update([
                    'slot_code' => $newCode,
                    'qr_code' => $result->getString(),
                ]);
        }
    }

    public function down(): void {}
};
