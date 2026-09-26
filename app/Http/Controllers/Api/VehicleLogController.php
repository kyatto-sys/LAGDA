<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Helpers\EntryFlag;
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
     * GET /api/student/recent-scans?student_id=<sr_code>[&plate_number=...]
     *
     * Flow: a student scans the QR at the kiosk -> the car passes
     * through the gate -> the YOLO asks "who is this student?" to
     * link the vehicle to the student.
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

        // If the YOLO provided a student_id (sr_code), filter to that
        // student's scan directly (the YOLO knows the student from the
        // scan session — its client sends `student_id`).
        if ($request->filled('student_id')) {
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
     * Log a compliant vehicle pass.
     * POST /api/student/vehicle-log
     *
     * Called by the YOLO when the vehicle passes properly (no violation).
     * The YOLO only VERIFIES — the QR scan already logged the visit, so if
     * a scan-entry exists for this student within 15 minutes of the pass,
     * no new EntryRecord is created (otherwise every visit would produce
     * two rows: scan + pass). Without a recent scan-entry (e.g. the scan
     * hasn't synced yet), the pass itself is recorded as a safety net.
     */
    public function storeLog(Request $request)
    {
        // Validate the format of the request.
        $request->validate([
            'plate_number' => 'required|string',
            'timestamp'    => 'required|date_format:Y-m-d\TH:i:sP',
            'student_id'   => 'nullable|string',
            'client_id'    => 'nullable|string',
        ]);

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
            // Guest passes (student_id = "GUEST") have no registered user —
            // still record the pass so it appears in the guard's records.
            if ($request->filled('student_id') && $request->student_id === 'GUEST') {
                $passTime = now()->parse($request->timestamp);
                $entry = EntryRecord::create([
                    'sr_code'           => 'GUEST',
                    'full_name'         => 'Guest',
                    'dept'              => 'N/A',
                    'vehicle_type'      => 'N/A',
                    'entry_date'        => $passTime->toDateString(),
                    'entry_time'        => $passTime->format('H:i:s'),
                    'sticker_no'        => '',
                    'sticker_validity'  => 'Valid',
                    'flag_reason'       => null,
                ]);
                return response()->json([
                    'status'   => 'compliant_logged',
                    'entry_id' => $entry->id,
                ]);
            }
            return response()->json([
                'status' => 'error',
                'message' => 'No vehicle or owner found for plate number.',
            ], 404);
        }

        // The YOLO gate has no license-plate recognition, so plate_number
        // is always "UNKNOWN" and $vehicle is null here. If the identified
        // student owns exactly ONE vehicle, use it — so vehicle_type,
        // sticker number, and validity resolve correctly instead of
        // 'Unknown'. (With 2+ vehicles the correct one can't be
        // determined, so it stays 'Unknown'.)
        if (!$vehicle && $user && $user->vehicles->count() === 1) {
            $vehicle = $user->vehicles->first();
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

        // Is the registration expired?
        if ($user->expiration_date && $user->expiration_date->isPast()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Access denied: Registration expired on ' . $user->expiration_date->format('F j, Y') . '.',
            ], 403);
        }

        // Is the vehicle's sticker expired?
        if ($vehicle?->valid_until && $vehicle->valid_until->isPast()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Access denied: Vehicle sticker expired on ' . $vehicle->valid_until->format('F j, Y') . '.',
            ], 403);
        }

        $entryDate = now()->parse($request->timestamp);

        // NO-DUPLICATE vs the scan: the QR scan already logged this visit
        // as an EntryRecord (the scan logs, the YOLO only verifies). If such
        // a record exists for this student within 15 minutes of the pass,
        // don't create another row — just leave a lightweight yolo trace
        // below. Safety net: with NO recent scan-entry, fall through and
        // record the entry (e.g. the offline scan hasn't synced yet).
        $coveringEntry = EntryRecord::where('sr_code', $user->sr_code)
            ->whereDate('entry_date', $entryDate->toDateString())
            ->whereTime('entry_time', '>=', $entryDate->copy()->subMinutes(15)->format('H:i:s'))
            ->whereTime('entry_time', '<=', $entryDate->copy()->addMinutes(15)->format('H:i:s'))
            ->latest('id')
            ->first();

        if ($coveringEntry) {
            EntryLog::create([
                'sr_code'      => $user->sr_code,
                'full_name'    => $user->name,
                'department'   => $user->department,
                'vehicle_type' => $vehicle?->vehicle_type ?? 'Unknown',
                'scanned_at'   => $entryDate,
                'source'       => 'yolo',
                'client_id'    => $request->client_id,
            ]);

            return response()->json([
                'status'   => 'ok',
                'entry_id' => $coveringEntry->id,
            ]);
        }

        // --- FLAG LOGIC: multiple entries in one day (shared rule with
        // guard/kiosk scans — YOLO passes used to skip this entirely) ---
        $flagReason = EntryFlag::forNewEntry($user->sr_code, $entryDate);
        // sticker_validity is ENUM ['Valid','Invalid','Expired'] in MySQL —
        // do not save any other value or the database will error.
        $stickerValidity = $vehicle?->valid_until
            ? ($vehicle->valid_until->isFuture() ? 'Valid' : 'Expired')
            : 'Valid';

        // Save in entry_records (the permanent log).
        $entryRecord = EntryRecord::create([
            'sr_code'          => $user->sr_code,
            'full_name'        => $user->name,
            'dept'             => $user->department,
            'vehicle_type'     => $vehicle?->vehicle_type ?? 'Unknown',
            'entry_date'       => $entryDate->toDateString(),
            'entry_time'       => $entryDate->format('H:i:s'),
            'sticker_no'       => $vehicle?->sticker_number ?? $user->sticker_no,
            'sticker_validity' => $stickerValidity,
            'flag_reason'      => $flagReason,
        ]);

        // Also save in entry_logs (with source = 'yolo' so we know
        // it came from the camera detection, not the QR scan).
        EntryLog::create([
            'sr_code'      => $user->sr_code,
            'full_name'    => $user->name,
            'department'   => $user->department,
            'vehicle_type' => $vehicle?->vehicle_type ?? 'Unknown',
            'flag_reason'  => $flagReason,
            'is_flagged'   => $flagReason !== null,
            'scanned_at'   => $entryDate,
            'source'       => 'yolo',
            'client_id'    => $request->client_id,
        ]);

        Log::info('YOLO logged compliant entry', [
            'plate' => $request->plate_number,
            'sr_code' => $user->sr_code,
        ]);

        return response()->json([
            'status'   => 'ok',
            'entry_id' => $entryRecord->id,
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
            'sr_code'      => $user?->sr_code ?? 'UNKNOWN',
            'full_name'    => $user?->name ?? 'Unknown',
            'department'   => $user?->department ?? 'N/A',
            'vehicle_type' => $vehicle?->vehicle_type ?? 'Unknown',
            'scanned_at'   => $violationTime,
            'source'       => 'yolo',
            'client_id'    => $request->client_id,
        ]);

        // Save the evidence image in public storage (storage/app/public/violations/).
        $path = $request->file('evidence')->store('violations', 'public');

        // Also record in the captured_frames table (the table of captured images).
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
