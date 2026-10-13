<?php

// ============================================================
// TEST: THE BADGE, AND EVERY RE-ENTRY GETTING ITS OWN ROW.
//
// Two things an admin was being told wrongly about.
//
// The badge counted flagged entries and nothing else, so it said 2 while the
// page behind it opened on 9. A number that under-reports is worse than no
// number: it teaches an admin that the number is not worth reading.
//
// And the list collapsed every flagged entry of a student on a day into one
// row — the theory being that two flags for one student was one thing happening
// twice. It was two things. The vehicle came back in twice.
// ============================================================

use App\Helpers\DeniedScan;
use App\Models\CapturedFrame;
use App\Models\DeniedEntry;
use App\Models\EntryLog;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->admin = \App\Models\Admin::create([
        'name' => 'Test Admin',
        'email' => 'admin@lagda.edu',
        'password' => Hash::make('password'),
    ]);
    $this->actingAs($this->admin, 'admin');

    Storage::fake('public');
});

function warnedFrame(): CapturedFrame
{
    Storage::disk('public')->put('frames/bad.jpg', 'bytes');

    return CapturedFrame::create([
        'camera_name' => 'Gate Camera',
        'image_path' => 'frames/bad.jpg',
        'captured_date' => now()->toDateString(),
        'captured_time' => '08:00:00',
        'flagged_at' => now(),
        'flagged_by' => 'Guard',
    ]);
}

function reEntry(string $srCode, int $minutesAgo): EntryLog
{
    return EntryLog::create([
        'sr_code' => $srCode,
        'full_name' => 'Repeat Student',
        'is_flagged' => true,
        'flag_reason' => 'Possible Rapid Re-entry',
        'scanned_at' => now()->subMinutes($minutesAgo),
        'source' => 'qr',
    ]);
}

// ---- every re-entry gets a row ----

test('a second re-entry on the same day is listed as its own row', function () {
    reEntry('23-70001', 30);
    reEntry('23-70001', 15);
    reEntry('23-70001', 5);

    $html = $this->get(route('admin.flagged_entries'))->assertOk()->getContent();

    // Three scans that were each a re-entry are three entries that happened.
    // Collapsing them hid the fact that the vehicle came back in a third time.
    expect(substr_count($html, '23-70001'))->toBe(3);
});

test('the badge counts every re-entry, not one per student per day', function () {
    reEntry('23-70002', 30);
    reEntry('23-70002', 15);

    $html = $this->get(route('admin.dashboard'))->assertOk()->getContent();

    expect($html)->toContain('pending-badge">2</span>');
});

test('two different students are still two rows', function () {
    reEntry('23-70003', 30);
    reEntry('23-70004', 15);

    $html = $this->get(route('admin.flagged_entries'))->assertOk()->getContent();

    expect(substr_count($html, '23-70003'))->toBe(1);
    expect(substr_count($html, '23-70004'))->toBe(1);
});

// ---- the badge counts all three sources ----

test('the badge counts refused entries as well as flagged ones', function () {
    reEntry('23-70005', 30);

    DeniedEntry::create([
        'sr_code' => '23-70006', 'full_name' => 'Turned Away',
        'flag_reason' => DeniedScan::EXPIRED_STICKER, 'denied_at' => now(),
    ]);

    $html = $this->get(route('admin.dashboard'))->assertOk()->getContent();

    expect($html)->toContain('pending-badge">2</span>');
});

test('the badge counts frame warnings as well', function () {
    reEntry('23-70007', 30);
    warnedFrame();

    $html = $this->get(route('admin.dashboard'))->assertOk()->getContent();

    // The flag and the photograph. The badge used to say 1 and open on 2.
    expect($html)->toContain('pending-badge">2</span>');
});

test('the badge counts all three at once', function () {
    reEntry('23-70008', 30);
    reEntry('23-70008', 15);
    DeniedEntry::create([
        'sr_code' => '23-70009', 'full_name' => 'Turned Away',
        'flag_reason' => DeniedScan::CODING_DAY, 'denied_at' => now(),
    ]);
    warnedFrame();

    $html = $this->get(route('admin.dashboard'))->assertOk()->getContent();

    expect($html)->toContain('pending-badge">4</span>');
});

test('a cleared refusal and a cleared warning both come off the badge', function () {
    reEntry('23-70010', 30);

    $denial = DeniedEntry::create([
        'sr_code' => '23-70011', 'full_name' => 'Turned Away',
        'flag_reason' => DeniedScan::EXPIRED_STICKER, 'denied_at' => now(),
    ]);
    $frame = warnedFrame();

    $this->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('pending-badge">3</span>', false);

    $this->patch(route('admin.flagged_entries.clear_denied', $denial->id));
    $this->patch(route('admin.flagged_entries.clear_frame', $frame->id));

    // One left. The badge has to be live, not a number computed once and kept.
    $this->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('pending-badge">1</span>', false);
});

test('no badge at all when nothing is flagged', function () {
    $html = $this->get(route('admin.dashboard'))->assertOk()->getContent();

    // The badge used to be omitted from the markup entirely at zero. It is no
    // longer omitted, because the auto-refresh needs an element to swap: a
    // count that is not in the document cannot appear in it, and a badge that
    // silently appears on the next poll would be noticed for the wrong reason.
    // What must not happen is a zero being shown, so the assertion is that it
    // is marked hidden rather than that it is absent.
    expect($html)->toContain('pending-badge is-empty">0</span>');
});

// ---- the badge and the page agree ----

test('the badge total is what the page behind it holds', function () {
    reEntry('23-70012', 30);
    reEntry('23-70012', 15);
    DeniedEntry::create([
        'sr_code' => '23-70013', 'full_name' => 'Turned Away',
        'flag_reason' => DeniedScan::EXPIRED_STICKER, 'denied_at' => now(),
    ]);
    warnedFrame();

    preg_match('/pending-badge">(\d+)</',
    $this->get(route('admin.dashboard'))->assertOk()->getContent(), $m);
    $badge = isset($m[1]) ? (int) $m[1] : 0;

    // The two tabs' own counts, read off the page.
    $page = $this->get(route('admin.flagged_entries'))->assertOk()->getContent();
    preg_match_all('/tab-count">(\d+)</', $page, $t);

    expect($badge)->toBe((int) $t[1][0] + (int) $t[1][1]);
});