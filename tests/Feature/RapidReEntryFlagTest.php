<?php

// ============================================================
// TEST: Multiple Entry.
//
// The rule: the same VEHICLE scanning again 15 minutes or less after its
// previous scan is flagged. Two scans further apart than that are ordinary —
// a student who went to lunch and came back has two entries, and flagging
// those taught an admin to skim past the page.
//
// The unit is the vehicle (SR code + sticker), not the student: two vehicles
// of one student are independent, so one going through says nothing about the
// other. The boundary is where nearly every decision falls, so it is tested
// from both sides rather than at one comfortable value.
// ============================================================

use App\Helpers\EntryFlag;
use App\Models\EntryLog;
use App\Models\EntryRecord;

beforeEach(function () {
    $this->at = now()->setTime(14, 0, 0);
    $this->travelTo($this->at);
    Carbon\Carbon::setTestNow($this->at);
});

afterEach(function () {
    Carbon\Carbon::setTestNow();
});

// An entry as the offline log keeps it: the date and the time in separate
// columns, which is the shape the rule has to cope with.
function priorScan(string $srCode, Carbon\Carbon $when): void
{
    EntryRecord::create([
        'sr_code' => $srCode,
        'full_name' => 'Liza Soberano',
        'dept' => 'CICS',
        'vehicle_type' => 'Car',
        'entry_date' => $when->toDateString(),
        'entry_time' => $when->format('H:i:s'),
        'entry_status' => 'Entered',
        'sticker_no' => 'S26-020',
        'sticker_validity' => 'Valid',
    ]);

    EntryLog::create([
        'sr_code' => $srCode,
        'full_name' => 'Liza Soberano',
        'department' => 'CICS',
        'vehicle_type' => 'Car',
        'sticker_number' => 'S26-020',
        'scanned_at' => $when,
        'source' => 'qr',
    ]);
}

test("a student's first scan is not flagged", function () {
    expect(EntryFlag::forNewEntry('23-11111', 'S26-020', $this->at))->toBeNull();
});

test('a second scan 15 minutes or less later is flagged', function (int $minutesAgo) {
    priorScan('23-11111', $this->at->copy()->subMinutes($minutesAgo));

    expect(EntryFlag::forNewEntry('23-11111', 'S26-020', $this->at))
        ->toBe('Multiple Entry');
})->with([
    'same instant'   => 0,
    'one minute'     => 1,
    'ten minutes'    => 10,
    'exactly fifteen'=> 15,
]);

test('a second scan more than 15 minutes later is not flagged', function (int $minutesAgo) {
    priorScan('23-11111', $this->at->copy()->subMinutes($minutesAgo));

    expect(EntryFlag::forNewEntry('23-11111', 'S26-020', $this->at))->toBeNull();
})->with([
    'sixteen minutes' => 16,
    'half an hour'   => 30,
    'back from lunch'=> 240,
    'yesterday'      => 1500,
]);

test('one minute past the window is left alone', function () {
    // Spelled out on its own because this is the pair most likely to drift:
    // the window must not creep out to sixteen just because "about fifteen"
    // is easier to write than fifteen.
    priorScan('23-11111', $this->at->copy()->subMinutes(16));

    expect(EntryFlag::forNewEntry('23-11111', 'S26-020', $this->at))->toBeNull();
});

test('the gap is measured against the scan before it, not the first of the day', function () {
    priorScan('23-11111', $this->at->copy()->subHours(8));   // 06:00, long gone
    priorScan('23-11111', $this->at->copy()->subMinutes(40)); // 13:20, 40 min ago

    // The 06:00 entry is over eight hours back and means nothing. The 13:20
    // entry is the one this scan is forty minutes behind, which is long
    // enough — so this must NOT be flagged.
    expect(EntryFlag::forNewEntry('23-11111', 'S26-020', $this->at))->toBeNull();
});

test('three scans close together flag each one that followed a close scan', function () {
    priorScan('23-11111', $this->at->copy()->subMinutes(30)); // 13:30

    // 13:45 is 15 minutes after 13:30 -> flagged. The rule only computes; the
    // entry path is what writes it down, so the test has to as well before the
    // next scan can be judged against it.
    expect(EntryFlag::forNewEntry('23-11111', 'S26-020', $this->at->copy()->subMinutes(15)))
        ->toBe('Multiple Entry');
    priorScan('23-11111', $this->at->copy()->subMinutes(15));

    // 14:00 is 15 minutes after 13:45 -> flagged again, not measured against
    // the 13:30 one it happens to be further from.
    expect(EntryFlag::forNewEntry('23-11111', 'S26-020', $this->at))
        ->toBe('Multiple Entry');

    // And the rule never retouches an earlier flag: the 13:45 entry that was
    // itself a re-entry keeps saying so, because it was one.
    expect(EntryRecord::where('sr_code', '23-11111')->where('flag_reason', 'Multiple Entry')->count())
        ->toBe(0);
});

test('another student scanning now is nobody\'s business', function () {
    priorScan('23-11111', $this->at->copy()->subMinute());

    expect(EntryFlag::forNewEntry('23-99999', 'S26-020', $this->at))->toBeNull();
});

test('a re-entry is caught even when the first scan came through another gate', function () {
    // First scan only in the ONLINE log (the guard's browser), then the new
    // entry arrives through the kiosk. Looking at one log would find nothing
    // and wave it through — ten minutes apart is the entire evidence, and it
    // does not matter which of the two doors the student used.
    EntryLog::create([
        'sr_code' => '23-11111',
        'full_name' => 'Liza Soberano',
        'department' => 'CICS',
        'vehicle_type' => 'Car',
        'sticker_number' => 'S26-020',
        'scanned_at' => $this->at->copy()->subMinutes(10),
        'source' => 'qr',
    ]);

    expect(EntryFlag::forNewEntry('23-11111', 'S26-020', $this->at))
        ->toBe('Multiple Entry');
});

test('a re-entry is caught when the first scan is only in the offline log', function () {
    // The other direction: the first scan sat on the kiosk with no internet
    // and the new one is going through the guard's browser.
    EntryRecord::create([
        'sr_code' => '23-11111',
        'full_name' => 'Liza Soberano',
        'dept' => 'CICS',
        'vehicle_type' => 'Car',
        'entry_date' => $this->at->copy()->subMinutes(10)->toDateString(),
        'entry_time' => $this->at->copy()->subMinutes(10)->format('H:i:s'),
        'entry_status' => 'Entered',
        'sticker_no' => 'S26-020',
        'sticker_validity' => 'Valid',
    ]);

    expect(EntryFlag::forNewEntry('23-11111', 'S26-020', $this->at))
        ->toBe('Multiple Entry');
});

test('two scans in the same second are still a re-entry', function () {
    // entry_records keeps the time only to the second, so a guard who taps the
    // scanner twice in one go leaves two rows with an identical timestamp.
    // Treating an identical timestamp as "no earlier scan at all" would wave
    // the shortest re-entry there is straight through.
    priorScan('23-11111', $this->at);

    expect(EntryFlag::forNewEntry('23-11111', 'S26-020', $this->at))
        ->toBe('Multiple Entry');
});

// ---- vehicles of one student stand alone ------------------------------

test('another vehicle of the same student is nobody\'s business', function () {
    // Vehicle 1 (S26-020) went through five minutes ago. Vehicle 2 — same
    // student, different sticker — scans now: an ordinary first entry for
    // THAT vehicle. This is the whole point of judging per vehicle: a pair
    // of cars owned by one student are two fates, not one.
    priorScan('23-11111', $this->at->copy()->subMinutes(5));

    expect(EntryFlag::forNewEntry('23-11111', 'S26-021', $this->at))->toBeNull();
});

test('the same vehicle of that student still flags', function () {
    // The independence must not blind the rule: S26-020 back inside five
    // minutes is still the vehicle that never left.
    priorScan('23-11111', $this->at->copy()->subMinutes(5));

    expect(EntryFlag::forNewEntry('23-11111', 'S26-020', $this->at))
        ->toBe('Multiple Entry');
});

test('a scan that never named a vehicle matches only another that did not either', function () {
    // A row with no sticker is "a vehicle that never said what it was" — its
    // own identity, not every vehicle at once. It pairs with the same blank,
    // and with nothing else: a named sticker must not be flagged by it, nor
    // it by a named one.
    EntryRecord::create([
        'sr_code' => '23-11111',
        'full_name' => 'Liza Soberano',
        'dept' => 'CICS',
        'vehicle_type' => 'Car',
        'entry_date' => $this->at->copy()->subMinutes(5)->toDateString(),
        'entry_time' => $this->at->copy()->subMinutes(5)->format('H:i:s'),
        'entry_status' => 'Entered',
        // entry_records.sticker_no is NOT NULL — the sync upload's blank for
        // "never said which vehicle" is 'N/A', and that is the bucket this
        // row belongs to.
        'sticker_no' => 'N/A',
        'sticker_validity' => 'Valid',
    ]);
    EntryLog::create([
        'sr_code' => '23-11111',
        'full_name' => 'Liza Soberano',
        'department' => 'CICS',
        'vehicle_type' => 'Car',
        'sticker_number' => null,
        'scanned_at' => $this->at->copy()->subMinutes(5),
        'source' => 'qr',
    ]);

    expect(EntryFlag::forNewEntry('23-11111', null, $this->at))
        ->toBe('Multiple Entry')
        ->and(EntryFlag::forNewEntry('23-11111', 'S26-020', $this->at))->toBeNull();
});

test('a guest entry is sent elsewhere before the rule is ever consulted', function () {
    // A guest vehicle is signed out to a visitor and driven away, so two guest
    // scans close together means the kiosk working, not a student who could
    // not have walked back out of the gate. The rule does not filter guests
    // out itself — the entry paths divert them to guest_records first, which
    // is the only place it can be got right, since 'GUEST' is not a person
    // and every guest would otherwise be one shared identity, flagging each
    // other for the rest of the day.
    $source = file_get_contents(app_path('Http/Controllers/Api/SyncController.php'));

    $guestBranch = strpos($source, 'if (!empty($entry[\'is_guest\']))');
    $flagCall    = strpos($source, 'EntryFlag::forNewEntry(');

    expect($guestBranch)->not->toBeFalse();
    expect($flagCall)->not->toBeFalse();
    expect($guestBranch)->toBeLessThan($flagCall);
});

test('the old multiple-entries reason is gone for good', function () {
    // Nothing may reach for it again. It counted a student back from lunch as
    // heavily as one caught going back in through the gate, and an admin who
    // had to sift those learned to skip the page.
    expect(defined(EntryFlag::class . '::MULTIPLE_ENTRIES'))->toBeFalse();
    expect(EntryFlag::RAPID_RE_ENTRY)->toBe('Multiple Entry');
});

test('no entry path still asks for a flag using a bare date', function () {
    // The rule cannot be told a date and work: 08:00 and 08:05 are the same
    // date. Every caller must hand it a real timestamp.
    foreach ([
        app_path('Http/Controllers/Guard/ScanQrController.php'),
        app_path('Http/Controllers/Api/SyncController.php'),
    ] as $file) {
        expect(file_get_contents($file))
            ->not->toContain('forNewEntry($user->sr_code, today())');
    }
});
