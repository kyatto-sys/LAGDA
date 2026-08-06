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
use Illuminate\Support\Facades\Log;
use App\Helpers\CodingDay;

/**
 * ScanQrController — ang "scanner" ng website.
 *
 * May DALAWANG mukha ang controller na ito:
 *   1. index()/lookup()   -> para sa GUARD na naka-login sa browser
 *                            (HTML forms, redirects, error messages)
 *   2. apiLookup()        -> para sa PI KIOSK (JSON responses, token auth)
 *
 * Pareho silang nag-de-decrypt ng QR at nag-i-verify kung valid ang
 * estudyante — ngunit iba ang format ng response.
 */
class ScanQrController extends Controller
{
    /**
     * Ipakita ang guard scan page (HTML form).
     */
    public function index()
    {
        return view('auth.guard_scan_qr');
    }

    /**
     * GUARD BROWSER flow: i-scan ang QR at mag-log ng entry.
     * (Ito ang ginagamit ng guard kapag naka-login sa website)
     *
     * Mga paraan ng pag-verify (pababa ng priyoridad):
     *   1. Encrypted QR (Crypt::decryptString)
     *   2. Plain text: sr_code|sticker_number
     *   3. Plain text: sticker number lang
     *   4. Manual SR code (prefixed ng "sr:")
     *   5. Plain text: plate number
     */
    public function lookup(Request $request)
    {
        $request->validate([
            'qr_code' => 'required|string',
        ]);

        $qrCode = trim($request->qr_code);
        $vehicle = null;
        $user = null;

        // --- PARAAN 1: subukang i-decrypt (naka-encrypt ang QR ng estudyante) ---
        try {
            $decrypted = Crypt::decryptString($qrCode);   // buksan ang lockbox

            // PROFILE QR format (JSON) — hal. {"sr_code": "23-64458"}
            $profileData = json_decode($decrypted, true);
            if (is_array($profileData) && isset($profileData['sr_code'])) {
                $srCode = $profileData['sr_code'];
                $user = User::where('sr_code', $srCode)->first();
                if ($user) {
                    $vehicle = $user->vehicles()->first();   // kumuha ng unang sasakyan
                }
                if ($vehicle) {
                    return $this->logEntry($vehicle, $user);
                }
                if ($user) {
                    return back()->with('error', "Student found ($srCode) but has no registered vehicles.")->withInput();
                }
                return back()->with('error', "No student found with SR code: $srCode")->withInput();
            }

            // PIPE format: "guest|SLOT_CODE" o "sr_code|sticker_number"
            $parts = explode('|', $decrypted);

            // GUEST QR — "guest|GUEST-001"
            if (count($parts) === 2 && $parts[0] === 'guest') {
                $slotCode = $parts[1];
                $slot = GuestSlot::where('slot_code', $slotCode)->first();

                // Valid ang slot kung may pangalan ang bisita at hindi DEACTIVATED.
                if ($slot && $slot->guest_name && $slot->status !== 'DEACTIVATED') {
                    // I-record ang pagpasok ng bisita.
                    GuestRecord::create([
                        'full_name'  => $slot->guest_name,
                        'qr_code'    => $slotCode,
                        'entry_date' => today(),
                        'entry_time' => now()->format('H:i:s'),
                    ]);

                    // Pumunta sa records page, naka-filter sa bisita.
                    return redirect()->route('guard.records', [
                        'search'    => $slot->guest_name,
                        'user_type' => 'guest',
                    ]);
                }

                return back()->with('error', 'Guest slot not found or not occupied.')->withInput();
            }

            // STUDENT QR — "23-64458|S26-001"
            if (count($parts) === 2) {
                $srCode = $parts[0];
                $stickerNumber = $parts[1];

                $user = User::where('sr_code', $srCode)->first();
                if ($user) {
                    // Hanapin ang sasakyan na pagmamay-ari ng estudyanteng ito.
                    $vehicle = Vehicle::where('user_id', $user->id)
                        ->where('sticker_number', $stickerNumber)
                        ->first();
                }

                if ($vehicle && $vehicle->user) {
                    return $this->logEntry($vehicle, $vehicle->user);
                }

                if ($user) {
                    return back()->with('error', "Student found ($srCode) but vehicle not matched.")->withInput();
                }

                return back()->with('error', "No student found with SR code: $srCode")->withInput();
            }
        } catch (\Throwable $e) {
            // Hindi naka-encrypt ang QR — magpatuloy sa mga plain-text fallback.
        }

        // --- PARAAN 2: plain text na "sr_code|sticker_number" ---
        if (!$vehicle) {
            $parts = explode('|', $qrCode);
            if (count($parts) === 2) {
                $srCode = $parts[0];
                $stickerNumber = $parts[1];
                $user = User::where('sr_code', $srCode)->first();
                if ($user) {
                    $vehicle = Vehicle::where('user_id', $user->id)
                        ->where('sticker_number', $stickerNumber)
                        ->first();
                }
            }
        }

        // --- PARAAN 3: plain text na sticker number lang (hal. "S26-001") ---
        if (!$vehicle) {
            $vehicle = Vehicle::with('user')->where('sticker_number', $qrCode)->first();
        }

        // --- PARAAN 4: manual SR code entry (may prefix na "sr:") ---
        if (!$vehicle && str_starts_with($qrCode, 'sr:')) {
            $srCode = substr($qrCode, 3);   // tanggalin ang "sr:" prefix
            $user = User::where('sr_code', $srCode)->first();
            if ($user) {
                $vehicle = $user->vehicles()->first();
                if (!$vehicle) {
                    return back()->with('error', "Student found ($srCode) but has no registered vehicles.")->withInput();
                }
                return $this->logEntry($vehicle, $user);
            }
            return back()->with('error', "No student found with SR code: $srCode")->withInput();
        }

        // --- PARAAN 5: plate number ---
        if (!$vehicle) {
            $vehicle = Vehicle::with('user')->where('plate_number', $qrCode)->first();
        }

        // Wala talagang nahanap — i-log ang pagsubok at bumalik na may error.
        if (!$vehicle || !$vehicle->user) {
            Log::warning('Guard scan failed — no vehicle found for QR code', ['qr_prefix' => substr($qrCode, 0, 30)]);
            return back()->with('error', 'No vehicle found for the scanned QR code.')->withInput();
        }

        return $this->logEntry($vehicle, $vehicle->user);
    }

    /**
     * I-record ang entry ng estudyante (shared ng lahat ng paraan sa itaas).
     *
     * May validity checks: active ba? expired ba ang registration? expired ba
     * ang sticker? Tapos i-save sa entry_records + entry_logs.
     */
    private function logEntry($vehicle, $user)
    {
        // --- MGA VALIDITY CHECKS ---

        // Deactivated ba ang account?
        if (!$user->is_active) {
            return back()->with('error', 'Access denied: Account is deactivated. Contact the admin.')->withInput();
        }

        // Expired ba ang registration?
        if ($user->expiration_date && $user->expiration_date->isPast()) {
            return back()->with('error', 'Access denied: Registration expired on ' . $user->expiration_date->format('F j, Y') . '. Please renew.')->withInput();
        }

        // Expired ba ang sticker ng sasakyan?
        if ($vehicle->valid_until && $vehicle->valid_until->isPast()) {
            return back()->with('error', 'Access denied: Vehicle sticker expired on ' . $vehicle->valid_until->format('F j, Y') . '. Please renew.')->withInput();
        }

        // --- FLAG LOGIC: multiple entries sa isang araw ---
        $flagReason = null;

        // Ilang beses na ba pumasok ang estudyanteng ito NGAYONG araw?
        $todayEntryCount = EntryRecord::where('sr_code', $user->sr_code)
            ->whereDate('entry_date', today())
            ->count();

        if ($todayEntryCount > 0) {
            // Nagpasok na — i-flag ang entry bilang "Multiple Entries".
            $flagReason = 'Multiple Entries';

            // Alisin ang dati nang flag sa mga naunang entries (para iisa lang
            // ang na-flag — ang pinakabago).
            EntryRecord::where('sr_code', $user->sr_code)
                ->whereDate('entry_date', today())
                ->update(['flag_reason' => null]);

            EntryLog::where('sr_code', $user->sr_code)
                ->whereDate('scanned_at', today())
                ->update(['flag_reason' => null, 'is_flagged' => false]);
        }

        // sticker_validity ay ENUM ['Valid','Invalid','Expired'] sa MySQL —
        // tiyakin na ang value ay isa sa mga yan.
        $stickerValidity = $vehicle->valid_until
            ? ($vehicle->valid_until->isFuture() ? 'Valid' : 'Expired')
            : 'Valid';

        // I-save sa entry_records (ang permanent na log ng guard).
        EntryRecord::create([
            'sr_code'          => $user->sr_code,
            'full_name'        => $user->name,
            'dept'             => $user->department,
            'vehicle_type'     => $vehicle->vehicle_type,
            'entry_date'       => today(),
            'entry_time'       => now()->format('H:i:s'),
            'sticker_no'       => $vehicle->sticker_number,
            'sticker_validity' => $stickerValidity,
            'flag_reason'      => $flagReason,
        ]);

        // I-save din sa entry_logs (source = 'qr' — para malaman na ito ay
        // isang totoong QR scan; ginagamit ito ng YOLO recentScan).
        EntryLog::create([
            'sr_code'      => $user->sr_code,
            'full_name'    => $user->name,
            'department'   => $user->department,
            'vehicle_type' => $vehicle->vehicle_type,
            'flag_reason'  => $flagReason,
            'is_flagged'   => $flagReason !== null,
            'scanned_at'   => now(),
            'source'       => 'qr',
        ]);

        // Pumunta sa records page, naka-filter sa estudyanteng ito.
        return redirect()->route('guard.records', [
            'search'    => $user->sr_code,
            'user_type' => 'student',
        ]);
    }

    /**
     * PI KIOSK flow: i-verify ang QR at magbalik ng JSON (GRANTED/DENIED).
     * POST /api/verify-qr
     *
     * Ito ang tinatawag ng Pi kapag hindi nito ma-verify offline. Pareho ang
     * logic sa lookup() ngunit JSON ang response — para ma-parse ng Python.
     */
    public function apiLookup(Request $request)
    {
        $request->validate([
            'qr_code' => 'required|string',
        ]);

        $qrCode = trim($request->qr_code);
        $vehicle = null;
        $user = null;

        // --- Subukang i-decrypt ang encrypted QR ---
        try {
            $decrypted = Crypt::decryptString($qrCode);

            // PROFILE QR format (JSON) — hal. {"sr_code": "23-64458"}
            $profileData = json_decode($decrypted, true);
            if (is_array($profileData) && isset($profileData['sr_code'])) {
                $user = User::where('sr_code', $profileData['sr_code'])->first();
                if ($user) {
                    $vehicle = $user->vehicles()->first();
                }
                if (!$vehicle || !$vehicle->user) {
                    return response()->json([
                        'status'  => 'DENIED',
                        'message' => $user
                            ? "Student found ({$user->sr_code}) but has no registered vehicles."
                            : "No student found with SR code: {$profileData['sr_code']}",
                    ]);
                }
                $user = $vehicle->user;
                return $this->apiGrantResponse($vehicle, $user);   // i-validate + i-grant
            }

            $parts = explode('|', $decrypted);

            // GUEST QR — "guest|GUEST-001"
            if (count($parts) === 2 && $parts[0] === 'guest') {
                $slotCode = $parts[1];
                $slot = GuestSlot::where('slot_code', $slotCode)->first();

                if ($slot && $slot->guest_name && $slot->status !== 'DEACTIVATED') {
                    // I-record ang pagpasok ng bisita (SERVER-SIDE — hindi
                    // na kailangan i-queue ng Pi ito).
                    GuestRecord::create([
                        'full_name'  => $slot->guest_name,
                        'qr_code'    => $slotCode,
                        'entry_date' => today(),
                        'entry_time' => now()->format('H:i:s'),
                    ]);

                    return response()->json([
                        'status'     => 'GRANTED',
                        'type'       => 'guest',      // para malaman ng Pi na guest ito
                        'full_name'  => $slot->guest_name,
                        'slot_code'  => $slotCode,
                    ]);
                }

                return response()->json([
                    'status'  => 'DENIED',
                    'message' => 'Guest slot not found or not occupied.',
                ]);
            }

            // STUDENT QR — "23-64458|S26-001"
            if (count($parts) === 2) {
                $srCode = $parts[0];
                $stickerNumber = $parts[1];

                $user = User::where('sr_code', $srCode)->first();
                if ($user) {
                    $vehicle = Vehicle::where('user_id', $user->id)
                        ->where('sticker_number', $stickerNumber)
                        ->first();
                }

                if (!$vehicle || !$vehicle->user) {
                    return response()->json([
                        'status'  => 'DENIED',
                        'message' => $user
                            ? "Student found ($srCode) but vehicle not matched."
                            : "No student found with SR code: $srCode",
                    ]);
                }

                $user = $vehicle->user;
            } else {
                return response()->json([
                    'status'  => 'DENIED',
                    'message' => 'Invalid QR format.',
                ]);
            }
        } catch (\Throwable $e) {
            // Hindi naka-encrypt — magpatuloy sa plain-text fallbacks.
        }

        // --- Fallback: plain text sticker number (hal. "S26-001") ---
        if (!$vehicle) {
            $vehicle = Vehicle::with('user')->where('sticker_number', $qrCode)->first();
            if ($vehicle) {
                $user = $vehicle->user;
            }
        }

        // --- Fallback: plain text plate number ---
        if (!$vehicle) {
            $vehicle = Vehicle::with('user')->where('plate_number', $qrCode)->first();
            if ($vehicle) {
                $user = $vehicle->user;
            }
        }

        if (!$vehicle || !$user) {
            return response()->json([
                'status'  => 'DENIED',
                'message' => 'No vehicle found for the scanned QR code.',
            ]);
        }

        return $this->apiGrantResponse($vehicle, $user);
    }

    /**
     * Ang SHARED grant logic para sa API (Ginagamit ng parehong student QR
     * paths sa itaas — para hindi maulit ang code).
     *
     * Sequence: validity checks (active/expired/coding) -> i-save ang entry
     * -> ibalik ang GRANTED JSON na may buong info ng estudyante (para sa LCD).
     */
    private function apiGrantResponse(Vehicle $vehicle, User $user)
    {
        // --- MGA VALIDITY CHECKS (lahat ng DENIED ay may reason para ma-parse ng Pi) ---

        // Deactivated ba?
        if (!$user->is_active) {
            return response()->json([
                'status'  => 'DENIED',
                'reason'  => 'ACCOUNT_DEACTIVATED',
                'message' => 'Account is deactivated.',
            ]);
        }

        // Expired ba ang registration?
        if ($user->expiration_date && $user->expiration_date->isPast()) {
            return response()->json([
                'status'  => 'DENIED',
                'reason'  => 'REGISTRATION_EXPIRED',
                'message' => 'Registration expired on ' . $user->expiration_date->format('F j, Y') . '.',
            ]);
        }

        // Expired ba ang sticker?
        if ($vehicle->isExpired()) {
            return response()->json([
                'status'  => 'DENIED',
                'reason'  => 'STICKER_EXPIRED',
                'message' => 'Vehicle sticker expired on ' . $vehicle->valid_until->format('F j, Y') . '.',
            ]);
        }

        // CODING DAY ba ngayon? (bawal pumasok ang sasakyang nagko-coding ngayon)
        $codingDay = CodingDay::forSticker($vehicle->sticker_number);
        $today = now()->format('l');

        if ($codingDay === $today) {
            return response()->json([
                'status'  => 'DENIED',
                'reason'  => 'CODING_DAY',
                'message' => 'Vehicle is coding today.',
            ]);
        }

        // --- FLAG LOGIC: multiple entries sa isang araw (tulad ng guard flow) ---
        $flagReason = null;
        $todayEntryCount = EntryRecord::where('sr_code', $user->sr_code)
            ->whereDate('entry_date', today())
            ->count();

        if ($todayEntryCount > 0) {
            $flagReason = 'Multiple Entries';
            EntryRecord::where('sr_code', $user->sr_code)
                ->whereDate('entry_date', today())
                ->update(['flag_reason' => null]);
            EntryLog::where('sr_code', $user->sr_code)
                ->whereDate('scanned_at', today())
                ->update(['flag_reason' => null, 'is_flagged' => false]);
        }

        // sticker_validity ENUM guard (MySQL 1265 fix).
        $stickerValidity = $vehicle->valid_until
            ? ($vehicle->valid_until->isFuture() ? 'Valid' : 'Expired')
            : 'Valid';

        // I-save ang entry.
        EntryRecord::create([
            'sr_code'          => $user->sr_code,
            'full_name'        => $user->name,
            'dept'             => $user->department,
            'vehicle_type'     => $vehicle->vehicle_type,
            'entry_date'       => today(),
            'entry_time'       => now()->format('H:i:s'),
            'sticker_no'       => $vehicle->sticker_number,
            'sticker_validity' => $stickerValidity,
            'flag_reason'      => $flagReason,
        ]);

        EntryLog::create([
            'sr_code'      => $user->sr_code,
            'full_name'    => $user->name,
            'department'   => $user->department,
            'vehicle_type' => $vehicle->vehicle_type,
            'flag_reason'  => $flagReason,
            'is_flagged'   => $flagReason !== null,
            'scanned_at'   => now(),
            'source'       => 'api',   // galing ito sa API (kiosk), hindi sa guard browser
        ]);

        // --- Ibuo ang pangalan para sa LCD (LASTNAME, First M.I.) ---
        $nameParts = preg_split('/\s+/', trim($user->name));
        $lastName = array_pop($nameParts);       // huling salita = apelyido
        $firstName = array_shift($nameParts);    // unang salita = unang pangalan
        $middleInitial = '';
        if (!empty($nameParts)) {
            $middleInitial = strtoupper(substr($nameParts[0], 0, 1)) . '.';
        }

        // --- Ang GRANTED JSON response — ito ang ipapakita ng Pi sa LCD ---
        return response()->json([
            'status' => 'GRANTED',
            'last_name' => strtoupper($lastName),
            'first_name_mi' => trim($firstName . ' ' . $middleInitial),
            'sr_code' => $user->sr_code,
            'sticker_number' => $vehicle->sticker_number,
            'coding_day' => $codingDay,                       // para sa LCD (wala nang compute sa Pi)
            'expiring_in_days' => $vehicle->valid_until
                ? (int) ceil(now()->diffInDays($vehicle->valid_until, false))
                : 0,
            'registration_status' => 'ACTIVE',
            'photo' => $user->photo                            // profile photo URL (para sa LCD)
                ? asset('storage/' . $user->photo)
                : null,
        ]);
    }
}
