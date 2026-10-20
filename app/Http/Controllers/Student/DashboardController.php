<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\EntryRecord;
use App\Models\User;
use Illuminate\Http\Request;

// STUDENT DASHBOARD CONTROLLER
// The student's home page after logging in. It shows:
// the student's first vehicle, all vehicles, the latest entry,
// and their QR code.
class DashboardController extends Controller
{
    // Main page: get the student's data and show it in student_dashboard.
    public function index(Request $request)
    {
        $user = auth()->user();
        $vehicles = $user->vehicles()->oldest()->get();
        $vehicle = $vehicles->first();
        // CENTRALIZED: read from entry_records — the same "logged entry
        // records" table the admin Manage Records page reads. This is the one
        // source of truth for the gate log, so the student's Recent Entry
        // Logs can never drift from what the admin sees (same sticker,
        // same vehicle type, same validity). entry_logs stays only for the
        // live/online lookups the gate systems use.
        $logs = EntryRecord::where('sr_code', $user->sr_code);

        // The small box in the logs header searches what the row shows —
        // the same columns every other list in the app offers its reader.
        if (is_string($search = $request->query('search')) && trim($search) !== '') {
            $like = '%' . trim($search) . '%';
            $logs->where(function ($q) use ($like) {
                $q->where('entry_date', 'like', $like)
                    ->orWhere('entry_time', 'like', $like)
                    ->orWhere('vehicle_type', 'like', $like)
                    ->orWhere('sticker_no', 'like', $like);
            });
        }

        // One day, picked from the chip beside the box — same shape
        // (yyyy-mm-dd) as every dated list in the app.
        if (is_string($date = $request->query('date')) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            $logs->whereDate('entry_date', $date);
        }

        $entryLogs = $logs->latest()->get();

        // LAST ENTRY FOLLOWS THE VEHICLE ON SCREEN. The dashboard's selector
        // switches vehicles without reloading, so the Last Entry box must
        // describe the vehicle on screen — not whichever of the student's
        // vehicles entered the gate last. One entry per sticker, taken from
        // the same entry_records table the Recent Entry Logs above read.
        $lastEntries = $this->lastEntryBySticker($user, $vehicles);
        $lastEntry = $vehicle ? ($lastEntries[$vehicle->sticker_number] ?? null) : null;

        return view('auth.student_dashboard', compact('vehicle', 'vehicles', 'entryLogs', 'lastEntry', 'lastEntries'));
    }

    /**
     * The most recent EntryRecord FOR EACH of the student's vehicles, keyed
     * by sticker number.
     *
     * The dashboard opens on vehicle 1, but its selector switches vehicles
     * without a reload, so every vehicle's last entry has to be ready. The
     * dashboard reads entry_records (sticker_no), which is the same table
     * the admin Manage Records page reads, so the two never disagree.
     *
     * @return array<string, EntryRecord>
     */
    private function lastEntryBySticker(User $user, $vehicles): array
    {
        // The vehicle carries sticker_number; entry_records names the same
        // value sticker_no — so the vehicles are plucked by their own column
        // and matched against the record's.
        $stickers = $vehicles->pluck('sticker_number')->filter()->values();

        if ($stickers->isEmpty()) {
            return [];
        }

        return EntryRecord::where('sr_code', $user->sr_code)
            ->whereIn('sticker_no', $stickers)
            ->latest()
            ->get()
            ->unique('sticker_no')
            ->keyBy('sticker_no')
            ->all();
    }
}
