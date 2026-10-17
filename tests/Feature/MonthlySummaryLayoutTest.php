<?php

// TEST: the monthly summary's LAYOUT — one calendar cell per day of the month,
// four stat tiles, two aligned card rows, and charts sized by their box rather
// than by a pixel width of their own (a fixed canvas is what used to push the
// page sideways on a narrow screen).

use App\Helpers\DeniedScan;
use App\Helpers\EntryFlag;
use App\Models\DeniedEntry;
use App\Models\EntryRecord;
use App\Models\EntryLog;
use Illuminate\Support\Facades\Hash;

beforeEach(function () {
    $this->admin = \App\Models\Admin::create([
        'name' => 'Layout Admin',
        'email' => 'layout-admin@lagda.edu',
        'password' => Hash::make('password'),
    ]);
    $this->actingAs($this->admin, 'admin');
});

/** Two entries on the 5th, one on the 11th — a month with something in it. */
function seedSummaryMonth(): void
{
    foreach ([5, 5, 11] as $day) {
        EntryRecord::create([
            'sr_code' => '23-9' . $day . '00', 'full_name' => 'Calendar Student',
            'dept' => 'CICS', 'vehicle_type' => 'Car',
            'entry_date' => now()->startOfMonth()->addDays($day - 1)->toDateString(),
            'entry_time' => '08:00:00',
            'sticker_no' => 'S26-900', 'sticker_validity' => 'Valid',
        ]);
    }
}

test('every day of the month gets its own calendar cell', function () {
    seedSummaryMonth();

    $html = $this->get(route('admin.dashboard'))->assertOk()->getContent();

    $days = now()->daysInMonth;
    // One cell per day (the trailing space stops the day-number, count and
    // label spans inside each cell from being counted as cells of their own),
    // plus the seven weekday headers.
    expect(substr_count($html, 'class="calendar-day '))->toBe($days);
    expect(substr_count($html, 'class="calendar-dow'))->toBe(7);

    // Two days hold vehicles; the rest say so quietly rather than shouting 0.
    // (Counted with the cell's own class in front: the sidebar's badge also
    // carries "is-empty" whenever there is nothing flagged.)
    expect(substr_count($html, 'calendar-day has-entries'))->toBe(2);
    expect(substr_count($html, 'calendar-day is-empty'))->toBe($days - 2);

    // Today is marked, and only today.
    expect(substr_count($html, ' is-today"'))->toBe(1);
});

test('the summary is arranged as tiles and two aligned card rows', function () {
    seedSummaryMonth();

    $html = $this->get(route('admin.dashboard'))->assertOk()->getContent();

    // Four stat tiles: totals, days, daily average, flagged entries. Counted
    // by their exact class so the wrapper ("stat-cards") is not one of them.
    $tiles = substr_count($html, 'class="stat-card"')
        + substr_count($html, 'class="stat-card stat-card--flagged"');
    expect($tiles)->toBe(4);

    // Two grid rows: calendar + vehicle mix, then trend + flagged entries.
    expect(substr_count($html, 'class="dash-grid"'))->toBe(2);

    // Nothing of the old un-padded structure is left behind.
    expect($html)->not->toContain('class="data-row"');
    expect($html)->not->toContain('class="chart-section"');
});

test('the charts fill their box and the busiest day is named', function () {
    seedSummaryMonth();

    $html = $this->get(route('admin.dashboard'))->assertOk()->getContent();

    expect($html)->toContain('maintainAspectRatio: false')
        ->and($html)->toContain('responsive: true')
        ->and(substr_count($html, 'class="chart-box'))->toBe(3);

    // Two entries on the 5th beats the single one on the 11th.
    expect($html)->toContain('Busiest day:');
    expect($html)->toMatch('/Busiest day:\s*<strong>5<\/strong>/');

    // The legends refresh on their own without touching the canvases.
    expect($html)->toContain('id="vehicle-mix-legend"')
        ->and($html)->toContain('id="flagged-legend"');
});

test('the fourth tile counts flagged entries, in both tables that hold them', function () {
    // Two re-entries and a refusal: all three are rows of the Flagged Entries
    // page, so all three are this tile's number.
    foreach ([60, 30] as $minutesAgo) {
        EntryLog::create([
            'sr_code' => '23-95001', 'full_name' => 'Came Back Twice',
            'is_flagged' => true, 'flag_reason' => EntryFlag::RAPID_RE_ENTRY,
            'scanned_at' => now()->subMinutes($minutesAgo), 'source' => 'qr',
        ]);
    }
    DeniedEntry::create([
        'sr_code' => '23-95002', 'full_name' => 'Turned Away',
        'flag_reason' => DeniedScan::EXPIRED_STICKER, 'denied_at' => now(),
    ]);
    // A gate bypass is not the page's question, so it is not the tile's
    // either — the same rule as the tab, the badge and the CSV.
    EntryLog::create([
        'sr_code' => '23-95003', 'full_name' => 'Never Scanned',
        'is_flagged' => true, 'flag_reason' => EntryFlag::GATE_BYPASS,
        'scanned_at' => now()->subMinutes(10), 'source' => 'yolo',
    ]);

    $html = $this->get(route('admin.dashboard'))->assertOk()->getContent();

    expect($html)->toContain('Flagged Entries This Month')
        ->and($html)->toContain('3 flagged')
        ->and($html)->toContain('Multiple Entry')
        ->and($html)->toContain('Expired sticker')
        ->and($html)->not->toContain('refused');
});

test('the calendar grades each day by a fixed count, not by the month around it', function () {
    // One day in each band, seeded at the edges: 999 is the last day of the
    // light tier, 1999 the last of the middle one, 2000 the first of the deep
    // one. Each band is a fixed entry count (a handful of vehicles, a normal
    // day, a heavy one at this school), so the colour on a cell can be read
    // without knowing the rest of the month first. Rows are bulk-inserted:
    // five thousand of them one-by-one would make this test about speed.
    foreach ([5 => 999, 11 => 1999, 17 => 2000] as $day => $count) {
        $rows = [];
        foreach (range(1, $count) as $i) {
            $rows[] = [
                'sr_code' => '23-9' . $day . str_pad((string) $i, 4, '0', STR_PAD_LEFT),
                'full_name' => 'Calendar Student', 'dept' => 'CICS', 'vehicle_type' => 'Car',
                'entry_date' => now()->startOfMonth()->addDays($day - 1)->toDateString(),
                'entry_time' => '08:00:00',
                'sticker_no' => 'S26-900', 'sticker_validity' => 'Valid',
                'created_at' => now(), 'updated_at' => now(),
            ];
            if (count($rows) >= 500) {
                EntryRecord::insert($rows);
                $rows = [];
            }
        }
        if (count($rows) > 0) {
            EntryRecord::insert($rows);
        }
    }

    $html = $this->get(route('admin.dashboard'))->assertOk()->getContent();

    expect(substr_count($html, 'heat-1'))->toBe(1)
        ->and(substr_count($html, 'heat-2'))->toBe(1)
        ->and(substr_count($html, 'heat-3'))->toBe(1)
        ->and(substr_count($html, 'heat-0'))->toBe(now()->daysInMonth - 3);

    // The legend states the bands beside their swatches — the numbers are
    // the point of the scale, so the page cannot show the colours without
    // saying what each one counts.
    expect($html)->toContain('1–999')
        ->and($html)->toContain('1,000–1,999')
        ->and($html)->toContain('2,000+')
        ->and($html)->toContain('entries per day');

    // Both weekend columns say so in their header...
    expect(substr_count($html, 'calendar-dow is-weekend'))->toBe(2);

    // ...and the footer counts how many days actually carried something.
    expect($html)->toContain('days had entries');
});

test('a month with nothing in it says so instead of drawing empty charts', function () {
    $html = $this->get(route('admin.dashboard'))->assertOk()->getContent();

    expect($html)->toContain('No entries recorded this month.');
    expect($html)->toContain('No flagged entries this month.');
    // Both charts carry the code that replaces an empty one with a message,
    // rather than leaving a blank circle where a chart should be.
    expect($html)->toContain('chart-empty');
});
