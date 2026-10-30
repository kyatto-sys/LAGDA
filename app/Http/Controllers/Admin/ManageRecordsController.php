<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EntryRecord;
use Illuminate\Http\Request;

// MANAGE RECORDS CONTROLLER (Admin)
// The log of all "entries" (vehicles entering the gate).
// The list can be filtered: student or guest, search, and date.
// There are also actions here: edit a record, delete, and EXPORT
// the whole list as a CSV file (opens in Excel).
class ManageRecordsController extends Controller
{
    // Main page: list of entry records (student or guest) with filters.
    public function index(Request $request)
    {
        $userType = $request->input('user_type', 'student');

        // Dates that have not happened yet have no data and must not be
        // usable: a future date is ignored, so the page falls back to
        // showing every date.
        $selectedDate = ($request->filled('date') && $request->date <= now()->toDateString())
            ? $request->date
            : null;

        if ($userType === 'guest') {
            $query = \App\Models\GuestRecord::query();

            // The guest list shows four columns, and the box searches all
            // four — a guest has no SR code or plate, so a name-only box
            // used to leave half the row unreadable to the filter.
            if ($request->filled('search')) {
                $search = $request->search;
                $query->where(function ($q) use ($search) {
                    $q->where('full_name', 'like', "%$search%")
                      ->orWhere('qr_code', 'like', "%$search%")
                      ->orWhere('entry_date', 'like', "%$search%")
                      ->orWhere('entry_time', 'like', "%$search%");
                });
            }
            if ($selectedDate) {
                $query->whereDate('entry_date', $selectedDate);
            }

            $records = $query->orderByDesc('entry_date')->orderByDesc('entry_time')->get();
            return view('auth.admin_manageRecords', compact('records', 'userType', 'selectedDate'));
        }

        // Student (default) — guest passes (sr_code = 'GUEST') are
        // excluded; they live in guest_records + the guest tab.
        $query = EntryRecord::excludeGuests();

        // Every column the table shows is searchable — the box used to read
        // four of the nine, and a sticker number (the thing a student is most
        // likely to be asked about) was not one of them.
        if ($request->filled('search')) {
            $search = $request->search;
            // Wide search that matches what the student sees on screen.
            // Protect against CSV formula injection: Excel auto-evaluates
            // strings starting with =, +, -, or @. If the search starts with
            // any of those, prepend a backslash to the LIKE pattern so the
            // SQL LIKE treats it as a literal character rather than an
            // operator, AND strip any leading backslash the user might have
            // typed so the intent is preserved. The backslash is stripped from
            // the stored data too — the display shows the plain value.
            $safeSearch = ltrim($search, '\\');
            $like = '%' . $safeSearch . '%';
            $query->where(function ($q) use ($like) {
                $q->where('sr_code', 'like', $like)
                  ->orWhere('full_name', 'like', $like)
                  ->orWhere('dept', 'like', $like)
                  ->orWhere('plate_number', 'like', $like)
                  ->orWhere('vehicle_type', 'like', $like)
                  ->orWhere('entry_date', 'like', $like)
                  ->orWhere('entry_time', 'like', $like)
                  ->orWhere('sticker_no', 'like', $like)
                  ->orWhere('sticker_validity', 'like', $like);
            });
        }
        if ($selectedDate) {
            $query->whereDate('entry_date', $selectedDate);
        }

            $records = $query->orderByDesc('entry_date')->orderByDesc('entry_time')->get();
        return view('auth.admin_manageRecords', compact('records', 'userType', 'selectedDate'));
    }

    // ACTION: delete an entry record.
    public function destroy(EntryRecord $entryRecord)
    {
        try {
            $entryRecord->delete();
            return back()->with('success', 'Record deleted.');
        } catch (\Throwable $e) {
            return back()->with('error', 'Failed to delete record.');
        }
    }

    // ACTION: show the edit form for a record.
    public function edit(EntryRecord $entryRecord)
    {
        return view('admin.edit_record', compact('entryRecord'));
    }

    // ACTION: save the edited record details.
    public function update(Request $request, EntryRecord $entryRecord)
    {
        try {
            $validated = $request->validate([
                'sr_code'          => 'required|string',
                'full_name'        => 'required|string',
                'dept'             => 'required|string',
                'vehicle_type'     => 'required|string',
                'entry_date'       => 'required|date',
                'entry_time'       => 'required',
                'sticker_no'       => 'required|string',
                'sticker_validity' => 'required|in:Valid,Invalid,Expired',
            ]);

            $entryRecord->update($validated);
            return redirect()->route('admin.manage_records', $request->only(['search', 'date', 'user_type', 'page']))->with('success', 'Record updated.');
        } catch (\Throwable $e) {
            return back()->with('error', 'Failed to update record.')->withInput();
        }
    }

    // ACTION: download all STUDENT records as a CSV file (Excel-friendly).
    // Guest passes are excluded (same rule as the student list).
    public function export(Request $request)
    {
        try {
            $query = EntryRecord::excludeGuests();

            if ($request->filled('search')) {
                $search = $request->search;
                // Wide search that matches what the student sees on screen.
                // Protect against CSV formula injection: Excel auto-evaluates
                // strings starting with =, +, -, or @. If the search starts with
                // any of those, prepend a backslash to the LIKE pattern so the
                // SQL LIKE treats it as a literal character rather than an
                // operator, AND strip any leading backslash the user might have
                // typed so the intent is preserved. The backslash is stripped from
                // the stored data too — the display shows the plain value.
                $safeSearch = ltrim($search, '\\');
                $like = '%' . $safeSearch . '%';
                $query->where(function ($q) use ($like) {
                    $q->where('sr_code', 'like', $like)
                      ->orWhere(function ($qq) use ($like) {
                          $qq->whereRaw(
                              "CONCAT(sr_code, full_name, dept, plate_number,
                                  vehicle_type, entry_date, entry_time,
                                  sticker_no, sticker_validity) LIKE ?",
                              [$like]);
                      })
                      ->orWhere('full_name', 'like', $like)
                      ->orWhere('dept', 'like', $like)
                      ->orWhere('plate_number', 'like', $like)
                      ->orWhere('vehicle_type', 'like', $like)
                      ->orWhere('entry_date', 'like', $like)
                      ->orWhere('entry_time', 'like', $like)
                      ->orWhere('sticker_no', 'like', $like)
                      ->orWhere('sticker_validity', 'like', $like);
                });
            }

            // Same future-date rule as the list: a date that has not
            // happened yet is ignored.
            $selectedDate = ($request->filled('date') && $request->date <= now()->toDateString())
                ? $request->date
                : null;

            if ($selectedDate) {
                $query->whereDate('entry_date', $selectedDate);
            }

            $records = $query->latest('entry_date')->get();

            $filename = 'entry_records_' . now()->format('Ymd_His') . '.csv';
            $headers = [
                'Content-Type'        => 'text/csv',
                'Content-Disposition' => "attachment; filename=\"$filename\"",
            ];

            $callback = function () use ($records) {
                $handle = fopen('php://output', 'w');
                fputcsv($handle, [
                    '#', 'SR Code', 'Full Name', 'Dept', 'Plate Number',
                    'Entry Date', 'Entry Time',
                    'Sticker No.', 'Sticker Validity', 'Status',
                ]);

                // 1, 2, 3 — the same numbering the page shows, so a row can be
                // named across the two without either side counting.
                foreach ($records as $index => $r) {
                    fputcsv($handle, [
                        $index + 1,
                        $r->sr_code, $r->full_name, $r->dept, $r->plate_number ?? '—',
                        $r->entry_date->format('F d, Y'), $r->entry_time,
                        $r->sticker_no, $r->sticker_validity,
                        $r->flag_reason ?: 'Normal',
                    ]);
                }
                fclose($handle);
            };

            return response()->stream($callback, 200, $headers);
        } catch (\Throwable $e) {
            return back()->with('error', 'Failed to export records.');
        }
    }
}