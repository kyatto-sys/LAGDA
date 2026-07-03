<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\EntryLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Writer\SvgWriter;
use Illuminate\Support\Facades\Log;

class DashboardController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $vehicles = $user->vehicles()->oldest()->get();
        $vehicle = $vehicles->first();
        $entryLogs = EntryLog::where('sr_code', $user->sr_code)->latest()->limit(10)->get();
        $lastEntry = $entryLogs->first();

        $this->ensureProfileQr($user, $vehicle);

        return view('auth.student_dashboard', compact('vehicle', 'vehicles', 'entryLogs', 'lastEntry'));
    }

    private function ensureProfileQr($user, $vehicle)
    {
        if ($user->profile_qr_code) {
            return;
        }

        try {
            $data = json_encode([
                'name'         => $user->name,
                'sr_code'      => $user->sr_code,
                'plate_number' => optional($vehicle)->plate_number ?? '',
            ]);

            $encrypted = Crypt::encryptString($data);

            $result = (new Builder(
                data: $encrypted,
                writer: new SvgWriter(),
                size: 200,
            ))->build();

            $user->update(['profile_qr_code' => $result->getString()]);
        } catch (\Throwable $e) {
            Log::error('Profile QR generation failed for user ' . $user->id . ': ' . $e->getMessage());
        }
    }
}
