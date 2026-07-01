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
            ->when($request->search, function ($q) use ($request) {
                $q->where('full_name', 'like', "%{$request->search}%")
                  ->orWhere('sr_code', 'like', "%{$request->search}%");
            })
            ->when($request->date, function ($q) use ($request) {
                $q->whereDate('created_at', $request->date);
            })
            ->paginate(6)
            ->withQueryString();

        return view('auth.admin_flagged', compact('flagged'));
    }

    public function unflag($id)
    {
        try {
            $entry = EntryLog::findOrFail($id);
            $entry->update(['is_flagged' => false]);
            return back()->with('success', 'Entry unflagged.');
        } catch (\Throwable $e) {
            return back()->with('error', 'Failed to unflag entry.');
        }
    }
}