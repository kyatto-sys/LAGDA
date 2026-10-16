<?php

// ============================================================
// TEST: A GATE BYPASS DOES NOT RIDE ALONG IN THE ENTRY FLAGS.
//
// The camera's "past the gate with no QR scan" flag and a rapid re-entry are
// two different questions — "did anyone get in without scanning" and "why did
// this student enter twice" — and they shared one tab, one tab count and one
// sidebar badge. An admin counting flags for the day was counting two events
// under one heading.
//
// The photograph the bypass raised stays on Frame Warnings, and its reason
// keeps the colour an entry-flag reason wears, so one set of colours covers
// both tabs.
// ============================================================

use App\Helpers\EntryFlag;
use App\Models\CapturedFrame;
use App\Models\EntryLog;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->admin = \App\Models\Admin::create([
        'name' => 'Test Admin',
        'email' => 'admin@bypass.test',
        'password' => Hash::make('password'),
    ]);
    $this->actingAs($this->admin, 'admin');

    Storage::fake('public');
});

function bypassedEntry(string $srCode): EntryLog
{
    return EntryLog::create([
        'sr_code' => $srCode,
        'full_name' => 'Came Through Without Scanning',
        'is_flagged' => true,
        'flag_reason' => EntryFlag::GATE_BYPASS,
        'scanned_at' => now()->subMinutes(10),
        'source' => 'yolo',
    ]);
}

function reEnteredEntry(string $srCode): EntryLog
{
    return EntryLog::create([
        'sr_code' => $srCode,
        'full_name' => 'Came Back Twice',
        'is_flagged' => true,
        'flag_reason' => EntryFlag::RAPID_RE_ENTRY,
        'scanned_at' => now()->subMinutes(20),
        'source' => 'qr',
    ]);
}

// ---- the tab asks one question, and holds only its answers ----

test('the entry flags tab leaves the gate bypass out', function () {
    reEnteredEntry('23-70020');
    bypassedEntry('23-70021');

    $html = $this->get(route('admin.flagged_entries'))->assertOk()->getContent();

    // The re-entry is this tab's question, and stays.
    expect($html)->toContain('23-70020');

    // The bypass is not, and must not appear under a heading that never
    // asks it.
    expect($html)->not->toContain('23-70021');
});

test('the tab count is what is left once the bypass is left out', function () {
    reEnteredEntry('23-70020');
    bypassedEntry('23-70021');

    $html = $this->get(route('admin.flagged_entries'))->assertOk()->getContent();

    preg_match_all('/tab-count">(\d+)</', $html, $m);

    expect((int) $m[1][0])->toBe(1); // entry flags: the re-entry, not two
    expect((int) $m[1][1])->toBe(0); // no photograph was warned on
});

test('the badge counts what the tabs show, no more', function () {
    reEnteredEntry('23-70020');
    bypassedEntry('23-70021');

    preg_match('/pending-badge">(\d+)</',
        $this->get(route('admin.dashboard'))->assertOk()->getContent(), $m);

    // One flag the page holds. A badge counting the bypass too would say 2
    // and open on 1 — the exact lie this badge was rebuilt to stop telling.
    expect((int) ($m[1] ?? 0))->toBe(1);
});

test('the csv export leaves the bypass out as well', function () {
    reEnteredEntry('23-70020');
    bypassedEntry('23-70021');

    $response = $this->get(route('admin.flagged_entries.export'))->assertOk();
    $csv = $response->streamedContent() ?: $response->getContent();

    // The file and the list are the same report in two shapes: whatever the
    // tab will not show, the export will not either.
    expect($csv)->toContain('23-70020')
        ->not->toContain('23-70021');
});

test('a flagged entry whose reason was cleared is not swallowed by the filter', function () {
    // "Not the bypass" is unknown for a NULL reason in SQL, not true — a
    // filter written as a bare inequality would drop exactly the flagged
    // rows that explain themselves least.
    EntryLog::create([
        'sr_code' => '23-70022', 'full_name' => 'Reason Cleared',
        'is_flagged' => true, 'flag_reason' => null,
        'scanned_at' => now()->subMinutes(5), 'source' => 'qr',
    ]);

    $html = $this->get(route('admin.flagged_entries'))->assertOk()->getContent();

    expect($html)->toContain('23-70022');
});

// ---- the photograph is where it always was ----

test('the photograph a bypass raised is still a frame warning', function () {
    Storage::disk('public')->put('frames/bypass.jpg', 'bytes');
    CapturedFrame::create([
        'camera_name' => 'YOLO Gate Camera',
        'image_path' => 'frames/bypass.jpg',
        'captured_date' => now()->toDateString(),
        'captured_time' => '08:00:00',
        'flagged_at' => now(),
        'flagged_by' => 'Guard',
    ]);

    $html = $this->get(route('admin.flagged_entries', ['view' => 'frames']))
        ->assertOk()->getContent();

    expect($html)->toContain('Gate Bypass');

    // The same class the reason wears on an entry flag: one colour for one
    // event, wherever the page says it.
    expect($html)->toContain('flag-gate-bypass-no-qr-scan');
});
