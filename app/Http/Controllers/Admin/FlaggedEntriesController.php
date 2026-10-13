<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\EntryLog;
use App\Models\CapturedFrame;
use App\Models\EntryRecord;
use Illuminate\Support\Facades\Storage;

// FLAGGED ENTRIES CONTROLLER (Admin)
// The page for "problematic" entries — e.g. expired sticker,
// invalid, or a detected anomaly. This subquery is used so only one
// flagged entry per student per day is shown (the latest one).
class FlaggedEntriesController extends Controller
{
    // Main page: list of flagged entries with search/date filter.
    public function index(Request $request)
    {
        // Dates that have not happened yet have no data and must not be
        // usable: a future date is ignored, so the page falls back to
        // showing every date.
        $selectedDate = ($request->filled('date') && $request->date <= now()->toDateString())
            ? $request->date
            : null;

        $flagged = EntryLog::where('is_flagged', true)
            ->whereRaw('id IN (
                SELECT MAX(id) FROM entry_logs
                WHERE is_flagged = 1
                GROUP BY sr_code, DATE(scanned_at)
            )')
            ->when($request->search, function ($q) use ($request) {
                $q->where('full_name', 'like', "%{$request->search}%")
                  ->orWhere('sr_code', 'like', "%{$request->search}%");
            })
            ->when($selectedDate, function ($q) use ($selectedDate) {
                $q->whereDate('scanned_at', $selectedDate);
            })
            ->latest('scanned_at')
            ->paginate(6)
            ->withQueryString();

        // The OTHER kind of warning, kept in a table of its own rather than
        // mixed into the rows above.
        //
        // They are not two views of one thing. An entry flag is a judgement
        // about a row of data the system wrote; a frame warning is a guard
        // pointing at a photograph and saying "look at this one". Forcing
        // them into one table would mean inventing empty cells for whichever
        // fields the other kind does not have — a frame has no SR code, an
        // entry has no picture — and a table full of blanks is a table nobody
        // reads.
        $frameWarnings = CapturedFrame::whereNotNull('flagged_at')
            // Filtered by when the frame was taken, which is what the date
            // filter means everywhere else on this page: the day of the event.
            // Filtering on flagged_at instead would let the same date show a
            // frame captured in September under a September heading, which
            // reads as a mistake.
            ->when($selectedDate, function ($q) use ($selectedDate) {
                $q->whereDate('captured_date', $selectedDate);
            })
            ->orderByDesc('flagged_at')
            ->get(['id', 'image_path', 'captured_date', 'captured_time', 'camera_name', 'flagged_at', 'flagged_by']);

        // A warning on a photo that has since been deleted cannot be reviewed,
        // and the rows are already out of chronological order by when they were
        // flagged, so the one this date could pull forward is unknown until the
        // page is built. Paginating before the file check would mean a page of
        // six that shows two, which looks broken rather than filtered.
        $frameWarnings = $frameWarnings->filter(
            fn (CapturedFrame $frame) => $frame->image_path && Storage::disk('public')->exists($frame->image_path)
        )->values();

        $warnedFrameTotal = CapturedFrame::whereNotNull('flagged_at')->count();

        return view('auth.admin_flagged', compact(
            'flagged',
            'selectedDate',
            'frameWarnings',
            'warnedFrameTotal',
        ));
    }

    // ACTION: unflag an entry (removes it from the flagged list and clears the flag in entry_records).
    public function unflag($id)
    {
        $entry = EntryLog::findOrFail($id);
        $entry->update(['is_flagged' => false, 'flag_reason' => null]);

        // Keep entry_records in sync with entry_logs so Manage Records and CSV export reflect the unflagged status.
        if ($entry->sr_code && $entry->scanned_at) {
            $date = $entry->scanned_at->toDateString();
            $time = $entry->scanned_at->format('H:i:s');

            $matchedRecord = EntryRecord::where('sr_code', $entry->sr_code)
                ->whereDate('entry_date', $date)
                ->where('entry_time', $time)
                ->first();

            if (! $matchedRecord) {
                $matchedRecord = EntryRecord::where('sr_code', $entry->sr_code)
                    ->whereDate('entry_date', $date)
                    ->whereNotNull('flag_reason')
                    ->latest('id')
                    ->first();
            }

            $matchedRecord?->update(['flag_reason' => null]);
        }

        return back()->with('success', 'Entry unflagged.');
    }
}