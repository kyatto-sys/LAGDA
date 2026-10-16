<?php

// MIGRATION: rename the stored flag reason 'Possible Rapid Re-entry' to
// 'Multiple Entry'.
//
// The reason was renamed in code (App\Helpers\EntryFlag::RAPID_RE_ENTRY), but
// entries already written to the database still carry the old wording, and the
// flagged-entries page, the manage-records chips and the CSV export all read
// the string straight from the row. Left alone, one page would say "Multiple
// Entry" and another "Possible Rapid Re-entry" for the same flag.
//
// Only rows carrying that exact reason are touched — every other flag_reason
// ('Coding day', 'Expired sticker', ...) means something else and is left
// alone. This renames the wording only; no flag is added, cleared or unflagged,
// so an entry stays flagged exactly as it was.
//
// Runs before the same wording is used by new scans, so a flagged page opened
// after this migration reads one consistent name.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const OLD = 'Possible Rapid Re-entry';
    private const NEW = 'Multiple Entry';

    public function up(): void
    {
        DB::table('entry_logs')
            ->where('flag_reason', self::OLD)
            ->update(['flag_reason' => self::NEW]);

        DB::table('entry_records')
            ->where('flag_reason', self::OLD)
            ->update(['flag_reason' => self::NEW]);

        // Denied scans never carry this reason, but the column exists and holds
        // plain strings, so it is corrected too rather than trusted to be empty.
        DB::table('denied_entries')
            ->where('flag_reason', self::OLD)
            ->update(['flag_reason' => self::NEW]);
    }

    public function down(): void
    {
        // Deliberately empty. The rename is a wording correction with no
        // behavioural change, and reversing it would only recreate the split
        // naming this migration removes.
    }
};
