<?php

namespace App\Helpers;

use App\Models\EntryLog;
use App\Models\EntryRecord;
use Carbon\Carbon;

/**
 * EntryFlag — the shared "multiple entries in one day" rule.
 *
 * Used by ALL FOUR entry paths (guard panel scan, Pi online verify,
 * YOLO compliant pass, offline sync upload) so repeated entries are
 * flagged no matter where the scan happened:
 *   - 1st entry of a student on a date  -> Normal (null)
 *   - 2nd+ entry on the same date       -> 'Multiple Entries' (latest only;
 *                                          older flags of that date are cleared)
 *
 * DENIED scans, violations, and guests never reach this helper, so they
 * are never flagged — same as before.
 */
class EntryFlag
{
    public const MULTIPLE_ENTRIES = 'Multiple Entries';

    /**
     * Compute the flag for a NEW entry being recorded.
     *
     * @param string $srCode the student's SR code
     * @param Carbon $date   the entry's date (entry_date / scanned_at)
     * @return string|null   'Multiple Entries' or null (Normal)
     */
    public static function forNewEntry(string $srCode, Carbon $date): ?string
    {
        $alreadyEntered = EntryRecord::where('sr_code', $srCode)
            ->whereDate('entry_date', $date)
            ->exists();

        if (! $alreadyEntered) {
            return null;
        }

        // Clear old flags so only the latest entry of the day is flagged.
        EntryRecord::where('sr_code', $srCode)
            ->whereDate('entry_date', $date)
            ->update(['flag_reason' => null]);

        EntryLog::where('sr_code', $srCode)
            ->whereDate('scanned_at', $date)
            ->update(['flag_reason' => null, 'is_flagged' => false]);

        return self::MULTIPLE_ENTRIES;
    }
}
