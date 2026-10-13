<?php

// MIGRATION: clear the flags written by the old "multiple entries" rule.
//
// The old rule flagged every second entry of a student on a date. It flagged
// the ordinary far more often than the extraordinary — a student who went out
// to lunch and came back had two entries, and so did one who believed they
// had already been scanned — so the flagged-entries page filled up with rows
// asserting something that turned out not to be true.
//
// It is replaced by "possible rapid re-entry": two scans 15 minutes or less
// apart. See App\Helpers\EntryFlag for why the short gap is the one worth a
// look.
//
// These rows are cleared rather than left in place because they state
// something the system no longer believes. An admin reading the flagged page
// would take them as current fact, and "23-12345 — Multiple Entries" tells
// you nothing about whether that student actually did anything.
//
// Only rows carrying that exact reason are touched. Any other flag_reason
// means something else and is left alone, as is every unflagged entry — this
// is a correction to the flag, not a deletion of anyone's history.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('entry_logs')
            ->where('flag_reason', 'Multiple Entries')
            ->update([
                'flag_reason' => null,
                'is_flagged'  => false,
            ]);

        DB::table('entry_records')
            ->where('flag_reason', 'Multiple Entries')
            ->update(['flag_reason' => null]);
    }

    public function down(): void
    {
        // Deliberately empty. Rolling back cannot tell which of the cleared
        // rows were genuine re-entries and which were a student back from
        // lunch, so putting the flag back would re-assert all of them — and
        // re-asserting is exactly what this migration exists to undo.
    }
};