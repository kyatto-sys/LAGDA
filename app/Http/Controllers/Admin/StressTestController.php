<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EntryRecord;
use App\Models\Vehicle;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

// STRESS TEST — runs the 2000-vehicle/day scenario on the live database and
// reports how long the two heaviest paths take. Seeds, times, then cleans up
// after itself so the database is left as it was.
class StressTestController extends Controller
{
    public function index(Request $request)
    {
        $results = null;

        if ($request->boolean('run')) {
            $results = $this->run();
        }

        return view('auth.admin_stress_test', compact('results'));
    }

    private function run(): array
    {
        $today = now();
        $marker = 'STRESS-';

        // Clean up any leftovers from a previous run.
        DB::table('entry_records')->where('sr_code', 'like', $marker . '%')->delete();
        Vehicle::where('sticker_number', 'like', $marker . '%')->delete();
        DB::table('users')->where('sr_code', 'like', $marker . '%')->delete();

        // 2000 students.
        $userIds = [];
        $hashedPw = Hash::make('password');
        for ($i = 0; $i < 2000; $i++) {
            $userIds[] = DB::table('users')->insertGetId([
                'name' => 'Stress User ' . $i,
                'email' => 'stress' . $i . '@example.com',
                'sr_code' => $marker . str_pad((string) ($i + 1), 5, '0', STR_PAD_LEFT),
                'password' => $hashedPw,
                'department' => 'CICS',
                'is_active' => true,
                'setup_completed' => true,
                'email_verified_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // 2000 vehicles, all inside the 15-day reminder window.
        $vehicleRows = [];
        for ($i = 0; $i < 2000; $i++) {
            $vehicleRows[] = [
                'user_id' => $userIds[$i],
                'vehicle_type' => ['Motorcycle', 'Car', 'SUV', 'Van'][$i % 4],
                'sticker_number' => $marker . str_pad((string) ($i + 1), 5, '0', STR_PAD_LEFT),
                'plate_number' => 'STR-' . $i,
                'model' => 'Model',
                'color' => 'Red',
                'status' => 'approved',
                'valid_until' => $today->copy()->addDays(($i % 15) + 1)->toDateString(),
                'sticker_reminder_sent_at' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ];
            if (count($vehicleRows) >= 500) {
                Vehicle::insert($vehicleRows);
                $vehicleRows = [];
            }
        }
        if (count($vehicleRows) > 0) {
            Vehicle::insert($vehicleRows);
        }

        // 2000 entries/day for the whole current month.
        $rows = [];
        $daysInMonth = $today->daysInMonth;
        for ($day = 1; $day <= $daysInMonth; $day++) {
            for ($i = 0; $i < 2000; $i++) {
                $rows[] = [
                    'sr_code' => $marker . str_pad((string) ($i + 1), 5, '0', STR_PAD_LEFT),
                    'full_name' => 'Stress User ' . $i,
                    'dept' => 'CICS',
                    'vehicle_type' => ['Motorcycle', 'Car', 'SUV', 'Van'][$i % 4],
                    'plate_number' => 'STR-' . $i,
                    'entry_date' => $today->copy()->setDay($day)->toDateString(),
                    'entry_time' => '08:00:00',
                    'sticker_no' => $marker . str_pad((string) (($i % 999) + 1), 5, '0', STR_PAD_LEFT),
                    'sticker_validity' => 'Valid',
                    'flag_reason' => null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
                if (count($rows) >= 1000) {
                    EntryRecord::insert($rows);
                    $rows = [];
                }
            }
        }
        if (count($rows) > 0) {
            EntryRecord::insert($rows);
        }

        $entriesSeeded = EntryRecord::count();

        // Time the sticker reminder query (the DB work the command does),
        // without sending real emails — the command's SMTP path would hit
        // Gmail's daily sending limit on production.
        $start = microtime(true);
        $reminderVehicles = Vehicle::query()
            ->with('user')
            ->whereNotNull('valid_until')
            ->whereDate('valid_until', '>=', $today->copy()->addDay()->toDateString())
            ->whereDate('valid_until', '<=', $today->copy()->addDays(15)->toDateString())
            ->get()
            ->filter(fn (Vehicle $v) => $v->user && $v->user->email)
            ->groupBy('user_id');
        $reminderSeconds = microtime(true) - $start;

        // Time the dashboard monthly aggregation.
        $year = $today->year;
        $month = $today->month;
        $start = microtime(true);
        EntryRecord::excludeGuests()
            ->whereYear('entry_date', $year)
            ->whereMonth('entry_date', $month)
            ->get(['entry_date'])
            ->groupBy(fn ($r) => (int) $r->entry_date->format('j'))
            ->map(fn ($rs) => $rs->count());
        EntryRecord::excludeGuests()
            ->whereYear('entry_date', $year)
            ->whereMonth('entry_date', $month)
            ->selectRaw('vehicle_type, COUNT(*) as count')
            ->groupBy('vehicle_type')
            ->pluck('count', 'vehicle_type');
        $dashboardSeconds = microtime(true) - $start;

        // Clean up.
        DB::table('entry_records')->where('sr_code', 'like', $marker . '%')->delete();
        Vehicle::where('sticker_number', 'like', $marker . '%')->delete();
        DB::table('users')->where('sr_code', 'like', $marker . '%')->delete();

        return [
            'vehicles' => 2000,
            'entries' => $entriesSeeded,
            'reminder_seconds' => round($reminderSeconds, 2),
            'dashboard_seconds' => round($dashboardSeconds, 2),
            'finished_at' => $today->format('M j, Y g:i A'),
        ];
    }
}
