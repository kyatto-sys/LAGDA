<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\EntryRecord;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Writer\SvgWriter;
use Illuminate\Support\Facades\Log;

// STUDENT DASHBOARD CONTROLLER
// The student's home page after logging in. It shows:
// the student's first vehicle, all vehicles, the latest entry,
// and their QR code. If the student does not have a profile QR yet,
// it is automatically generated here (so it can be downloaded right away).
class DashboardController extends Controller
{
    // Main page: get the student's data and show it in student_dashboard.
    public function index()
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
        $entryLogs = EntryRecord::where('sr_code', $user->sr_code)->latest()->paginate(5);
        $lastEntry = $entryLogs->first();

        $this->ensureProfileQr($user, $vehicle);

        return view('auth.student_dashboard', compact('vehicle', 'vehicles', 'entryLogs', 'lastEntry'));
    }

    // HELPER: if the student has no profile_qr_code yet, generate one.
    // The QR content is an ENCRYPTED JSON (name, sr_code, plate number) —
    // it cannot be read casually, the server key is required.
    private function ensureProfileQr($user, $vehicle)
    {
        if ($user->profile_qr_code) {
            return;
        }

        try {
            $data = json_encode([
                'name'         => $user->name,
                'sr_code'      => $user->sr_code,
                'plate_number' => optional($vehicle)->plate_number ?? '',
            ]);

            $encrypted = Crypt::encryptString($data);

            $result = (new Builder(
                data: $encrypted,
                writer: new SvgWriter(),
                size: 200,
            ))->build();

            $user->update(['profile_qr_code' => $result->getString()]);
        } catch (\Throwable $e) {
            Log::error('Profile QR generation failed for user ' . $user->id . ': ' . $e->getMessage());
        }
    }
}
