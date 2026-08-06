<?php

namespace Database\Seeders;

use App\Models\EntryLog;
use Illuminate\Database\Seeder;

// SEEDER: ENTRY LOG — gumagawa ng mga pekeng "online" entry logs.
// 5 pekeng estudyante x 10 entries = 50 logs na may random na petsa,
// para may laman ang records page at dashboard charts sa development.
class EntryLogSeeder extends Seeder
{
    public function run(): void
    {
        $logs = [
            ['sr_code' => 'CICS-2024-001', 'full_name' => 'Juan Dela Cruz', 'department' => 'CICS', 'vehicle_type' => 'Car'],
            ['sr_code' => 'CICS-2024-002', 'full_name' => 'Maria Santos', 'department' => 'CICS', 'vehicle_type' => 'Motorcycle'],
            ['sr_code' => 'CABE-2024-010', 'full_name' => 'Pedro Reyes', 'department' => 'CABE', 'vehicle_type' => 'Car'],
            ['sr_code' => 'CEAS-2024-015', 'full_name' => 'Ana Gonzales', 'department' => 'CEAS', 'vehicle_type' => 'Tricycle'],
            ['sr_code' => 'CTHBM-2024-022', 'full_name' => 'Jose Garcia', 'department' => 'CTHBM', 'vehicle_type' => 'Car'],
        ];

        foreach ($logs as $log) {
            for ($i = 0; $i < 10; $i++) {
                $date = now()->subDays($i * 2 + rand(0, 1))->subHours(rand(1, 8));
                EntryLog::create([
                    'sr_code'      => $log['sr_code'],
                    'full_name'    => $log['full_name'],
                    'department'   => $log['department'],
                    'vehicle_type' => $log['vehicle_type'],
                    'is_flagged'   => false,
                    'scanned_at'   => $date,
                    'created_at'   => $date,
                    'updated_at'   => $date,
                ]);
            }
        }
    }
}
