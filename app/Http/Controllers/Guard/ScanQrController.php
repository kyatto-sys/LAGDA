<?php

namespace App\Http\Controllers\Guard;

use App\Http\Controllers\Controller;
use App\Models\EntryRecord;
use App\Models\Vehicle;
use App\Models\User;
use Illuminate\Http\Request;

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
        $vehicle = null;

        // Format: SR_CODE|VEHICLE_ID (e.g. 23-64458|1)
        $parts = explode('|', $qrCode);

        if (count($parts) === 2) {
            $srCode = $parts[0];
            $vehicleId = $parts[1];

            $vehicle = Vehicle::with('user')->find($vehicleId);

            if (!$vehicle || !$vehicle->user || $vehicle->user->sr_code !== $srCode) {
                $vehicle = null;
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

        // Toggle entry status: if already "In" today, mark as "Out"
        $todayEntry = EntryRecord::where('sr_code', $vehicle->user->sr_code)
            ->where('entry_date', today())
            ->where('entry_status', 'In')
            ->first();

        $status = $todayEntry ? 'Out' : 'In';

        EntryRecord::create([
            'sr_code'          => $vehicle->user->sr_code,
            'full_name'        => $vehicle->user->name,
            'dept'             => $vehicle->user->department,
            'vehicle_type'     => $vehicle->vehicle_type,
            'entry_date'       => today(),
            'entry_time'       => now()->format('H:i:s'),
            'entry_status'     => $status,
            'sticker_no'       => $vehicle->sticker_number,
            'sticker_validity' => $stickerValidity,
        ]);

        return view('auth.guard_scan_qr', [
            'result' => (object) [
                'plate_number'     => $vehicle->plate_number ?? '—',
                'owner_name'       => $vehicle->user->name ?? '—',
                'vehicle_type'     => $vehicle->vehicle_type ?? '—',
                'sr_code'          => $vehicle->user->sr_code ?? '—',
                'department'       => $vehicle->user->department ?? '—',
                'sticker_number'   => $vehicle->sticker_number ?? '—',
                'valid_until'      => $vehicle->valid_until?->toDateString(),
                'sticker_validity' => $stickerValidity,
            ],
            'status' => $status,
        ]);
    }
}
