<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\EntryLog;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $vehicles = $user->vehicles()->oldest()->get();
        $vehicle = $vehicles->first();
        $entryLogs = EntryLog::where('sr_code', $user->sr_code)->latest()->limit(10)->get();
        $lastEntry = $entryLogs->first();

        return view('auth.student_dashboard', compact('vehicle', 'vehicles', 'entryLogs', 'lastEntry'));
    }
}
