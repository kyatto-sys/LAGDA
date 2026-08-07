<?php

namespace Database\Seeders;

use App\Models\GuestSlot;
use Illuminate\Database\Seeder;
use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Writer\SvgWriter;
use Illuminate\Support\Facades\Crypt;

// SEEDER: GUEST SLOT — creates 20 guest slots (GUEST-001 to
// GUEST-020), each with its own ENCRYPTED QR code (guest|<code>).
// The admin assigns these slots to upcoming visitors.
class GuestSlotSeeder extends Seeder
{
    public function run(): void
    {
        for ($i = 0; $i < 20; $i++) {
            $code = 'GUEST-' . str_pad($i + 1, 3, '0', STR_PAD_LEFT);

            $qrData = Crypt::encryptString('guest|' . $code);
            $result = (new Builder(
                data: $qrData,
                writer: new SvgWriter(),
                size: 200,
            ))->build();

            GuestSlot::create([
                'slot_code' => $code,
                'status' => 'EMPTY',
                'qr_code' => $result->getString(),
            ]);
        }
    }
}
