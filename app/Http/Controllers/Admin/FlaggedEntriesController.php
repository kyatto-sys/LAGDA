<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\EntryLog;

class FlaggedEntriesController extends Controller
{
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

    public function unflag($id)
    {
        $entry = EntryLog::findOrFail($id);
        $entry->update(['is_flagged' => false, 'flag_reason' => null]);
        return back()->with('success', 'Entry unflagged.');
    }
}