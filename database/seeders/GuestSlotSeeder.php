<?php

namespace Database\Seeders;

use App\Models\GuestSlot;
use Illuminate\Database\Seeder;
use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Writer\SvgWriter;
use Illuminate\Support\Facades\Crypt;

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
