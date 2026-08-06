<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\EntryLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Writer\SvgWriter;
use Illuminate\Support\Facades\Log;

// CONTROLLER NG STUDENT DASHBOARD
// Ang home page ng estudyante pagkatapos mag-login. Ipinapakita nito:
// ang unang sasakyan ng estudyante, lahat ng sasakyan, ang huling pagpasok,
// at ang kanilang QR code. Kung wala pa ang estudyante ng QR ng profile,
// ito ay awtomatikong bubuo dito (para may mada-download kaagad).
class DashboardController extends Controller
{
    // Main page: kunin ang data ng estudyante at ipakita sa student_dashboard.
    public function index()
    {
        $user = auth()->user();
        $vehicles = $user->vehicles()->oldest()->get();
        $vehicle = $vehicles->first();
        $entryLogs = EntryLog::where('sr_code', $user->sr_code)->latest()->paginate(5);
        $lastEntry = $entryLogs->first();

        $this->ensureProfileQr($user, $vehicle);

        return view('auth.student_dashboard', compact('vehicle', 'vehicles', 'entryLogs', 'lastEntry'));
    }

    // HELPER: kung wala pang profile_qr_code ang estudyante, gumawa nito.
    // Ang laman ng QR ay isang ENCRYPTED JSON (name, sr_code, plate number) —
    // hindi pwedeng basahin ng basta-basta, kailangan ang susi ng server.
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
