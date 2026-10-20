<?php

namespace App\Helpers;

use App\Models\EntryLog;
use App\Models\EntryRecord;
use Carbon\Carbon;

/**
 * EntryFlag — the shared "possible rapid re-entry" rule.
 *
 * Used by ALL entry paths (guard panel scan, Pi online verify, YOLO compliant
 * pass, offline sync upload) so a rapid re-entry is flagged no matter which
 * gate the pair of scans came through:
 *   - a vehicle's first entry on a date        -> Normal (null)
 *   - the same vehicle again 15 minutes or less later -> 'Multiple Entry'
 *   - anything further out than that           -> Normal (null)
 *
 * The unit is the VEHICLE (SR code + sticker), not the student: two vehicles
 * of one student stand alone, so one entering says nothing about the other.
 *
 * This replaced an older rule that flagged every second entry of a student on
 * a date. It flagged the ordinary far more often than the extraordinary: a
 * student who went out to lunch and came back had two entries, and so did one
 * who believed they had already been scanned. Those flags said a great deal
 * that turned out not to be true, which is the worst thing a flag can do — an
 * admin learns to skim past them and then misses the one that matters.
 *
 * The short gap is what makes it worth a look. A vehicle cannot leave a gate,
 * drive away and come back inside a quarter of an hour, so two scans that
 * close together mean either the vehicle never left, or the first scan should
 * not have been recorded at all.
 *
 * DENIED scans, violations and guests never reach this helper, so they are
 * never flagged — same as before.
 */
class EntryFlag
{
    public const RAPID_RE_ENTRY = 'Multiple Entry';
    // Alias kept for callers/tests that use the newer name.
    public const MULTIPLE_ENTRY = self::RAPID_RE_ENTRY;

    /**
     * A vehicle went past the gate with no QR scan at all — the camera's own
     * verdict, written straight into entry_logs as a flag.
     *
     * It has a name here because it is not this helper's rule, and no longer
     * rides along in the Entry Flags tab: that tab answers "why did this
     * student enter twice", and a bypass answers "did anyone get in without
     * scanning". Under one tab, one count and one badge, an admin counting
     * flags for the day was counting two different events under one heading.
     * The photograph the same bypass raised stays on Frame Warnings, and the
     * row stays in Manage Records with its reason.
     */
    public const GATE_BYPASS = 'Gate Bypass (No QR Scan)';

    /**
     * How close together two scans have to be to be worth a look.
     *
     * Not a setting to tune in a hurry: it is the line between "this vehicle
     * could not have driven away and come back" and "it easily could", so it
     * is a deliberate number rather than a round one.
     */
    public const WINDOW_MINUTES = 15;

    /**
     * Compute the flag for a NEW entry being recorded.
     *
     * Called BEFORE the entry is written, so the entry being judged is not in
     * the table yet.
     *
     * The rule is per VEHICLE, not per student: two vehicles of the same
     * student are independent, so one going through the gate at 8:00 says
     * nothing about the other scanning at 8:05. Both the SR code and the
     * scanned vehicle's sticker have to match for a previous scan to count —
     * "the vehicle could not have driven away and come back" was always a
     * statement about ONE vehicle, and judging it across a student's whole
     * garage flagged the wrong one.
     *
     * @param string      $srCode  the student's SR code
     * @param string|null $sticker the scanned vehicle's sticker number. A
     *                             blank/absent sticker is its own identity
     *                             ("a vehicle that never said what it was")
     *                             — it matches neither a named sticker nor a
     *                             scan from another vehicle of the student.
     * @param Carbon      $at      when this entry happened. The full timestamp, not
     *                             just the date — the whole rule is about the gap
     *                             between two moments, and a date cannot say it.
     */
    public static function forNewEntry(string $srCode, ?string $sticker, Carbon $at): ?string
    {
        $previous = self::previousScanAt($srCode, $sticker, $at);

        if (! $previous) {
            return null;
        }

        // "15 minutes or less" is inclusive, and the boundary is where most of
        // the decisions fall: a vehicle 16 minutes away has cleared the car
        // park and the gate approach and turned around. So the comparison is
        // exact rather than rounded in either direction.
        //
        // The absolute flag is not decoration. In Carbon 3 diffInMinutes is
        // SIGNED, so measuring from the new scan back to the earlier one gives
        // a NEGATIVE number — and a negative number always compares as less
        // than the window. Ask for the gap the wrong way round and every
        // re-entry on earth gets flagged, including the student back from
        // lunch who is six hours away. It passes every test that only checks
        // that something IS flagged, and fails silently on all the ones that
        // check that something is NOT.
        $gap = $at->diffInMinutes($previous, true);

        return $gap <= self::WINDOW_MINUTES ? self::RAPID_RE_ENTRY : null;
    }

    /**
     * The most recent scan of THIS VEHICLE that happened BEFORE $at.
     *
     * Both logs are searched, because a re-entry worth flagging does not care
     * which gate the two scans came through. Ten minutes between a scan at the
     * guard's browser and a scan at the kiosk is the entire evidence; looking
     * at one log would find nothing and wave it through.
     *
     * @return Carbon|null null when this is the vehicle's first scan
     */
    private static function previousScanAt(string $srCode, ?string $sticker, Carbon $at): ?Carbon
    {
        $fromLog = self::constrainToVehicle(
            EntryLog::where('sr_code', $srCode),
            'sticker_number',
            $sticker
        )
            ->where('scanned_at', '<=', $at)
            ->max('scanned_at');

        // entry_records keeps the date and the time in separate columns, so the
        // gap cannot be asked for in SQL without assumptions that break on
        // SQLite and again at midnight. A student has a handful of rows a day,
        // so they are read and the gap worked out here — once, in one place,
        // rather than in four entry paths that would each get it slightly
        // wrong.
        // Inclusive on both sides. entry_records keeps the time only to the second,
        // so a guard tapping the scanner twice in one go leaves two rows with an
        // identical timestamp; treating that as "no previous scan" would let
        // the shortest re-entry of all through untouched.
        $fromRecord = self::constrainToVehicle(
            EntryRecord::where('sr_code', $srCode),
            'sticker_no',
            $sticker
        )
            ->whereDate('entry_date', $at->toDateString())
            ->get(['entry_date', 'entry_time'])
            ->map(fn (EntryRecord $record) => Carbon::parse(
                $record->entry_date->toDateString() . ' ' . $record->entry_time
            ))
            ->filter(fn (Carbon $when) => $when->lessThanOrEqualTo($at))
            ->sortByDesc(fn (Carbon $when) => $when->getTimestamp())
            ->first();

        return collect([$fromLog, $fromRecord])
            ->filter()
            ->map(fn ($when) => Carbon::parse($when))
            ->sortByDesc(fn (Carbon $when) => $when->getTimestamp())
            ->first();
    }

    /**
     * Match one scan-history column against the vehicle's sticker.
     *
     * A blank sticker means "this scan never said which vehicle it was", and
     * that is its own identity rather than every vehicle at once: a scan with
     * no sticker must not flag — or be flagged by — a named one, or the two
     * vehicles of one student would leak into each other again. 'N/A' is how
     * entry_records stores that same blank (the kiosk's sync upload writes
     * it), so it belongs to the same bucket.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     */
    private static function constrainToVehicle($query, string $column, ?string $sticker)
    {
        $sticker = trim((string) $sticker);

        if ($sticker !== '' && $sticker !== 'N/A') {
            return $query->where($column, $sticker);
        }

        return $query->where(fn ($q) => $q->whereNull($column)->orWhereIn($column, ['', 'N/A']));
    }
}