<?php

namespace Database\Seeders;

use App\Models\EntryRecord;
use Illuminate\Database\Seeder;

// SEEDER: ENTRY RECORD — naglalagay ng mga pekeng "offline" entry records.
// (TANDAAN: ang $records array ay walang laman ngayon, kaya wala itong
// nililikha — malamang naka-disable ito pansamantala. Hindi na ito
// ginagamit nang madalas kasi ang totoong records ay galing sa kiosk.)
class EntryRecordSeeder extends Seeder
{
    public function run(): void
    {
        $records = [];

        $dates = [];
        for ($d = 0; $d < 60; $d++) {
            $dates[] = now()->subDays($d)->format('Y-m-d');
        }

        foreach ($records as $base) {
            foreach (array_slice($dates, 0, rand(15, 30)) as $date) {
                EntryRecord::create([
                    'sr_code'          => $base['sr_code'],
                    'full_name'        => $base['full_name'],
                    'dept'             => $base['dept'],
                    'vehicle_type'     => $base['vehicle_type'],
                    'entry_date'       => $date,
                    'entry_time'       => sprintf('%02d:%02d:00', rand(6, 18), rand(0, 59)),
                    'entry_status'     => $base['entry_status'],
                    'sticker_no'       => $base['sticker_no'],
                    'sticker_validity' => $base['sticker_validity'],
                ]);
            }
        }
    }
}
