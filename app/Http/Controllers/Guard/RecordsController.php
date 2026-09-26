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
                $query->where('full_name', 'like', "%$search%");
            }
            if ($request->filled('date')) {
                $query->whereDate('entry_date', $request->date);
            }
            $records = $query->latest('entry_date')->paginate(10)->withQueryString();
            return view('auth.guard_records', compact('records', 'userType'));
        }

        // Student tab: guest passes (sr_code = 'GUEST') are excluded —
        // they have their own guest_records table + guest tab.
        $query = EntryRecord::excludeGuests();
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
        return view('auth.guard_records', compact('records', 'userType'));
    }
}
