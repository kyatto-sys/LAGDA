<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\EntryLog;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Http\Request;
use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Writer\PngWriter;
use Endroid\QrCode\Writer\SvgWriter;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;

// CONTROLLER NG STUDENT VEHICLE
// Dito tinitingnan ng estudyante ang kanilang MGA SASAKYAN:
// - show(): ang "My Vehicle" page (detalye ng sasakyan + huling pagpasok)
// - qr(): ang QR code page (para ma-print/i-download ang QR)
// - renewal(): ang renewal form page
// - downloadPng(): i-download ang QR bilang PNG file (para i-print at idikit sa sasakyan)
class VehicleController extends Controller
{
    // AKSIYON: ipakita ang "My Vehicle" page.
    public function show()
    {
        $user = auth()->user();
        $vehicles = $user->vehicles()->oldest()->get();
        $vehicle = $vehicles->first();
        $lastEntry = EntryLog::where('sr_code', $user->sr_code)->latest()->first();

        return view('auth.my_vehicle', compact('vehicle', 'vehicles', 'lastEntry'));
    }

    // AKSIYON: ipakita ang QR code page ng sasakyan.
    public function qr()
    {
        $user = auth()->user();
        $vehicles = $user->vehicles()->oldest()->get();

        $this->ensureVehicleQrCodes($user, $vehicles);

        $vehicle = $vehicles->first();
        $lastEntry = EntryLog::where('sr_code', $user->sr_code)->latest()->first();

        return view('auth.generate_qr', compact('vehicle', 'vehicles', 'lastEntry'));
    }

    // AKSIYON: ipakita ang renewal form page.
    public function renewal()
    {
        $user = auth()->user();
        $vehicles = $user->vehicles()->oldest()->get();

        $this->ensureVehicleQrCodes($user, $vehicles);

        $vehicle = $vehicles->first();
        $lastEntry = EntryLog::where('sr_code', $user->sr_code)->latest()->first();

        return view('auth.renewal', compact('vehicle', 'vehicles', 'lastEntry'));
    }

    // HELPER: kung may sasakyan na walang QR code, gumawa nito.
    // QR content = ENCRYPTED na "sr_code|sticker_number" (ito ang binabasa ng scanner).
    // Nag-set din ito ng valid_until (+1 taon) kung wala pa.
    private function ensureVehicleQrCodes(User $user, $vehicles)
    {
        foreach ($vehicles as $v) {
            if (!$v->qr_code) {
                try {
                $qrData = Crypt::encryptString($user->sr_code . '|' . ($v->sticker_number ?? ''));
                $result = (new Builder(
                    data: $qrData,
                    writer: new SvgWriter(),
                    size: 200,
                ))->build();
                $v->update(['qr_code' => $result->getString()]);
                } catch (\Throwable $e) {
                    Log::error('QR generation failed for vehicle ' . $v->id . ': ' . $e->getMessage());
                }
            }
            if (!$v->valid_until && $v->created_at) {
                $v->update(['valid_until' => $v->created_at->addYear()->toDateString()]);
            }
        }
    }

    // AKSIYON: i-download ang QR bilang PNG (300px, mas malinaw para sa pag-print).
    // SECURITY: kung hindi sa estudyanteng ito pag-aari ang sasakyan, bawal (403).
    public function downloadPng(Vehicle $vehicle)
    {
        $user = auth()->user();

        if ($vehicle->user_id !== $user->id) {
            abort(403);
        }

        $qrData = Crypt::encryptString($user->sr_code . '|' . ($vehicle->sticker_number ?? ''));

        $result = (new Builder(
            data: $qrData,
            writer: new PngWriter(),
            size: 400,
        ))->build();

        $filename = 'QR_' . str_replace([' ', '/', '\\'], '_', $user->sr_code) . '_V' . $vehicle->id . '.png';

        return response($result->getString(), 200, [
            'Content-Type' => 'image/png',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }
}
