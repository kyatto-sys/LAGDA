<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use App\Models\EntryLog;
use App\Models\CapturedFrame;
use App\Models\DeniedEntry;
use App\Models\EntryRecord;
use Illuminate\Support\Facades\Storage;

// FLAGGED ENTRIES CONTROLLER (Admin)
//
// Everything here is something that wants a second look. Two lists:
//
//   1. Entry Flags — students, in one table. A rapid re-entry and a student
//      turned away at the gate are the same columns: same person, same day,
//      same question of "why did this happen", and one reason string saying
//      which. Splitting them across two tables meant an admin scanning for a
//      repeated student had to read both and know neither was complete.
//
//   2. Frame Warnings — photographs. A guard pointing at a picture is not a
//      row of data and cannot be made into one: it has no SR code, no name,
//      no department.
//
// Refused scans live in their own table (denied_entries) and never enter
// entry_logs — see that migration, because it is not tidiness: recentScan()
// answers the YOLO camera out of entry_logs, and a refused scan found there
// would tell the camera the vehicle had legitimately passed.
class FlaggedEntriesController extends Controller
{
    public function index(Request $request)
    {
        // Dates that have not happened yet have no data and must not be
        // usable: a future date is ignored, so the page falls back to
        // showing every date.
        $selectedDate = ($request->filled('date') && $request->date <= now()->toDateString())
            ? $request->date
            : null;

        // Two tabs, not three. An unknown value falls back to the entry flags
        // rather than erroring, so an old bookmark or a typo still opens.
        $view = $request->view === 'frames' ? 'frames' : 'entries';

        // ---- One list of students, from two tables ----
        //
        // The two sources are merged by hand because a UNION cannot paginate
        // itself in Laravel and two paginators cannot become one ordered list.
        // Only the id and the timestamp come out of each query first: that is
        // all the ordering needs, and it keeps the merge cheap on a list that
        // runs to a row per student per day. The full rows for the six on
        // screen are fetched afterwards, by id.
        $entryKeys = EntryLog::where('is_flagged', true)
            // Every flagged entry is its own row. This used to collapse them
            // to one per student per day, on the theory that two flags for one
            // student on one day was one thing happening twice — but it was two
            // things: the vehicle came back in twice. A student who went out
            // to lunch and came back and then came back again has two
            // re-entries, and an admin looking at the second one needs to be
            // able to see the first without scrolling back through the day.
            ->when($request->search, function ($q) use ($request) {
                $q->where('full_name', 'like', "%{$request->search}%")
                  ->orWhere('sr_code', 'like', "%{$request->search}%");
            })
            ->when($selectedDate, fn ($q) => $q->whereDate('scanned_at', $selectedDate))
            ->get(['id', 'scanned_at'])
            ->map(fn ($row) => ['kind' => 'entry', 'id' => $row->id, 'at' => $row->scanned_at]);

        $deniedKeys = DeniedEntry::outstanding()
            ->when($request->search, function ($q) use ($request) {
                // The same box. A refused scan is about a student too, so
                // searching this table is what an admin means by it.
                $q->where('full_name', 'like', "%{$request->search}%")
                  ->orWhere('sr_code', 'like', "%{$request->search}%");
            })
            ->when($selectedDate, fn ($q) => $q->whereDate('denied_at', $selectedDate))
            ->get(['id', 'denied_at'])
            ->map(fn ($row) => ['kind' => 'denied', 'id' => $row->id, 'at' => $row->denied_at]);

        $merged = collect($entryKeys)
            ->concat($deniedKeys)
            ->sortByDesc('at')
            ->values();

        $perPage = 6;
        $page = max(1, (int) $request->input('page', 1));
        $window = $merged->forPage($page, $perPage)->values();

        // Full rows for this page only.
        $entryRows = EntryLog::whereIn('id', $window->where('kind', 'entry')->pluck('id'))
            ->get()->keyBy('id');
        $deniedRows = DeniedEntry::whereIn('id', $window->where('kind', 'denied')->pluck('id'))
            ->get()->keyBy('id');

        $flagged = new LengthAwarePaginator(
            $window->map(function (array $key) use ($entryRows, $deniedRows) {
                $row = $key['kind'] === 'entry'
                    ? $entryRows->get($key['id'])
                    : $deniedRows->get($key['id']);

                return (object) [
                    'kind'         => $key['kind'],
                    'id'           => $key['id'],
                    'sr_code'      => $row->sr_code,
                    'full_name'    => $row->full_name,
                    'department'   => $row->department,
                    'vehicle_type' => $row->vehicle_type,
                    // The two logs spell it differently — sticker_number on the
                    // online log, sticker_no on the permanent one — because they
                    // were written by different people at different times. The
                    // admin is looking at one list, so the page shows one column
                    // and the difference stops at this line.
                    'sticker'      => $row->sticker_number ?? $row->sticker_no,
                    'when'         => $row->scanned_at ?? $row->denied_at,
                    'flag_reason'  => $row->flag_reason,
                ];
            })->values(),
            $merged->count(),
            $perPage,
            $page,
            ['path' => request()->url(), 'query' => request()->query()]
        );

        // ---- Photographs ----
        $frameWarnings = CapturedFrame::whereNotNull('flagged_at')
            // Filtered by when the frame was taken, which is what the date
            // filter means everywhere else on this page: the day of the event.
            // Filtering on flagged_at instead would let a frame captured in
            // September appear under a September heading with an October
            // warning date, which reads as a mistake.
            ->when($selectedDate, fn ($q) => $q->whereDate('captured_date', $selectedDate))
            ->orderByDesc('flagged_at')
            ->get(['id', 'image_path', 'captured_date', 'captured_time', 'flagged_at', 'flagged_by']);

        // A warning on a photo that has since been deleted cannot be reviewed,
        // so it is dropped rather than linked to a broken image.
        $frameWarnings = $frameWarnings->filter(
            fn (CapturedFrame $frame) => $frame->image_path && Storage::disk('public')->exists($frame->image_path)
        )->values();

        return view('auth.admin_flagged', compact(
            'flagged',
            'selectedDate',
            'view',
            'frameWarnings',
        ));
    }

/**
     * ACTION: download what is on screen as CSV.
     *
     * Exports exactly the rows the list shows, honouring the same search and
     * date filter — an admin who has narrowed the page to one day downloads
     * that day, not every flagged row the system has ever kept.
     *
     * The two sources are merged and ordered the same way the page merges and
     * orders them, so the file and the list can be read against each other
     * row for row. Only id and timestamp come out of each query for the same
     * reason as the page: this list runs to a row per student per day, and
     * dragging every column across just to order it is wasted work.
     */
    public function export(Request $request)
    {
        try {
            $selectedDate = ($request->filled('date') && $request->date <= now()->toDateString())
                ? $request->date
                : null;

            $entryKeys = EntryLog::where('is_flagged', true)
                ->when($request->search, function ($q) use ($request) {
                    $q->where('full_name', 'like', "%{$request->search}%")
                      ->orWhere('sr_code', 'like', "%{$request->search}%");
                })
                ->when($selectedDate, fn ($q) => $q->whereDate('scanned_at', $selectedDate))
                ->get(['id', 'scanned_at'])
                ->map(fn ($row) => ['kind' => 'entry', 'id' => $row->id, 'at' => $row->scanned_at]);

            $deniedKeys = DeniedEntry::outstanding()
                ->when($request->search, function ($q) use ($request) {
                    $q->where('full_name', 'like', "%{$request->search}%")
                      ->orWhere('sr_code', 'like', "%{$request->search}%");
                })
                ->when($selectedDate, fn ($q) => $q->whereDate('denied_at', $selectedDate))
                ->get(['id', 'denied_at'])
                ->map(fn ($row) => ['kind' => 'denied', 'id' => $row->id, 'at' => $row->denied_at]);

            $merged = collect($entryKeys)
                ->concat($deniedKeys)
                ->sortByDesc('at')
                ->values();

            $entryRows = EntryLog::whereIn('id', $merged->where('kind', 'entry')->pluck('id'))->get()->keyBy('id');
            $deniedRows = DeniedEntry::whereIn('id', $merged->where('kind', 'denied')->pluck('id'))->get()->keyBy('id');

            $filename = 'flagged_entries_' . now()->format('Ymd_His') . '.csv';
            $headers = [
                'Content-Type'        => 'text/csv',
                'Content-Disposition' => "attachment; filename=\"$filename\"",
            ];

            $callback = function () use ($merged, $entryRows, $deniedRows) {
                $handle = fopen('php://output', 'w');
                fputcsv($handle, [
                    '#', 'SR Code', 'Full Name', 'Dept', 'Vehicle Type', 'Sticker No.',
                    'Date', 'Time', 'Flag Reason',
                ]);

                // 1, 2, 3 — the same numbering the page shows, so a row can be
                // named across the two without either side counting.
                foreach ($merged as $index => $key) {
                    $row = $key['kind'] === 'entry'
                        ? $entryRows->get($key['id'])
                        : $deniedRows->get($key['id']);

                    $when = $row->scanned_at ?? $row->denied_at;

                    fputcsv($handle, [
                        $index + 1,
                        $row->sr_code,
                        $row->full_name,
                        $row->department ?: '',
                        $row->vehicle_type ?: '',
                        $row->sticker_number ?? $row->sticker_no,
                        $when->format('F d, Y'),
                        $when->format('h:i:s A'),
                        $row->flag_reason,
                    ]);
                }

                fclose($handle);
            };

            return response()->stream($callback, 200, $headers);
        } catch (\Throwable $e) {
            return back()->with('error', 'Failed to export flagged entries.');
        }
    }

    /**
     * ACTION: unflag a flagged entry.
     *
     * Clears the flag in entry_logs AND in the matching entry_records row, so
     * Manage Records and the CSV export reflect the unflagged status and not
     * just this page. Two log tables holding one fact about one scan is the
     * group's existing shape; unflagging only one of them would leave the
     * export still saying the entry was flagged.
     */
    public function unflag($id)
    {
        $entry = EntryLog::findOrFail($id);
        $entry->update(['is_flagged' => false, 'flag_reason' => null]);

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

    /**
     * ACTION: clear a guard's warning on a captured frame.
     *
     * The warning is cleared, not hidden, so the frame goes back to being an
     * ordinary frame in every view. A frame with no warning on it and a frame
     * whose warning was dismissed are the same thing to the guard standing at
     * the wall, and a cleared warning left in place would come back on the next
     * capture refresh.
     */
    public function clearFrameWarning($id)
    {
        $frame = CapturedFrame::findOrFail($id);
        $frame->update(['flagged_at' => null, 'flagged_by' => null]);

        return back()->with('success', 'Frame warning cleared.');
    }

    /**
     * ACTION: clear a refused entry.
     *
     * Marked, not deleted. A refusal is the record of somebody being turned
     * away at the gate and is not the admin's to erase — it stops being shown
     * and stops counting, which is all unflag ever meant.
     */
    public function clearDenied($id)
    {
        $row = DeniedEntry::findOrFail($id);
        $row->update(['cleared_at' => now()]);

        return back()->with('success', 'Denied entry cleared.');
    }
}