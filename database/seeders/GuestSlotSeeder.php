<?php

namespace Database\Seeders;

use App\Models\GuestSlot;
use Illuminate\Database\Seeder;

class GuestSlotSeeder extends Seeder
{
    public function run(): void
    {
        $codes = [];
        for ($i = 0; $i < 20; $i++) {
            do {
                $code = 'SLOT-' . strtoupper(substr(md5(uniqid()), 0, 6));
            } while (in_array($code, $codes));
            $codes[] = $code;

            GuestSlot::create([
                'slot_code' => $code,
                'status' => 'EMPTY',
            ]);
        }
    }
}
