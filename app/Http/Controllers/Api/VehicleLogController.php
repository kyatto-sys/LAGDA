<?php

namespace App\Http\Controllers\Api;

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
 * VehicleLogController — ang API na ginagamit ng LAGDA-YOLO.
 *
 * Ito ang sumasagot sa mga tawag ng YOLO gate (ang camera detection):
 *   - recentScan()    -> "May estudyante bang kakascan lang?" (GET)
 *   - storeLog()      -> "May sumunod na compliant vehicle — i-log" (POST)
 *   - storeViolation() -> "May lumabag — i-log + i-save ang evidence" (POST)
 */
class VehicleLogController extends Controller
{
    /**
     * Kunin ang pinakabagong QR scan na hindi pa nagagamit.
     * GET /api/student/recent-scans?plate_number=...
     *
     * Flow: isang estudyante ang nag-scan ng QR sa kiosk -> dumaan ang kotse
     * sa gate -> ang YOLO ay nagtatanong "sino ang estudyanteng ito?" para
     * mai-link ang sasakyan sa estudyante.
     */
    public function recentScan(Request $request)
    {
        $oneMinuteAgo = now()->subMinute();   // 1 minuto lang ang valid na window

        // Ang mga QR scan lang ang binibilang (source = 'qr'), at iyong mga
        // HINDI pa consumed (consumed_at = null). Ang isang scan ay maaaring
        // gamitin ng ISA lang na vehicle pass — para hindi ma-reuse ng iba.
        $query = EntryLog::where('source', 'qr')
            ->whereNull('consumed_at')
            ->where('scanned_at', '>=', $oneMinuteAgo);

        // Kung may plate_number na binigay ang YOLO, i-filter sa sasakyan yan.
        if ($request->filled('plate_number')) {
            $vehicle = Vehicle::where('plate_number', $request->plate_number)
                ->with('user')
                ->first();

            // Walang sasakyang ganyan ang plate -> walang scan na magma-match.
            if (!$vehicle || !$vehicle->user) {
                return response()->json(['scanned' => false]);
            }

            // Expired ang sticker -> hindi papasok.
            if ($vehicle->isExpired()) {
                return response()->json(['scanned' => false, 'reason' => 'vehicle_expired']);
            }

            // Ang scan ng estudyanteng MAY-ARI ng sasakyang ito lang ang hahanapin.
            $query->where('sr_code', $vehicle->user->sr_code);
        }

        // Kunin ang pinakabagong scan.
        $recent = $query->latest('scanned_at')->first();

        if ($recent) {
            // CLAIM agad ang scan (markahan na consumed) — para ang susunod na
            // sasakyan ay hindi na maaaring gamitin ang parehong scan.
            $recent->update(['consumed_at' => now()]);

            return response()->json([
                'scanned'    => true,
                'student_id' => $recent->sr_code,   // sino ang estudyante
                'full_name'  => $recent->full_name, // para sa display/log
                'scanned_at' => $recent->scanned_at->toIso8601String(),
            ]);
        }

        return response()->json(['scanned' => false]);   // walang pending scan
    }

    /**
     * I-log ang isang compliant (maayos) na vehicle pass.
     * POST /api/student/vehicle-log
     *
     * Tinatawag ito ng YOLO kapag ang sasakyan ay dumaan nang maayos
     * (walang violation) — ang entry ay na-rerecord sa entry_records.
     */
    public function storeLog(Request $request)
    {
        // I-validate ang format ng request.
        $request->validate([
            'plate_number' => 'required|string',
            'timestamp'    => 'required|date_format:Y-m-d\TH:i:sP',
            'student_id'   => 'nullable|string',
        ]);

        // Hanapin ang sasakyan (at ang may-ari nito) gamit ang plate number.
        $vehicle = Vehicle::where('plate_number', $request->plate_number)
            ->with('user')
            ->first();

        $user = $vehicle?->user;

        // IMPORTANTE: Ang YOLO gate ay walang license-plate recognition —
        // kaya ang plate_number ay laging "UNKNOWN". Kung hindi registered
        // ang plate, i-fallback sa student_id na galing sa QR scan para
        // mai-link pa rin ang entry sa tamang estudyante.
        if (!$user && $request->filled('student_id')) {
            $user = User::where('sr_code', $request->student_id)->first();
        }

        if (!$user) {
            return response()->json([
                'status' => 'error',
                'message' => 'No vehicle or owner found for plate number.',
            ], 404);
        }

        // --- Mga validity checks (tulad ng guard scan) ---

        // Deactivated ba ang account?
        if (!$user->is_active) {
            return response()->json([
                'status' => 'error',
                'message' => 'Access denied: Account is deactivated.',
            ], 403);
        }

        // Expired ba ang registration?
        if ($user->expiration_date && $user->expiration_date->isPast()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Access denied: Registration expired on ' . $user->expiration_date->format('F j, Y') . '.',
            ], 403);
        }

        // Expired ba ang sticker ng sasakyan?
        if ($vehicle?->valid_until && $vehicle->valid_until->isPast()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Access denied: Vehicle sticker expired on ' . $vehicle->valid_until->format('F j, Y') . '.',
            ], 403);
        }

        $entryDate = now()->parse($request->timestamp);
        // sticker_validity ay ENUM ['Valid','Invalid','Expired'] sa MySQL —
        // huwag mag-save ng ibang value o mag-e-error ang database.
        $stickerValidity = $vehicle?->valid_until
            ? ($vehicle->valid_until->isFuture() ? 'Valid' : 'Expired')
            : 'Valid';

        // I-save sa entry_records (ang permanent na log).
        $entryRecord = EntryRecord::create([
            'sr_code'          => $user->sr_code,
            'full_name'        => $user->name,
            'dept'             => $user->department,
            'vehicle_type'     => $vehicle?->vehicle_type ?? 'Unknown',
            'entry_date'       => $entryDate->toDateString(),
            'entry_time'       => $entryDate->format('H:i:s'),
            'sticker_no'       => $vehicle?->sticker_number ?? $user->sticker_no,
            'sticker_validity' => $stickerValidity,
        ]);

        // I-save din sa entry_logs (na may source = 'yolo' para malaman
        // natin na galing ito sa camera detection, hindi sa QR scan).
        EntryLog::create([
            'sr_code'      => $user->sr_code,
            'full_name'    => $user->name,
            'department'   => $user->department,
            'vehicle_type' => $vehicle?->vehicle_type ?? 'Unknown',
            'scanned_at'   => $entryDate,
            'source'       => 'yolo',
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
     * I-log ang isang VIOLATION + i-save ang evidence image.
     * POST /api/student/vehicle-violation
     *
     * Tinatawag ito ng YOLO kapag may lumabag (hal. walang QR scan na
     * nag-authorize, o may issue sa compliance). Ang captured frame ay
     * ina-upload bilang evidence.
     */
    public function storeViolation(Request $request)
    {
        // I-validate: kailangan may evidence image (max 10MB).
        $request->validate([
            'plate_number' => 'required|string',
            'timestamp'    => 'required|date_format:Y-m-d\TH:i:sP',
            'evidence'     => 'required|image|max:10240',
        ]);

        $vehicle = Vehicle::where('plate_number', $request->plate_number)
            ->with('user')
            ->first();

        $user = $vehicle?->user;
        $violationTime = now()->parse($request->timestamp);

        // I-log ang violation (pwede UNKNOWN ang estudyante kung walang plate match).
        $entryLog = EntryLog::create([
            'sr_code'      => $user?->sr_code ?? 'UNKNOWN',
            'full_name'    => $user?->name ?? 'Unknown',
            'department'   => $user?->department ?? 'N/A',
            'vehicle_type' => $vehicle?->vehicle_type ?? 'Unknown',
            'scanned_at'   => $violationTime,
            'source'       => 'yolo',
        ]);

        // I-save ang evidence image sa public storage (storage/app/public/violations/).
        $path = $request->file('evidence')->store('violations', 'public');

        // I-record din sa captured_frames table (ang table ng mga captured images).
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
            'evidence_url' => Storage::url($path),   // URL ng evidence para makita sa admin
        ]);
    }
}
