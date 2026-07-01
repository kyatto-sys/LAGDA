<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EntryRecord;
use Illuminate\Http\Request;

class ManageRecordsController extends Controller
{
    public function index(Request $request)
    {
        $userType = $request->input('user_type', 'student');

        if ($userType === 'guest') {
            $query = \App\Models\GuestRecord::query();

            if ($request->filled('search')) {
                $search = $request->search;
                $query->where('full_name', 'like', "%$search%");
            }
            if ($request->filled('date')) {
                $query->whereDate('entry_date', $request->date);
            }

            $records = $query->latest('entry_date')->paginate(10)->withQueryString();
            return view('auth.admin_manageRecords', compact('records', 'userType'));
        }

        // Student (default)
        $query = EntryRecord::query();

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('sr_code', 'like', "%$search%")
                  ->orWhere('full_name', 'like', "%$search%")
                  ->orWhere('dept', 'like', "%$search%");
            });
        }
        if ($request->filled('date')) {
            $query->whereDate('entry_date', $request->date);
        }

        $records = $query->latest('entry_date')->paginate(10)->withQueryString();
        return view('auth.admin_manageRecords', compact('records', 'userType'));
    }

    public function destroy(EntryRecord $entryRecord)
    {
        try {
            $entryRecord->delete();
            return back()->with('success', 'Record deleted.');
        } catch (\Throwable $e) {
            return back()->with('error', 'Failed to delete record.');
        }
    }

    public function edit(EntryRecord $entryRecord)
    {
        return view('admin.edit_record', compact('entryRecord'));
    }

    public function update(Request $request, EntryRecord $entryRecord)
    {
        try {
            $validated = $request->validate([
                'sr_code'          => 'required|string',
                'full_name'        => 'required|string',
                'dept'             => 'required|string',
                'vehicle_type'     => 'required|in:Car,Motorcycle,Tricycle',
                'entry_date'       => 'required|date',
                'entry_time'       => 'required',
                'entry_status'     => 'required|string',
                'sticker_no'       => 'required|string',
                'sticker_validity' => 'required|in:Valid,Invalid,Expired',
            ]);

            $entryRecord->update($validated);
            return redirect()->route('admin.manage_records', $request->only(['search', 'date', 'user_type', 'page']))->with('success', 'Record updated.');
        } catch (\Throwable $e) {
            return back()->with('error', 'Failed to update record.')->withInput();
        }
    }

    public function export(Request $request)
    {
        try {
            $query = EntryRecord::query();

            if ($request->filled('search')) {
                $search = $request->search;
                $query->where(function ($q) use ($search) {
                    $q->where('sr_code', 'like', "%$search%")
                      ->orWhere('full_name', 'like', "%$search%")
                      ->orWhere('dept', 'like', "%$search%");
                });
            }

            if ($request->filled('date')) {
                $query->whereDate('entry_date', $request->date);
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
                    'SR Code', 'Full Name', 'Dept', 'Vehicle Type',
                    'Entry Date', 'Entry Time', 'Entry Status',
                    'Sticker No.', 'Sticker Validity',
                ]);
                foreach ($records as $r) {
                    fputcsv($handle, [
                        $r->sr_code, $r->full_name, $r->dept, $r->vehicle_type,
                        $r->entry_date->format('F d, Y'), $r->entry_time,
                        $r->entry_status, $r->sticker_no, $r->sticker_validity,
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