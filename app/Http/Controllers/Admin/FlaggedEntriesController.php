<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\EntryLog;
use App\Models\EntryRecord;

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

        return view('auth.admin_flagged', compact('flagged', 'selectedDate'));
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