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

class VehicleController extends Controller
{
    public function show()
    {
        $user = auth()->user();
        $vehicles = $user->vehicles()->oldest()->get();
        $vehicle = $vehicles->first();
        $lastEntry = EntryLog::where('sr_code', $user->sr_code)->latest()->first();

        return view('auth.my_vehicle', compact('vehicle', 'vehicles', 'lastEntry'));
    }

    public function qr()
    {
        $user = auth()->user();
        $vehicles = $user->vehicles()->oldest()->get();

        $this->ensureVehicleQrCodes($user, $vehicles);

        $vehicle = $vehicles->first();
        $lastEntry = EntryLog::where('sr_code', $user->sr_code)->latest()->first();

        return view('auth.generate_qr', compact('vehicle', 'vehicles', 'lastEntry'));
    }

    public function renewal()
    {
        $user = auth()->user();
        $vehicles = $user->vehicles()->oldest()->get();

        $this->ensureVehicleQrCodes($user, $vehicles);

        $vehicle = $vehicles->first();
        $lastEntry = EntryLog::where('sr_code', $user->sr_code)->latest()->first();

        return view('auth.renewal', compact('vehicle', 'vehicles', 'lastEntry'));
    }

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
