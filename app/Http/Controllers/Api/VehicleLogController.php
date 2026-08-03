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

class VehicleLogController extends Controller
{
    public function recentScan(Request $request)
    {
        $oneMinuteAgo = now()->subMinute();

        // Only real QR scans count (source = 'qr'), and only if they have
        // NOT been consumed yet. A scan is consumed when a vehicle pass
        // claims it, so one QR scan can only authorize one vehicle pass.
        $query = EntryLog::where('source', 'qr')
            ->whereNull('consumed_at')
            ->where('scanned_at', '>=', $oneMinuteAgo);

        if ($request->filled('plate_number')) {
            $vehicle = Vehicle::where('plate_number', $request->plate_number)
                ->with('user')
                ->first();

            if (!$vehicle || !$vehicle->user) {
                return response()->json(['scanned' => false]);
            }

            if ($vehicle->isExpired()) {
                return response()->json(['scanned' => false, 'reason' => 'vehicle_expired']);
            }

            $query->where('sr_code', $vehicle->user->sr_code);
        }

        $recent = $query->latest('scanned_at')->first();

        if ($recent) {
            // Claim the scan right away so the next vehicle can't reuse it.
            $recent->update(['consumed_at' => now()]);

            return response()->json([
                'scanned'    => true,
                'student_id' => $recent->sr_code,
                'full_name'  => $recent->full_name,
                'scanned_at' => $recent->scanned_at->toIso8601String(),
            ]);
        }

        return response()->json(['scanned' => false]);
    }

    public function storeLog(Request $request)
    {
        $request->validate([
            'plate_number' => 'required|string',
            'timestamp'    => 'required|date_format:Y-m-d\TH:i:sP',
            'student_id'   => 'nullable|string',
        ]);

        $vehicle = Vehicle::where('plate_number', $request->plate_number)
            ->with('user')
            ->first();

        $user = $vehicle?->user;

        // The YOLO gate has no license-plate recognition, so plate_number is
        // always "UNKNOWN". If the plate isn't registered, fall back to the
        // student_id from the QR scan so the entry can still be linked to
        // the correct student.
        if (!$user && $request->filled('student_id')) {
            $user = User::where('sr_code', $request->student_id)->first();
        }

        if (!$user) {
            return response()->json([
                'status' => 'error',
                'message' => 'No vehicle or owner found for plate number.',
            ], 404);
        }

        if (!$user->is_active) {
            return response()->json([
                'status' => 'error',
                'message' => 'Access denied: Account is deactivated.',
            ], 403);
        }

        if ($user->expiration_date && $user->expiration_date->isPast()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Access denied: Registration expired on ' . $user->expiration_date->format('F j, Y') . '.',
            ], 403);
        }

        if ($vehicle?->valid_until && $vehicle->valid_until->isPast()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Access denied: Vehicle sticker expired on ' . $vehicle->valid_until->format('F j, Y') . '.',
            ], 403);
        }

        $entryDate = now()->parse($request->timestamp);
        $stickerValidity = $vehicle?->valid_until
            ? ($vehicle->valid_until->isFuture() ? 'Valid' : 'Expired')
            : 'N/A';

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

    public function storeViolation(Request $request)
    {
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

        $entryLog = EntryLog::create([
            'sr_code'      => $user?->sr_code ?? 'UNKNOWN',
            'full_name'    => $user?->name ?? 'Unknown',
            'department'   => $user?->department ?? 'N/A',
            'vehicle_type' => $vehicle?->vehicle_type ?? 'Unknown',
            'scanned_at'   => $violationTime,
            'source'       => 'yolo',
        ]);

        $path = $request->file('evidence')->store('violations', 'public');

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
            'evidence_url' => Storage::url($path),
        ]);
    }
}
