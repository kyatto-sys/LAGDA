<?php

use App\Models\EntryRecord;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Support\Facades\Mail;

// STRESS TEST: 2000 vehicles/day.
//
// Seeds 2000 students + vehicles + a month of entry traffic (2000 entries/day)
// and runs the two heaviest paths — the daily sticker reminder command and the
// admin dashboard's monthly aggregation — asserting both finish within sane
// time limits. Mail is faked so no SMTP is involved.
test('system handles 2000 vehicles/day without timing out', function () {
    Mail::fake();

    $today = now();

    // 2000 students (factory is fine for users — unique sr_code/email pools are large).
    $userIds = [];
    for ($i = 0; $i < 2000; $i++) {
        $userIds[] = User::factory()->create()->id;
    }

    // 2000 vehicles, all expiring within the 15-day window so the reminder
    // command actually has work to do. Insert directly to avoid the factory's
    // 999-value unique sticker pool exhausting at this volume.
    $vehicleRows = [];
    for ($i = 0; $i < 2000; $i++) {
        $vehicleRows[] = [
            'user_id' => $userIds[$i],
            'vehicle_type' => ['Motorcycle', 'Car', 'SUV', 'Van'][$i % 4],
            'sticker_number' => 'S' . $today->format('y') . '-' . str_pad((string) ($i + 1), 5, '0', STR_PAD_LEFT),
            'plate_number' => 'ABC-' . $i,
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

    // 2000 entries/day for the whole current month (dashboard stress).
    $rows = [];
    $daysInMonth = $today->daysInMonth;
    for ($day = 1; $day <= $daysInMonth; $day++) {
        for ($i = 0; $i < 2000; $i++) {
            $rows[] = [
                'sr_code' => '23-' . str_pad((string) ($i + 1), 5, '0', STR_PAD_LEFT),
                'full_name' => 'Student ' . $i,
                'dept' => 'CICS',
                'vehicle_type' => ['Motorcycle', 'Car', 'SUV', 'Van'][$i % 4],
                'plate_number' => 'ABC-' . $i,
                'entry_date' => $today->copy()->setDay($day)->toDateString(),
                'entry_time' => '08:00:00',
                'sticker_no' => 'S' . $today->format('y') . '-' . str_pad((string) (($i % 999) + 1), 3, '0', STR_PAD_LEFT),
                'sticker_validity' => $today->copy()->addDays(30)->toDateString(),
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

    // --- Sticker reminder command ---
    $start = microtime(true);
    \Illuminate\Support\Facades\Artisan::call('sticker:remind');
    $reminderSeconds = microtime(true) - $start;

    // --- Dashboard monthly aggregation (replicate controller logic) ---
    $year = $today->year;
    $month = $today->month;
    $start = microtime(true);
    $dailyLogs = EntryRecord::excludeGuests()
        ->whereYear('entry_date', $year)
        ->whereMonth('entry_date', $month)
        ->get(['entry_date'])
        ->groupBy(fn ($r) => (int) $r->entry_date->format('j'))
        ->map(fn ($rs) => $rs->count());
    $typeCounts = EntryRecord::excludeGuests()
        ->whereYear('entry_date', $year)
        ->whereMonth('entry_date', $month)
        ->selectRaw('vehicle_type, COUNT(*) as count')
        ->groupBy('vehicle_type')
        ->pluck('count', 'vehicle_type');
    $dashboardSeconds = microtime(true) - $start;

    // Report
    fwrite(STDERR, sprintf(
        "\n[STRESS] reminder=%.2fs dashboard=%.2fs vehicles=%d entries=%d\n",
        $reminderSeconds,
        $dashboardSeconds,
        Vehicle::count(),
        EntryRecord::count()
    ));

    // Thresholds (generous; SQLite in-memory is the test DB)
    expect($reminderSeconds)->toBeLessThan(120.0);
    expect($dashboardSeconds)->toBeLessThan(60.0);
    expect(Vehicle::count())->toBeGreaterThanOrEqual(2000);
    expect(EntryRecord::count())->toBeGreaterThanOrEqual(2000);
});