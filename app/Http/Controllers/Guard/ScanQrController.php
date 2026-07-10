<?php

namespace App\Http\Controllers\Guard;

use App\Http\Controllers\Controller;
use App\Models\EntryRecord;
use App\Models\EntryLog;
use App\Models\GuestRecord;
use App\Models\GuestSlot;
use App\Models\Vehicle;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;

class ScanQrController extends Controller
{
    public function index()
    {
        return view('auth.guard_scan_qr');
    }

    public function lookup(Request $request)
    {
        $request->validate([
            'qr_code' => 'required|string',
        ]);

        $qrCode = trim($request->qr_code);

        // Try decryption first
        try {
            $decrypted = Crypt::decryptString($qrCode);
            $parts = explode('|', $decrypted);

            // Guest QR format: guest|SLOT_CODE
            if (count($parts) === 2 && $parts[0] === 'guest') {
                $slotCode = $parts[1];
                $slot = GuestSlot::where('slot_code', $slotCode)->first();

                if ($slot && $slot->guest_name && $slot->status !== 'DEACTIVATED') {
                    GuestRecord::create([
                        'full_name'  => $slot->guest_name,
                        'qr_code'    => $slotCode,
                        'entry_date' => today(),
                        'entry_time' => now()->format('H:i:s'),
                    ]);

                    return redirect()->route('guard.records', [
                        'search'   => $slot->guest_name,
                        'user_type' => 'guest',
                    ]);
                }

                return back()->with('error', 'Guest slot not found or not occupied.')->withInput();
            }

            // Student QR format: sr_code|vehicle_id
            if (count($parts) === 2) {
                $srCode = $parts[0];
                $vehicleId = $parts[1];

                $vehicle = Vehicle::with('user')->find($vehicleId);

                if (!$vehicle || !$vehicle->user || $vehicle->user->sr_code !== $srCode) {
                    $vehicle = null;
                }
            }
        } catch (\Throwable $e) {
            // Not encrypted — fall through to plain text handling below
        }

        // Fallback: plain text format (SR_CODE|VEHICLE_ID) or plate number
        if (!$vehicle) {
            $parts = explode('|', $qrCode);

            if (count($parts) === 2) {
                $srCode = $parts[0];
                $vehicleId = $parts[1];

                $vehicle = Vehicle::with('user')->find($vehicleId);

                if (!$vehicle || !$vehicle->user || $vehicle->user->sr_code !== $srCode) {
                    $vehicle = null;
                }
            }
        }

        if (!$vehicle) {
            $vehicle = Vehicle::with('user')->where('plate_number', $qrCode)->first();
        }

        if (!$vehicle || !$vehicle->user) {
            return back()->with('error', 'No vehicle found for the scanned QR code.')->withInput();
        }

        $stickerValidity = $vehicle->valid_until
            ? ($vehicle->valid_until->isFuture() ? 'Valid' : 'Expired')
            : 'N/A';

        EntryRecord::create([
            'sr_code'          => $vehicle->user->sr_code,
            'full_name'        => $vehicle->user->name,
            'dept'             => $vehicle->user->department,
            'vehicle_type'     => $vehicle->vehicle_type,
            'entry_date'       => today(),
            'entry_time'       => now()->format('H:i:s'),
            'sticker_no'       => $vehicle->sticker_number,
            'sticker_validity' => $stickerValidity,
        ]);

        EntryLog::create([
            'sr_code'      => $vehicle->user->sr_code,
            'full_name'    => $vehicle->user->name,
            'department'   => $vehicle->user->department,
            'vehicle_type' => $vehicle->vehicle_type,
            'scanned_at'   => now(),
        ]);

        return redirect()->route('guard.records', [
            'search'   => $vehicle->user->sr_code,
            'user_type' => 'student',
        ]);
    }
}
