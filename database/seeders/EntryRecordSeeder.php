<?php

namespace Database\Seeders;

use App\Models\EntryRecord;
use Illuminate\Database\Seeder;

class EntryRecordSeeder extends Seeder
{
    public function run(): void
    {
        $records = [
            ['sr_code' => 'CICS-2024-001', 'full_name' => 'Juan Dela Cruz', 'dept' => 'CICS', 'vehicle_type' => 'Car', 'entry_status' => 'In', 'sticker_no' => 'STK-2026-001', 'sticker_validity' => 'Valid'],
            ['sr_code' => 'CICS-2024-002', 'full_name' => 'Maria Santos', 'dept' => 'CICS', 'vehicle_type' => 'Motorcycle', 'entry_status' => 'In', 'sticker_no' => 'STK-2026-002', 'sticker_validity' => 'Valid'],
            ['sr_code' => 'CABE-2024-010', 'full_name' => 'Pedro Reyes', 'dept' => 'CABE', 'vehicle_type' => 'Car', 'entry_status' => 'Out', 'sticker_no' => 'STK-2026-003', 'sticker_validity' => 'Expired'],
            ['sr_code' => 'CEAS-2024-015', 'full_name' => 'Ana Gonzales', 'dept' => 'CEAS', 'vehicle_type' => 'Tricycle', 'entry_status' => 'In', 'sticker_no' => 'STK-2026-004', 'sticker_validity' => 'Valid'],
            ['sr_code' => 'CTHBM-2024-022', 'full_name' => 'Jose Garcia', 'dept' => 'CTHBM', 'vehicle_type' => 'Car', 'entry_status' => 'In', 'sticker_no' => 'STK-2026-005', 'sticker_validity' => 'Invalid'],
            ['sr_code' => 'CICS-2024-008', 'full_name' => 'Elena Fernandez', 'dept' => 'CICS', 'vehicle_type' => 'Motorcycle', 'entry_status' => 'Out', 'sticker_no' => 'STK-2026-006', 'sticker_validity' => 'Valid'],
            ['sr_code' => 'CABE-2024-033', 'full_name' => 'Carlos Lim', 'dept' => 'CABE', 'vehicle_type' => 'Car', 'entry_status' => 'In', 'sticker_no' => 'STK-2026-007', 'sticker_validity' => 'Valid'],
            ['sr_code' => 'CEAS-2024-007', 'full_name' => 'Sofia Reyes', 'dept' => 'CEAS', 'vehicle_type' => 'Motorcycle', 'entry_status' => 'In', 'sticker_no' => 'STK-2026-008', 'sticker_validity' => 'Expired'],
            ['sr_code' => 'CTHBM-2024-019', 'full_name' => 'Mateo Cruz', 'dept' => 'CTHBM', 'vehicle_type' => 'Car', 'entry_status' => 'Out', 'sticker_no' => 'STK-2026-009', 'sticker_validity' => 'Valid'],
            ['sr_code' => 'CICS-2024-045', 'full_name' => 'Isabella Torres', 'dept' => 'CICS', 'vehicle_type' => 'Tricycle', 'entry_status' => 'In', 'sticker_no' => 'STK-2026-010', 'sticker_validity' => 'Valid'],
        ];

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
