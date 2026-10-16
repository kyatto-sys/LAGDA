<?php

// TEST: the rename migration corrects the wording already stored in the
// database, and corrects nothing else.

use App\Helpers\EntryFlag;
use Illuminate\Support\Facades\DB;

it('renames the old rapid re-entry wording in existing rows', function () {
    DB::table('entry_logs')->insert([
        'sr_code'      => '23-11111',
        'full_name'    => 'Old Flag',
        'flag_reason'  => 'Possible Rapid Re-entry',
        'is_flagged'   => true,
        'created_at'   => now(),
        'updated_at'   => now(),
    ]);

    DB::table('entry_records')->insert([
        'sr_code'          => '23-11111',
        'full_name'        => 'Old Flag',
        'dept'             => 'CICS',
        'vehicle_type'     => 'Motorcycle',
        'entry_date'       => now()->toDateString(),
        'entry_time'       => '08:00:00',
        'sticker_no'       => '1',
        'sticker_validity' => 'Valid',
        'flag_reason'      => 'Possible Rapid Re-entry',
        'created_at'       => now(),
        'updated_at'       => now(),
    ]);

    DB::table('denied_entries')->insert([
        'sr_code'     => '23-11111',
        'full_name'   => 'Old Flag',
        'flag_reason' => 'Possible Rapid Re-entry',
        'denied_at'   => now(),
        'created_at'  => now(),
        'updated_at'  => now(),
    ]);

    // A row that means something else must not be rewritten.
    DB::table('entry_logs')->insert([
        'sr_code'      => '23-22222',
        'full_name'    => 'Coding Day',
        'flag_reason'  => 'Coding day',
        'is_flagged'   => true,
        'created_at'   => now(),
        'updated_at'   => now(),
    ]);

    $migration = require database_path(
        'migrations/2026_10_16_090000_rename_possible_rapid_re_entry_flag.php'
    );
    $migration->up();

    expect(DB::table('entry_logs')->where('flag_reason', EntryFlag::RAPID_RE_ENTRY)->count())->toBe(1)
        ->and(DB::table('entry_records')->where('flag_reason', EntryFlag::RAPID_RE_ENTRY)->count())->toBe(1)
        ->and(DB::table('denied_entries')->where('flag_reason', EntryFlag::RAPID_RE_ENTRY)->count())->toBe(1);

    expect(DB::table('entry_logs')->where('flag_reason', 'Possible Rapid Re-entry')->count())->toBe(0)
        ->and(DB::table('entry_records')->where('flag_reason', 'Possible Rapid Re-entry')->count())->toBe(0)
        ->and(DB::table('denied_entries')->where('flag_reason', 'Possible Rapid Re-entry')->count())->toBe(0);

    // The other reason, and the flagged state of the renamed rows, are untouched.
    expect(DB::table('entry_logs')->where('flag_reason', 'Coding day')->count())->toBe(1)
        ->and(DB::table('entry_logs')->where('sr_code', '23-11111')->value('is_flagged'))->toBeTruthy();
});
