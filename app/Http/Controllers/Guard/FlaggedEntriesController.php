<?php

namespace App\Http\Controllers\Guard;

use App\Http\Controllers\Controller;
use App\Models\EntryLog;
use Illuminate\Http\Request;

// GUARD FLAGGED ENTRIES CONTROLLER
// The guard can SEE the flagged entries (same list the admin sees) so they
// know which students were flagged at the gate — but this page is READ-ONLY:
// only the admin can unflag an entry. The guard sees no unflag control and
// there is no unflag route on the guard side at all, so the panel cannot
// change a flag even by typing a URL.
class FlaggedEntriesController extends Controller
{
    // Main page: list of flagged entries with search/date filter (view only).
    public function index(Request $request)
    {
        // Dates that have not happened yet have no data and must not be
        // usable: a future date is ignored, so the page falls back to
        // showing every date.
        $selectedDate = ($request->filled('date') && $request->date <= now()->toDateString())
            ? $request->date
            : null;

        // Same rule as the admin list: only the LATEST flagged entry per
        // student per day, so one busy day is not repeated on every page.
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

        return view('auth.guard_flagged', compact('flagged', 'selectedDate'));
    }
}