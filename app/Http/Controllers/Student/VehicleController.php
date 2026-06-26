<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\EntryLog;
use Illuminate\Http\Request;

class VehicleController extends Controller
{
    public function show()
    {
        $user = auth()->user();
        $vehicles = $user->vehicles()->latest()->get();
        $vehicle = $vehicles->first();
        $lastEntry = EntryLog::where('sr_code', $user->sr_code)->latest()->first();

        return view('auth.my_vehicle', compact('vehicle', 'vehicles', 'lastEntry'));
    }

    public function qr()
    {
        $user = auth()->user();
        $vehicle = $user->vehicles()->first();
        $lastEntry = EntryLog::where('sr_code', $user->sr_code)->latest()->first();

        return view('auth.generate_qr', compact('vehicle', 'lastEntry'));
    }

    public function renewal()
    {
        $user = auth()->user();
        $vehicles = $user->vehicles()->latest()->get();
        $vehicle = $vehicles->first();
        $lastEntry = EntryLog::where('sr_code', $user->sr_code)->latest()->first();

        return view('auth.renewal', compact('vehicle', 'vehicles', 'lastEntry'));
    }
}
