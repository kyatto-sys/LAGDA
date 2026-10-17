<?php

namespace App\Http\Controllers\Guard;

use App\Http\Controllers\Controller;
use App\Models\EntryRecord;
use Illuminate\Http\Request;

class RecordsController extends Controller
{
    public function index(Request $request)
    {
        $userType = $request->input('user_type', 'student');

        if ($userType === 'guest') {
            $query = \App\Models\GuestRecord::query();
            if ($request->filled('search')) {
                $search = $request->search;
                // Every column the guest table shows, not the name alone.
                $query->where(function ($q) use ($search) {
                    $q->where('full_name', 'like', "%$search%")
                      ->orWhere('qr_code', 'like', "%$search%")
                      ->orWhere('entry_date', 'like', "%$search%")
                      ->orWhere('entry_time', 'like', "%$search%");
                });
            }
            if ($request->filled('date')) {
                $query->whereDate('entry_date', $request->date);
            }
            // Newest first. entry_date has no time part, so entry_time (and
            // then id as a tiebreaker) is needed for same-day scans.
            $records = $query
                ->orderByDesc('entry_date')
                ->orderByDesc('entry_time')
                ->orderByDesc('id')
                ->get();
            return view('auth.guard_records', compact('records', 'userType'));
        }

        // Student tab: guest passes (sr_code = 'GUEST') are excluded —
        // they have their own guest_records table + guest tab.
        $query = EntryRecord::excludeGuests();
        // Every column the table shows is searchable, same as the admin
        // list on Manage Records — the two pages read the same rows.
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('sr_code', 'like', "%$search%")
                  ->orWhere('full_name', 'like', "%$search%")
                  ->orWhere('dept', 'like', "%$search%")
                  ->orWhere('vehicle_type', 'like', "%$search%")
                  ->orWhere('entry_date', 'like', "%$search%")
                  ->orWhere('entry_time', 'like', "%$search%")
                  ->orWhere('sticker_no', 'like', "%$search%");
            });
        }
        if ($request->filled('date')) {
            $query->whereDate('entry_date', $request->date);
        }

        // Newest first. entry_date has no time part, so entry_time (and then
        // id as a tiebreaker) is needed for same-day scans.
        $records = $query
            ->orderByDesc('entry_date')
            ->orderByDesc('entry_time')
            ->orderByDesc('id')
            ->get();
        return view('auth.guard_records', compact('records', 'userType'));
    }
}
