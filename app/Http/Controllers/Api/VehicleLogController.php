<?php

namespace App\Http\Controllers\Api;

use App\Helpers\EntryFlag;
use App\Http\Controllers\Controller;
use App\Models\CapturedFrame;
use App\Models\EntryLog;
use App\Models\EntryRecord;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * VehicleLogController — the API used by LAGDA-YOLO.
 *
 * It answers the YOLO gate's calls (the camera detection):
 *   - recentScan()    -> "Did a student just scan?" (GET)
 *   - storeLog()      -> "A compliant vehicle passed — log it" (POST)
 *   - storeViolation() -> "Someone violated — log it + save the evidence" (POST)
 */
class VehicleLogController extends Controller
{
    /**
     * Get the latest QR scan that has not been used yet.
     * GET /api/student/recent-scans?student_id=<sr_code>[&plate_number=...][&is_guest=1]
     *
     * Flow: a student scans the QR at the kiosk -> the car passes
     * through the gate -> the YOLO asks "who is this student?" to
     * link the vehicle to the student. For guests, the YOLO sends
     * is_guest=1 (legacy: student_id=GUEST) to match the guest scan.
     */
    public function recentScan(Request $request)
    {
        $oneMinuteAgo = now()->subMinute();   // the valid window is only 1 minute

        // Only QR-style gate scans count — and only those NOT yet consumed
        // (consumed_at = null). A single scan can be used by only ONE vehicle
        // pass, so it cannot be reused by another.
        //
        // Both sources represent "a student scanned a QR at the gate":
        //   - 'qr'  : scanned at the GUARD PANEL (website browser)
        //   - 'api' : scanned at the PI KIOSK (apiLookup / offline sync-upload)
        // The YOLO camera must see BOTH so a vehicle at the Pi kiosk is not
        // wrongly flagged as a violation. 'yolo' (the camera's own passes) is
        // excluded on purpose.
        $query = EntryLog::whereIn('source', ['qr', 'api'])
            ->whereNull('consumed_at')
            ->where('scanned_at', '>=', $oneMinuteAgo);

        // If the YOLO says this is a guest (is_guest=1), match the guest
        // scan directly. (Legacy clients send student_id=GUEST instead —
        // still honored so old kiosk software keeps working.)
        if ($request->boolean('is_guest')) {
            $query->where('sr_code', 'GUEST');
        } elseif ($request->filled('student_id')) {
            // If the YOLO provided a student_id (sr_code), filter to that
            // student's scan directly (the YOLO knows the student from the
            // scan session — its client sends `student_id`).
            $query->where('sr_code', $request->student_id);
        } elseif ($request->filled('plate_number')) {
            // Legacy fallback: filter by the vehicle's owner instead.
            $vehicle = Vehicle::where('plate_number', $request->plate_number)
                ->with('user')
                ->first();

            // No vehicle with that plate -> no scan can match.
            if (!$vehicle || !$vehicle->user) {
                return response()->json(['scanned' => false]);
            }

            // Sticker expired -> not allowed in.
            if ($vehicle->isExpired()) {
                return response()->json(['scanned' => false, 'reason' => 'vehicle_expired']);
            }

            // Only look for the scan of the student OWNING this vehicle.
            $query->where('sr_code', $vehicle->user->sr_code);
        }

        // Get the latest scan.
        $recent = $query->latest('scanned_at')->first();

        if ($recent) {
            // CLAIM the scan immediately (mark it as consumed) — so the next
            // vehicle cannot use the same scan.
            $recent->update(['consumed_at' => now()]);

            return response()->json([
                'scanned'    => true,
                'student_id' => $recent->sr_code,   // which student it is
                'full_name'  => $recent->full_name, // for display/log
                'scanned_at' => $recent->scanned_at->toIso8601String(),
            ]);
        }

        return response()->json(['scanned' => false]);   // no pending scan
    }

    /**
     * Verify a compliant vehicle pass — DETECTION ONLY, writes no entry rows.
     * POST /api/student/vehicle-log
     *
     * Called by the YOLO when a vehicle passes. The QR scan already logged
     * the visit (guard panel / kiosk / sync own ALL EntryRecords, and the
     * guest scan owns GuestRecords), so this endpoint only verifies and
     * leaves a lightweight yolo trace in entry_logs for audit + replay
     * dedupe. It never creates an EntryRecord — one visit is always
     * exactly one row, no matter how many times the camera sees it.
     * Returns the covering scan-entry id when one exists (else null).
     */
    public function storeLog(Request $request)
    {
        // Validate the format of the request.
        $request->validate([
            'plate_number' => 'required|string',
            'timestamp'    => 'required|date_format:Y-m-d\TH:i:sP',
            'student_id'   => 'nullable|string',
            'client_id'    => 'nullable|string',
            'is_guest'     => 'nullable|boolean',
        ]);

        // GUEST pass? Guests are identified by is_guest=1 (legacy clients
        // send student_id=GUEST instead — still honored). The guest scan
        // already logged a GuestRecord, so there is nothing to write here.
        $isGuest = $request->boolean('is_guest')
            || ($request->filled('student_id') && $request->student_id === 'GUEST');

        if ($isGuest) {
            return response()->json([
                'status'   => 'compliant_logged',
                'entry_id' => null,
            ]);
        }

        // Find the vehicle (and its owner) using the plate number.
        $vehicle = Vehicle::where('plate_number', $request->plate_number)
            ->with('user')
            ->first();

        $user = $vehicle?->user;

        // IMPORTANT: The YOLO gate has no license-plate recognition —
        // so the plate_number is always "UNKNOWN". If the plate is not registered,
        // fall back to the student_id from the QR scan so the
        // entry is still linked to the correct student.
        if (!$user && $request->filled('student_id')) {
            $user = User::where('sr_code', $request->student_id)->first();
        }

        if (!$user) {
            return response()->json([
                'status' => 'error',
                'message' => 'No vehicle or owner found for plate number.',
            ], 404);
        }

        // The YOLO gate has no license-plate recognition, so plate_number
        // is always "UNKNOWN" and $vehicle is null here.
        // Resolve the vehicle: if the student owns 1 vehicle, use it.
        // If the student owns 2+ vehicles, match the vehicle using the sticker number
        // they just scanned at the gate.
        if (!$vehicle && $user) {
            if ($user->vehicles->count() === 1) {
                $vehicle = $user->vehicles->first();
            } else {
                $recentScan = EntryLog::where('sr_code', $user->sr_code)
                    ->whereIn('source', ['qr', 'api'])
                    ->whereNotNull('sticker_number')
                    ->latest('scanned_at')
                    ->first();

                if ($recentScan) {
                    $vehicle = $user->vehicles()
                        ->where('sticker_number', $recentScan->sticker_number)
                        ->first();
                }
            }
        }

        // OFFLINE-FIRST: if this exact event was already recorded (a replay
        // from the Pi's buffered queue after a network blip), don't create a
        // duplicate. The Pi sends its own unique client_id for this.
        if ($request->filled('client_id')) {
            $existing = EntryLog::where('source', 'yolo')
                ->where('client_id', $request->client_id)
                ->first();
            if ($existing) {
                return response()->json([
                    'status'    => 'already_recorded',
                    'entry_id'  => $existing->id,
                ]);
            }
        }

        // --- Validity checks (like the guard scan) ---

        // Is the account deactivated?
        if (!$user->is_active) {
            return response()->json([
                'status' => 'error',
                'message' => 'Access denied: Account is deactivated.',
            ], 403);
        }

        // Is the registration expired? — the ACCOUNT's expiration_date no
        // longer answers for a vehicle. It is stamped once when the student
        // first registers and never moves with the stickers, so letting it
        // through here would turn away a compliant vehicle months after its
        // own renewal because another vehicle's registration year had ended.
        // Vehicles stand alone: the check below is the one that speaks.

        // Is the vehicle's sticker expired?
        if ($vehicle?->valid_until && $vehicle->valid_until->isPast()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Access denied: Vehicle sticker expired on ' . $vehicle->valid_until->format('F j, Y') . '.',
            ], 403);
        }

        $entryDate = now()->parse($request->timestamp);

        // The covering scan-entry (if any) — for reference only. No new
        // EntryRecord is ever created here, so no date window is needed.
        $coveringEntry = EntryRecord::where('sr_code', $user->sr_code)
            ->latest('id')
            ->first();

        // Lightweight yolo trace (audit + replay dedupe) — NOT an entry row.
        EntryLog::create([
            'sr_code'        => $user->sr_code,
            'full_name'      => $user->name,
            'department'     => $user->department,
            'vehicle_type'   => $vehicle?->vehicle_type ?? 'Unknown',
            'sticker_number' => $vehicle?->sticker_number,
            'scanned_at'     => $entryDate,
            'source'         => 'yolo',
            'client_id'      => $request->client_id,
        ]);

        Log::info('YOLO verified compliant pass', [
            'plate' => $request->plate_number,
            'sr_code' => $user->sr_code,
        ]);

        return response()->json([
            'status'   => 'ok',
            'entry_id' => $coveringEntry?->id,
        ]);
    }

    /**
     * Log a VIOLATION + save the evidence image.
     * POST /api/student/vehicle-violation
     *
     * Called by the YOLO when someone violates (e.g. no QR scan
     * authorizing it, or a compliance issue). The captured frame is
     * uploaded as evidence.
     */
    public function storeViolation(Request $request)
    {
        // Validate: an evidence image is required (max 10MB).
        $request->validate([
            'plate_number' => 'required|string',
            'timestamp'    => 'required|date_format:Y-m-d\TH:i:sP',
            'evidence'     => 'required|image|max:10240',
            'client_id'    => 'nullable|string',
        ]);

        $vehicle = Vehicle::where('plate_number', $request->plate_number)
            ->with('user')
            ->first();

        $user = $vehicle?->user;
        $violationTime = now()->parse($request->timestamp);

        // OFFLINE-FIRST: skip a replayed event (Pi buffered queue) so the
        // violation + evidence are not recorded twice.
        if ($request->filled('client_id')) {
            $existing = EntryLog::where('source', 'yolo')
                ->where('client_id', $request->client_id)
                ->first();
            if ($existing) {
                return response()->json([
                    'status'       => 'already_recorded',
                    'violation_id' => $existing->id,
                ]);
            }
        }

        // Log the violation (the student can be UNKNOWN if there is no plate match).
        $entryLog = EntryLog::create([
            'sr_code'        => $user?->sr_code ?? 'UNKNOWN',
            'full_name'      => $user?->name ?? 'Unknown',
            'department'     => $user?->department ?? 'N/A',
            'vehicle_type'   => $vehicle?->vehicle_type ?? 'Unknown',
            'sticker_number' => $vehicle?->sticker_number,
            'flag_reason'    => EntryFlag::GATE_BYPASS,
            'is_flagged'     => true,
            'scanned_at'     => $violationTime,
            'source'         => 'yolo',
            'client_id'      => $request->client_id,
        ]);

        // Save the evidence image in public storage (storage/app/public/violations/).
        $path = $request->file('evidence')->store('violations', 'public');

        // File the frame as EVIDENCE only — captured, but NOT flagged.
        // A warning on a photo is a judgement, and the machine does not get
        // to make it: it lands in the Frame Warnings badge the instant the
        // gate fires, before anyone has looked at it. The guard raises (and
        // lowers) the warning from the Captured Frames page — that toggle is
        // the only thing that sets flagged_at.
        CapturedFrame::create([
            'camera_name'   => 'YOLO Gate Camera',
            'image_path'    => $path,
            'captured_date' => $violationTime->toDateString(),
            'captured_time' => $violationTime->format('H:i:s'),
        ]);

        Log::warning('YOLO logged violation', [
            'plate'  => $request->plate_number,
            'log_id' => $entryLog->id,
        ]);

        return response()->json([
            'status'       => 'violation_logged',
            'violation_id' => $entryLog->id,
            'evidence_url' => Storage::url($path),   // URL of the evidence for the admin to view
        ]);
    }
}
