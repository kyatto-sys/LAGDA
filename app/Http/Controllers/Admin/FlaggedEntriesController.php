<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\EntryLog;

// CONTROLLER NG FLAGGED ENTRIES (Admin)
// Ang page ng mga "may problema" na pagpasok — hal. expired sticker,
// invalid, o may nakitang aberya. Ginagamit ng subquery na ito para isang
// flagged entry lang bawat estudyante kada araw ang ipakita (ang pinaka-bago).
class FlaggedEntriesController extends Controller
{
    // Main page: listahan ng flagged entries na may search/date filter.
    public function index(Request $request)
    {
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
            ->when($request->date, function ($q) use ($request) {
                $q->whereDate('scanned_at', $request->date);
            })
            ->latest('scanned_at')
            ->paginate(6)
            ->withQueryString();

        return view('auth.admin_flagged', compact('flagged'));
    }

    // AKSIYON: i-unflag ang isang entry (aalisin sa flagged list).
    public function unflag($id)
    {
        $entry = EntryLog::findOrFail($id);
        $entry->update(['is_flagged' => false, 'flag_reason' => null]);
        return back()->with('success', 'Entry unflagged.');
    }
}