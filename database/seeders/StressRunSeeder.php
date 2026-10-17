<?php

namespace Database\Seeders;

use App\Models\EntryRecord;
use App\Models\Vehicle;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

// TEMPORARY seeder for the 2000-vehicle/day stress run on the real dev DB.
// Seeds 2000 students ("test data 1" ... "test data 2000") with staggered
// registration dates (past 12 months) and sticker expiration = registration + 1 year.
// Also seeds entry traffic for each registration date up to today.
// Deletes itself after use — data is KEPT in the database.
class StressRunSeeder extends Seeder
{
    public function run(): void
    {
        $today = now();
        $marker = 'TEST-';

        // Clean up any leftovers from a previous run.
        DB::table('entry_records')->where('sr_code', 'like', $marker . '%')->delete();
        Vehicle::where('sticker_number', 'like', $marker . '%')->delete();
        DB::table('users')->where('sr_code', 'like', $marker . '%')->delete();

        // 2000 students with staggered registration dates (past 365 days).
        $userIds = [];
        $hashedPw = Hash::make('password');
        for ($i = 0; $i < 2000; $i++) {
            // Registration date between 365 days ago and today.
            $regDate = now()->subDays(rand(0, 365))->startOfDay();
            // Sticker expires exactly 1 year after registration.
            $expiresAt = $regDate->copy()->addYear();

            $userIds[] = DB::table('users')->insertGetId([
                'name'            => 'test data ' . ($i + 1),
                'email'           => 'test' . ($i + 1) . '@example.com',
                'sr_code'         => $marker . str_pad((string) ($i + 1), 5, '0', STR_PAD_LEFT),
                'password'        => $hashedPw,
                'department'      => 'CICS',
                'is_active'       => true,
                'setup_completed' => true,
                'email_verified_at' => $regDate,
                'expiration_date' => $expiresAt->toDateString(),
                'created_at'      => $regDate,
                'updated_at'      => $regDate,
            ]);
        }

        // 2000 vehicles, one per student.
        $vehicleRows = [];
        for ($i = 0; $i < 2000; $i++) {
            $vehicleRows[] = [
                'user_id'              => $userIds[$i],
                'vehicle_type'         => ['Motorcycle', 'Car', 'SUV', 'Van'][$i % 4],
                'sticker_number'       => $marker . str_pad((string) ($i + 1), 5, '0', STR_PAD_LEFT),
                'plate_number'         => 'TEST-' . $i,
                'model'                => 'Model',
                'color'                => 'Red',
                'status'               => 'approved',
                'valid_until'          => $userIds[$i] !== null
                    ? DB::table('users')->where('id', $userIds[$i])->value('expiration_date')
                    : $today->copy()->addYear()->toDateString(),
                'sticker_reminder_sent_at' => null,
                'created_at'           => now(),
                'updated_at'           => now(),
            ];
            if (count($vehicleRows) >= 500) {
                Vehicle::insert($vehicleRows);
                $vehicleRows = [];
            }
        }
        if (count($vehicleRows) > 0) {
            Vehicle::insert($vehicleRows);
        }

        // Entry traffic: varied count per registration date, only up to today.
        $totalEntries = 0;
        for ($i = 0; $i < 2000; $i++) {
            $regDate = DB::table('users')
                ->where('id', $userIds[$i])
                ->value('created_at');
            $regDay = \Carbon\Carbon::parse($regDate)->startOfDay();
            $todayStart = $today->startOfDay();

            // Only create entries from registration date up to today.
            if ($regDay > $todayStart) {
                continue;
            }

            $daysDiff = $regDay->diffInDays($todayStart);
            // Varied entries per day: 1-5 entries per day since registration.
            $entriesForThisUser = rand(1, min(5, $daysDiff + 1));

            for ($j = 0; $j < $entriesForThisUser; $j++) {
                $entryDay = $regDay->copy()->addDays(rand(0, $daysDiff));
                EntryRecord::insert([
                    'sr_code'          => $marker . str_pad((string) ($i + 1), 5, '0', STR_PAD_LEFT),
                    'full_name'        => 'test data ' . ($i + 1),
                    'dept'             => 'CICS',
                    'vehicle_type'     => ['Motorcycle', 'Car', 'SUV', 'Van'][$i % 4],
                    'plate_number'     => 'TEST-' . $i,
                    'entry_date'       => $entryDay->toDateString(),
                    'entry_time'       => sprintf('%02d:%02d:%02d', rand(6, 20), rand(0, 59), rand(0, 59)),
                    'sticker_no'       => $marker . str_pad((string) ($i + 1), 5, '0', STR_PAD_LEFT),
                    'sticker_validity' => 'Valid',
                    'flag_reason'      => null,
                    'created_at'       => $entryDay,
                    'updated_at'       => $entryDay,
                ]);
                $totalEntries++;
            }
        }

        echo "DONE: Seeded 2000 users (test data 1 - 2000), 2000 vehicles, $totalEntries entries.\n";
        echo "Registration dates: past 365 days. Sticker expiration: registration + 1 year.\n";
        echo "Data KEPT in database.\n";
    }
}