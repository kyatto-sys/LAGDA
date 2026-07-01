<?php

namespace App\Http\Controllers\Guard;

use App\Http\Controllers\Controller;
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

        // Format: SR_CODE|VEHICLE_ID (e.g. 23-64458|1)
        $parts = explode('|', $qrCode);

        if (count($parts) === 2) {
            $srCode = $parts[0];
            $vehicleId = $parts[1];

            $vehicle = Vehicle::with('user')->find($vehicleId);

            if ($vehicle && $vehicle->user && $vehicle->user->sr_code === $srCode) {
                return view('auth.guard_scan_qr', [
                    'result' => (object) [
                        'plate_number'     => $vehicle->plate_number ?? '—',
                        'owner_name'       => $vehicle->user->name ?? '—',
                        'vehicle_type'     => $vehicle->vehicle_type ?? '—',
                        'sr_code'          => $vehicle->user->sr_code ?? '—',
                        'department'       => $vehicle->user->department ?? '—',
                        'sticker_number'   => $vehicle->sticker_number ?? '—',
                        'valid_until'      => $vehicle->valid_until?->toDateString(),
                        'sticker_validity' => $vehicle->valid_until
                            ? ($vehicle->valid_until->isFuture() ? 'Valid' : 'Expired')
                            : 'N/A',
                    ],
                ]);
            }
        }

        // Try searching by plate number
        $vehicle = Vehicle::with('user')->where('plate_number', $qrCode)->first();
        if ($vehicle && $vehicle->user) {
            return view('auth.guard_scan_qr', [
                'result' => (object) [
                    'plate_number'     => $vehicle->plate_number ?? '—',
                    'owner_name'       => $vehicle->user->name ?? '—',
                    'vehicle_type'     => $vehicle->vehicle_type ?? '—',
                    'sr_code'          => $vehicle->user->sr_code ?? '—',
                    'department'       => $vehicle->user->department ?? '—',
                    'sticker_number'   => $vehicle->sticker_number ?? '—',
                    'valid_until'      => $vehicle->valid_until?->toDateString(),
                    'sticker_validity' => $vehicle->valid_until
                        ? ($vehicle->valid_until->isFuture() ? 'Valid' : 'Expired')
                        : 'N/A',
                ],
            ]);
        }

        return back()->with('error', 'No vehicle found for the scanned QR code.')->withInput();
    }
}
