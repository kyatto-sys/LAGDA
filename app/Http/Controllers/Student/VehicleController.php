<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\EntryLog;
use App\Models\Vehicle;
use Illuminate\Http\Request;
use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Writer\SvgWriter;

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

        foreach ($vehicles as $v) {
            if (!$v->qr_code) {
                try {
                    $qrData = $user->sr_code . '|' . $v->id;
                    $result = (new Builder(
                        data: $qrData,
                        writer: new SvgWriter(),
                        size: 200,
                    ))->build();
                    $v->update(['qr_code' => $result->getString()]);
                } catch (\Throwable $e) {
                    // QR gen fail — skip
                }
            }
            if (!$v->valid_until) {
                $v->update(['valid_until' => $v->created_at->addYear()->toDateString()]);
            }
        }

        $vehicle = $vehicles->first();
        $lastEntry = EntryLog::where('sr_code', $user->sr_code)->latest()->first();

        return view('auth.generate_qr', compact('vehicle', 'vehicles', 'lastEntry'));
    }

    public function renewal()
    {
        $user = auth()->user();
        $vehicles = $user->vehicles()->oldest()->get();

        foreach ($vehicles as $v) {
            if (!$v->qr_code) {
                try {
                    $qrData = $user->sr_code . '|' . $v->id;
                    $result = (new Builder(
                        data: $qrData,
                        writer: new SvgWriter(),
                        size: 200,
                    ))->build();
                    $v->update(['qr_code' => $result->getString()]);
                } catch (\Throwable $e) {
                    // QR gen fail — skip
                }
            }
            if (!$v->valid_until) {
                $v->update(['valid_until' => $v->created_at->addYear()->toDateString()]);
            }
        }

        $vehicle = $vehicles->first();
        $lastEntry = EntryLog::where('sr_code', $user->sr_code)->latest()->first();

        return view('auth.renewal', compact('vehicle', 'vehicles', 'lastEntry'));
    }
}
