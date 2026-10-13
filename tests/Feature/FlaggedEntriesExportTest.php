<?php

// ============================================================
// TEST: EXPORTING THE FLAGGED ENTRIES.
//
// The rule the button lives on: it downloads what is on screen. An admin who
// has narrowed the page to one day, or typed a name, downloads that — not
// every flagged row the system has ever kept. The list and the file have to
// agree row for row, or the export is a different report wearing the same
// name.
// ============================================================

use App\Helpers\DeniedScan;
use App\Models\DeniedEntry;
use App\Models\EntryLog;
use Illuminate\Support\Facades\Hash;

beforeEach(function () {
    $this->admin = \App\Models\Admin::create([
        'name' => 'Test Admin',
        'email' => 'admin@lagda.edu',
        'password' => Hash::make('password'),
    ]);
    $this->actingAs($this->admin, 'admin');
});

/** The CSV body as rows, so a test can read it without counting commas. */
function csvRows(string $body): array
{
    return array_map('str_getcsv', array_filter(explode("\n", trim($body))));
}

function exportCsv($test, array $query = []): array
{
    $response = $test->get(route('admin.flagged_entries.export', $query))->assertOk();
    $response->assertHeaderContains('Content-Type', 'text/csv');
    $response->assertHeaderContains(
        'Content-Disposition',
        'attachment; filename="flagged_entries_'
    );

    return csvRows($response->streamedContent() ?: $response->getContent());
}

test('it downloads a csv of the flagged students', function () {
    EntryLog::create([
        'sr_code' => '23-50001', 'full_name' => 'Came Back',
        'is_flagged' => true, 'flag_reason' => 'Possible Rapid Re-entry',
        'scanned_at' => now()->subMinutes(20), 'source' => 'qr',
        'sticker_number' => 'S26-501',
    ]);

    $rows = exportCsv($this);

    expect($rows[0])->toBe([
        '#', 'SR Code', 'Full Name', 'Dept', 'Vehicle Type', 'Sticker No.',
        'Date', 'Time', 'Flag Reason',
    ]);
    expect($rows)->toHaveCount(2);
    expect($rows[1][1])->toBe('23-50001');
    expect($rows[1][5])->toBe('S26-501');
    expect($rows[1][8])->toBe('Possible Rapid Re-entry');
});

test('the sticker number is exported for a refusal too, under the same column', function () {
    // The two logs spell the column differently — sticker_number and
    // sticker_no — and the admin is reading one list, so the file must carry
    // one column, not two that happen to mean the same thing.
    EntryLog::create([
        'sr_code' => '23-50020', 'full_name' => 'From The Log',
        'is_flagged' => true, 'flag_reason' => 'Possible Rapid Re-entry',
        'scanned_at' => now(), 'source' => 'qr', 'sticker_number' => 'S26-520',
    ]);
    DeniedEntry::create([
        'sr_code' => '23-50021', 'full_name' => 'From The Refusals',
        'flag_reason' => DeniedScan::EXPIRED_STICKER,
        'sticker_no' => 'S26-521', 'denied_at' => now()->subMinute(),
    ]);

    $rows = exportCsv($this);
    $byCode = collect($rows)->skip(1)->keyBy(1);

    expect($byCode['23-50020'][5])->toBe('S26-520');
    expect($byCode['23-50021'][5])->toBe('S26-521');
});

test('a refusal is in the same file, numbered alongside the flags', function () {
    // One list, so one file. Splitting them would put the admin back to
    // comparing two exports to answer one question.
    EntryLog::create([
        'sr_code' => '23-50002', 'full_name' => 'Came Back',
        'is_flagged' => true, 'flag_reason' => 'Possible Rapid Re-entry',
        'scanned_at' => now()->subMinutes(20), 'source' => 'qr',
    ]);
    DeniedEntry::create([
        'sr_code' => '23-50003', 'full_name' => 'Turned Away',
        'flag_reason' => DeniedScan::EXPIRED_STICKER,
        'denied_at' => now(),
    ]);

    $rows = exportCsv($this);

    expect($rows)->toHaveCount(3);

    $byCode = collect($rows)->skip(1)->keyBy(1);
    expect($byCode['23-50002'][2])->toBe('Came Back');
    expect($byCode['23-50003'][2])->toBe('Turned Away');

    // Numbered 1 and 2 in the order the page shows, not restarting per source.
    expect((int) $byCode['23-50003'][0])->toBe(1);
    expect((int) $byCode['23-50002'][0])->toBe(2);
});

test('the newest row is first, the same order the page shows', function () {
    DeniedEntry::create([
        'sr_code' => '23-50004', 'full_name' => 'Older',
        'flag_reason' => DeniedScan::CODING_DAY, 'denied_at' => now()->subHour(),
    ]);
    DeniedEntry::create([
        'sr_code' => '23-50005', 'full_name' => 'Newer',
        'flag_reason' => DeniedScan::CODING_DAY, 'denied_at' => now(),
    ]);

    $rows = exportCsv($this);

    expect($rows[1][1])->toBe('23-50005');
    expect($rows[2][1])->toBe('23-50004');
});

test('the date filter narrows the file as well as the page', function () {
    $yesterday = now()->subDay()->toDateString();

    DeniedEntry::create([
        'sr_code' => '23-50006', 'full_name' => 'Yesterday',
        'flag_reason' => DeniedScan::EXPIRED_STICKER, 'denied_at' => now()->subDay(),
    ]);
    DeniedEntry::create([
        'sr_code' => '23-50007', 'full_name' => 'Today',
        'flag_reason' => DeniedScan::EXPIRED_STICKER, 'denied_at' => now(),
    ]);

    $rows = exportCsv($this, ['date' => $yesterday]);

    expect($rows)->toHaveCount(2);
    expect($rows[1][1])->toBe('23-50006');
});

test('the search box narrows the file as well as the page', function () {
    DeniedEntry::create([
        'sr_code' => '23-50008', 'full_name' => 'Wanted Person',
        'flag_reason' => DeniedScan::EXPIRED_STICKER, 'denied_at' => now(),
    ]);
    DeniedEntry::create([
        'sr_code' => '23-50009', 'full_name' => 'Other Person',
        'flag_reason' => DeniedScan::EXPIRED_STICKER, 'denied_at' => now(),
    ]);

    $rows = exportCsv($this, ['search' => 'Wanted']);

    expect($rows)->toHaveCount(2);
    expect($rows[1][1])->toBe('23-50008');
});

test('a cleared refusal is not exported', function () {
    DeniedEntry::create([
        'sr_code' => '23-50010', 'full_name' => 'Handled',
        'flag_reason' => DeniedScan::EXPIRED_STICKER,
        'denied_at' => now(), 'cleared_at' => now(),
    ]);

    // Only a header row: it is no longer on the page either.
    expect(exportCsv($this))->toHaveCount(1);
});

test('an unflagged entry is not exported', function () {
    EntryLog::create([
        'sr_code' => '23-50011', 'full_name' => 'Cleared',
        'is_flagged' => false, 'flag_reason' => null,
        'scanned_at' => now(), 'source' => 'qr',
    ]);

    expect(exportCsv($this))->toHaveCount(1);
});

test('the page shows an Export button that carries the filters across', function () {
    DeniedEntry::create([
        'sr_code' => '23-50012', 'full_name' => 'Filterable',
        'flag_reason' => DeniedScan::EXPIRED_STICKER, 'denied_at' => now(),
    ]);

    $html = $this->get(route('admin.flagged_entries', ['search' => 'Filterable']))
        ->assertOk()->getContent();

    expect($html)->toContain('btn-export');
    expect($html)->toContain('Export CSV');
    // The link carries the search and the date, or the button downloads
    // everything and the admin only finds out on opening the file.
    expect($html)->toMatch('/flagged\/export\?[^"]*search=Filterable/');
});

test('there is no export button on the frame warnings tab', function () {
    // Photographs have no rows to put in a spreadsheet, and the reason a
    // warning exists is to be looked at.
    $html = $this->get(route('admin.flagged_entries', ['view' => 'frames']))
        ->assertOk()->getContent();

    expect($html)->not->toContain('btn-export');
});

test('the export button is the same control as the one on Manage Records', function () {
    $html = $this->get(route('admin.flagged_entries'))->assertOk()->getContent();

    // Two exports on two pages that look the same must not look different.
    expect($html)->toContain('fa-file-export');

    $manageRecords = $this->get(route('admin.manage_records'))->assertOk()->getContent();
    expect($manageRecords)->toContain('btn-export');
    expect($manageRecords)->toContain('fa-file-export');
});

test('a guest cannot export the flagged list', function () {
    auth('admin')->logout();

    $this->get(route('admin.flagged_entries.export'))->assertRedirect();
});