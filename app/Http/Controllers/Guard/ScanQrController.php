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
use App\Helpers\DeniedScan;
use App\Helpers\EntryFlag;

/**
 * ScanQrController —” the website's "scanner".
 *
 * This controller has TWO faces:
 *   1. index()/lookup()   -> for the GUARD logged in on the browser
 *                            (HTML forms, redirects, error messages)
 *   2. apiLookup()        -> for the PI KIOSK (JSON responses, token auth)
 *
 * Both decrypt the QR and verify whether the
 * student is valid —” but the response format differs.
 */
class ScanQrController extends Controller
{
    /**
     * Show the guard scan page (HTML form).
     */
    public function index()
    {
        return view('auth.guard_scan_qr');
    }

    /**
     * GUARD BROWSER flow: scan the QR and log the entry.
     * (This is what the guard uses when logged in on the website)
     *
     * Verification methods (in order of priority):
     *   1. Encrypted QR (Crypt::decryptString)
     *   2. Plain text: sr_code|sticker_number
     *   3. Plain text: sticker number only
     *   4. Manual SR code (prefixed with "sr:")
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

        // --- METHOD 1: try to decrypt (the student's QR is encrypted) ---
        try {
            $decrypted = Crypt::decryptString($qrCode);   // open the lockbox

            // PROFILE QR format (JSON) —” e.g. {"sr_code": "23-64458"}
            $profileData = json_decode($decrypted, true);
            if (is_array($profileData) && isset($profileData['sr_code'])) {
                $srCode = $profileData['sr_code'];
                $user = User::where('sr_code', $srCode)->first();
                if ($user) {
                    $vehicle = $user->vehicles()->first();   // get the first vehicle
                }
                if ($vehicle) {
                    return $this->logEntry($request, $vehicle, $user);
                }
                if ($user) {
                    return $this->deny($request, "Student found ($srCode) but has no registered vehicles.");
                }
                return $this->deny($request, "No student found with SR code: $srCode");
            }

            // PIPE format: "guest|SLOT_CODE" or "sr_code|sticker_number"
            $parts = explode('|', $decrypted);

            // GUEST QR —” "guest|GUEST-001"
            if (count($parts) === 2 && $parts[0] === 'guest') {
                $slotCode = $parts[1];
                $slot = GuestSlot::where('slot_code', $slotCode)->first();

                // The slot is valid if the visitor has a name and it is not DEACTIVATED.
                if ($slot && $slot->guest_name && $slot->status !== 'DEACTIVATED') {
                    // Record the visitor's entry.
                    GuestRecord::create([
                        'full_name'  => $slot->guest_name,
                        'qr_code'    => $slotCode,
                        'entry_date' => today(),
                        'entry_time' => now()->format('H:i:s'),
                    ]);

                    // Also leave an EntryLog row (sr_code = 'GUEST') so the
                    // YOLO recent-scan lookup can find and claim this guest
                    // scan —” otherwise the guest's vehicle is wrongly
                    // logged as an UNKNOWN violation.
                    EntryLog::create([
                        'sr_code'      => 'GUEST',
                        'full_name'    => $slot->guest_name,
                        'department'   => 'N/A',
                        'vehicle_type' => 'N/A',
                        'scanned_at'   => now(),
                        'source'       => 'qr',
                    ]);

                    // Go to the result card (JSON) or the records page (form fallback).
                    if ($this->wantsJsonResponse($request)) {
                        return $this->grantGuestJson($slot);
                    }

                    return redirect()->route('guard.records', [
                        'search'    => $slot->guest_name,
                        'user_type' => 'guest',
                    ]);
                }

                return $this->deny($request, 'Guest slot not found or not occupied.');
            }

            // STUDENT QR —” "23-64458|S26-001"
            if (count($parts) === 2) {
                $srCode = $parts[0];
                $stickerNumber = $parts[1];

                $user = User::where('sr_code', $srCode)->first();
                if ($user) {
                    // Find the vehicle owned by this student.
                    $vehicle = Vehicle::where('user_id', $user->id)
                        ->where('sticker_number', $stickerNumber)
                        ->first();
                }

                if ($vehicle && $vehicle->user) {
                    return $this->logEntry($request, $vehicle, $vehicle->user);
                }

                if ($user) {
                    return $this->deny($request, "Student found ($srCode) but vehicle not matched.");
                }

                return $this->deny($request, "No student found with SR code: $srCode");
            }
        } catch (\Throwable $e) {
            // The QR is not encrypted —” continue to the plain-text fallbacks.
        }

        // --- METHOD 2: plain text "sr_code|sticker_number" ---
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

        // --- METHOD 3: plain text sticker number only (e.g. "S26-001") ---
        if (!$vehicle) {
            $vehicle = Vehicle::with('user')->where('sticker_number', $qrCode)->first();
        }

        // --- METHOD 4: manual SR code entry (prefixed with "sr:") ---
        if (!$vehicle && str_starts_with($qrCode, 'sr:')) {
            $srCode = substr($qrCode, 3);   // remove the "sr:" prefix
            $user = User::where('sr_code', $srCode)->first();
            if ($user) {
                $vehicle = $user->vehicles()->first();
                if (!$vehicle) {
                    return $this->deny($request, "Student found ($srCode) but has no registered vehicles.");
                }
                return $this->logEntry($request, $vehicle, $user);
            }
            return $this->deny($request, "No student found with SR code: $srCode");
        }

        // --- METHOD 5: plate number ---
        if (!$vehicle) {
            $vehicle = Vehicle::with('user')->where('plate_number', $qrCode)->first();
        }

        // Nothing was really found —” log the attempt and deny.
        if (!$vehicle || !$vehicle->user) {
            Log::warning('Guard scan failed —” no vehicle found for QR code', ['qr_prefix' => substr($qrCode, 0, 30)]);
            return $this->deny($request, 'No vehicle found for the scanned QR code.');
        }

        return $this->logEntry($request, $vehicle, $vehicle->user);
    }

    /**
     * Record the student's entry (shared by all the methods above).
     *
     * Has validity checks: is it active? is the registration expired? is the
     * sticker expired? Then save to entry_records + entry_logs.
     *
     * For the scanner (XHR) this returns the GRANTED JSON for the inline
     * result card —” no redirect to the records page anymore. Plain form
     * posts keep the old redirect fallback.
     */
    private function logEntry(Request $request, $vehicle, $user)
    {
        // --- VALIDITY CHECKS ---

        // Is the account deactivated?
        if (!$user->is_active) {
            return $this->deny($request, 'Access denied: Account is deactivated. Contact the admin.');
        }

        // Is the registration expired?
        if ($user->expiration_date && $user->expiration_date->isPast()) {
            return $this->deny(
                $request,
                'Access denied: Registration expired on ' . $user->expiration_date->format('F j, Y') . '. Please renew.',
                $user,
                $vehicle,
                DeniedScan::EXPIRED_ACCOUNT,
            );
        }

        // Is the vehicle's sticker expired?
        if ($vehicle->valid_until && $vehicle->valid_until->isPast()) {
            return $this->deny(
                $request,
                'Access denied: Vehicle sticker expired on ' . $vehicle->valid_until->format('F j, Y') . '. Please renew.',
                $user,
                $vehicle,
                DeniedScan::EXPIRED_STICKER,
            );
        }

        // Is it CODING DAY today? The booth has to answer the same as the kiosk.
        //
        // It did not, and the two gates disagreed about the same vehicle on the
        // same day: the Pi kiosk refused a coding vehicle at the far end of
        // the gate, and a guard at this booth waved the same sticker straight
        // through. Both read the same CodingDay map — one of them just never
        // asked. Number coding exists to keep traffic off the national road at
        // rush hour, so letting it through at the booth undoes it, and it is
        // checked here for the same reason and in the same order as
        // apiGrantResponse(), so the two can never drift apart again.
        $codingDay = CodingDay::forSticker($vehicle->sticker_number);

        if ($codingDay === now()->format('l')) {
            return $this->deny(
                $request,
                'Access denied: Vehicle is coding today (' . $codingDay . ').',
                $user,
                $vehicle,
                DeniedScan::CODING_DAY,
            );
        }

        // --- FLAG LOGIC: possible rapid re-entry (shared rule) ---
        // The full timestamp, because the rule is about how close together two
        // scans are. Passing a date here could not tell 8:00 from 8:05.
        $flagReason = EntryFlag::forNewEntry($user->sr_code, now());

        // sticker_validity is ENUM ['Valid','Invalid','Expired'] in MySQL —
        // make sure the value is one of those.
        $stickerValidity = $vehicle->valid_until
            ? ($vehicle->valid_until->isFuture() ? 'Valid' : 'Expired')
            : 'Valid';

        // Save in entry_records (the guard's permanent log).
        EntryRecord::create([
            'sr_code'          => $user->sr_code,
            'full_name'        => $user->name,
            'dept'             => $user->department ?? 'N/A',
            'vehicle_type'     => $vehicle->vehicle_type,
            'plate_number'     => $vehicle->plate_number,
            'entry_date'       => today(),
            'entry_time'       => now()->format('H:i:s'),
            'sticker_no'       => $vehicle->sticker_number,
            'sticker_validity' => $stickerValidity,
            'flag_reason'      => $flagReason,
        ]);

        // Also save in entry_logs (source = 'qr' —” so we know this is
        // a real QR scan; used by the YOLO recentScan).
        EntryLog::create([
            'sr_code'        => $user->sr_code,
            'full_name'      => $user->name,
            'department'     => $user->department,
            'vehicle_type'   => $vehicle->vehicle_type,
            'sticker_number' => $vehicle->sticker_number,
            'flag_reason'    => $flagReason,
            'is_flagged'     => $flagReason !== null,
            'scanned_at'     => now(),
            'source'         => 'qr',
        ]);

        // Go to the result card (JSON) or the records page (form fallback).
        if ($this->wantsJsonResponse($request)) {
            return $this->grantStudentJson($vehicle, $user);
        }

        return redirect()->route('guard.records', [
            'search'    => $user->sr_code,
            'user_type' => 'student',
        ]);
    }

    /**
     * Is this the scanner (XHR) asking for JSON? Plain form posts get
     * the old redirect-with-flash behaviour.
     */
    private function wantsJsonResponse(Request $request): bool
    {
        return $request->expectsJson()
            || $request->header('X-Requested-With') === 'XMLHttpRequest';
    }

    /**
     * Denied scan —” JSON for the scanner card, redirect fallback otherwise.
     *
     * When the refusal is about a real student's entitlement —” a lapsed
     * registration, a lapsed sticker —” it is written down before the response
     * goes out, so the attempt survives the gate. Passing no $reason (an
     * unreadable QR, a vehicle that matched nothing) records nothing: those
     * are misreads, and a list of them buries the refusals worth acting on.
     */
    private function deny(
        Request $request,
        string $message,
        ?User $user = null,
        ?Vehicle $vehicle = null,
        ?string $reason = null
    ) {
        if ($user && $reason) {
            DeniedScan::record($user, $vehicle, $reason);
        }

        if ($this->wantsJsonResponse($request)) {
            return response()->json([
                'status'  => 'DENIED',
                'message' => $message,
            ]);
        }

        return back()->with('error', $message)->withInput();
    }

    /**
     * Build the GRANTED student payload for the guard result card.
     * Same fields the Pi kiosk LCD shows: split name, sticker, coding
     * day, days-to-expiry, registration status, and photo URL.
     */
    private function grantStudentJson($vehicle, $user)
    {
        $nameParts = preg_split('/\s+/', trim($user->name));
        $lastName = array_pop($nameParts);
        $firstName = array_shift($nameParts);
        $middleInitial = '';
        if (!empty($nameParts)) {
            $middleInitial = strtoupper(substr($nameParts[0], 0, 1)) . '.';
        }

        $dates = array_filter([
            $user->expiration_date,
            $vehicle->valid_until,
        ]);
        $expiringInDays = empty($dates)
            ? 0
            : (int) now()->diffInDays(min($dates), false);

        return response()->json([
            'status' => 'GRANTED',
            'type' => 'student',
            'full_name' => $user->name,
            'last_name' => strtoupper($lastName),
            'first_name_mi' => trim($firstName . ' ' . $middleInitial),
            'sr_code' => $user->sr_code,
            'dept' => $user->department ?? 'N/A',
            'sticker_number' => $vehicle->sticker_number,
            'coding_day' => CodingDay::forSticker($vehicle->sticker_number ?? ''),
            'expiring_in_days' => $expiringInDays,
            'registration_status' => 'ACTIVE',
            'photo' => $user->photo
                ? asset('storage/' . $user->photo)
                : null,
        ]);
    }

    /**
     * Build the GRANTED guest payload for the guard result card.
     * Mirrors the Pi kiosk online fallback (apiLookup guest branch):
     * guest name + slot code, no photo / sticker / coding / expiry —”
     * so the card shows the slot code in the sticker-number placement.
     */
    private function grantGuestJson($slot)
    {
        return response()->json([
            'status' => 'GRANTED',
            'type' => 'guest',
            'full_name' => $slot->guest_name,
            'slot_code' => $slot->slot_code,
        ]);
    }

    /**
     * PI KIOSK flow: verify the QR and return JSON (GRANTED/DENIED).
     * POST /api/verify-qr
     *
     * This is what the Pi calls when it cannot verify offline. The logic is the
     * same as lookup() but the response is JSON —” so Python can parse it.
     */
    public function apiLookup(Request $request)
    {
        $request->validate([
            'qr_code' => 'required|string',
        ]);

        $qrCode = trim($request->qr_code);
        $vehicle = null;
        $user = null;

        // --- Try to decrypt the encrypted QR ---
        try {
            $decrypted = Crypt::decryptString($qrCode);

            // PROFILE QR format (JSON) —” e.g. {"sr_code": "23-64458"}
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
                return $this->apiGrantResponse($vehicle, $user);   // validate + grant
            }

            $parts = explode('|', $decrypted);

            // GUEST QR —” "guest|GUEST-001"
            if (count($parts) === 2 && $parts[0] === 'guest') {
                $slotCode = $parts[1];
                $slot = GuestSlot::where('slot_code', $slotCode)->first();

                if ($slot && $slot->guest_name && $slot->status !== 'DEACTIVATED') {
                    // Record the visitor's entry (SERVER-SIDE —” the Pi no
                    // longer needs to queue this).
                    GuestRecord::create([
                        'full_name'  => $slot->guest_name,
                        'qr_code'    => $slotCode,
                        'entry_date' => today(),
                        'entry_time' => now()->format('H:i:s'),
                    ]);

                    // EntryLog row (sr_code = 'GUEST') so the YOLO
                    // recent-scan lookup can find and claim this guest scan.
                    EntryLog::create([
                        'sr_code'      => 'GUEST',
                        'full_name'    => $slot->guest_name,
                        'department'   => 'N/A',
                        'vehicle_type' => 'N/A',
                        'scanned_at'   => now(),
                        'source'       => 'api',
                    ]);

                    return response()->json([
                        'status'     => 'GRANTED',
                        'type'       => 'guest',      // so the Pi knows this is a guest
                        'full_name'  => $slot->guest_name,
                        'slot_code'  => $slotCode,
                    ]);
                }

                return response()->json([
                    'status'  => 'DENIED',
                    'message' => 'Guest slot not found or not occupied.',
                ]);
            }

            // STUDENT QR —” "23-64458|S26-001"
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
            // Not encrypted —” continue to the plain-text fallbacks.
        }

        // --- Fallback: plain text sticker number (e.g. "S26-001") ---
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
     * The SHARED grant logic for the API (used by both student QR
     * paths above —” so the code is not repeated).
     *
     * Sequence: validity checks (active/expired/coding) -> save the entry
     * -> return the GRANTED JSON with the full student info (for the LCD).
     */
    private function apiGrantResponse(Vehicle $vehicle, User $user)
    {
        // --- VALIDITY CHECKS (every DENIED has a reason so the Pi can parse it) ---

        // Is it deactivated?
        if (!$user->is_active) {
            return response()->json([
                'status'  => 'DENIED',
                'reason'  => 'ACCOUNT_DEACTIVATED',
                'message' => 'Account is deactivated.',
            ]);
        }

        // Is the registration expired? (show expired badge, not ACCESS DENIED)
        $studentExpired = $user->expiration_date && $user->expiration_date->isPast();
        $vehicleExpired = $vehicle->isExpired();
        $isExpired = $studentExpired || $vehicleExpired;

        // Is it CODING DAY today? (vehicles coding today are not allowed in)
        $codingDay = CodingDay::forSticker($vehicle->sticker_number);
        $today = now()->format('l');

        if ($codingDay === $today) {
            // Written down before the response, not after: this is a kiosk
            // refusal that the server would otherwise never know about, since
            // the Pi keeps it to itself once it has said no.
            DeniedScan::record($user, $vehicle, DeniedScan::CODING_DAY);

            return response()->json([
                'status'  => 'DENIED',
                'reason'  => 'CODING_DAY',
                'message' => 'Vehicle is coding today.',
            ]);
        }

        // --- FLAG LOGIC: possible rapid re-entry (shared rule, like the guard flow) ---
        $flagReason = EntryFlag::forNewEntry($user->sr_code, now());

        // sticker_validity ENUM guard (MySQL 1265 fix).
        $stickerValidity = $vehicle->valid_until
            ? ($vehicle->valid_until->isFuture() ? 'Valid' : 'Expired')
            : 'Valid';

        // Save the entry.
        EntryRecord::create([
            'sr_code'          => $user->sr_code,
            'full_name'        => $user->name,
            'dept'             => $user->department ?? 'N/A',
            'vehicle_type'     => $vehicle->vehicle_type,
            'plate_number'     => $vehicle->plate_number,
            'entry_date'       => today(),
            'entry_time'       => now()->format('H:i:s'),
            'sticker_no'       => $vehicle->sticker_number,
            'sticker_validity' => $stickerValidity,
            'flag_reason'      => $flagReason,
        ]);

        EntryLog::create([
            'sr_code'        => $user->sr_code,
            'full_name'      => $user->name,
            'department'     => $user->department,
            'vehicle_type'   => $vehicle->vehicle_type,
            'sticker_number' => $vehicle->sticker_number,
            'flag_reason'    => $flagReason,
            'is_flagged'     => $flagReason !== null,
            'scanned_at'     => now(),
            'source'         => 'api',   // this came from the API (kiosk), not the guard browser
        ]);

        // --- Build the name for the LCD (LASTNAME, First M.I.) ---
        $nameParts = preg_split('/\s+/', trim($user->name));
        $lastName = array_pop($nameParts);       // last word = surname
        $firstName = array_shift($nameParts);    // first word = first name
        $middleInitial = '';
        if (!empty($nameParts)) {
            $middleInitial = strtoupper(substr($nameParts[0], 0, 1)) . '.';
        }

        // --- The GRANTED JSON response —” this is what the Pi shows on the LCD ---
        return response()->json([
            'status' => 'GRANTED',
            'last_name' => strtoupper($lastName),
            'first_name_mi' => trim($firstName . ' ' . $middleInitial),
            'sr_code' => $user->sr_code,
            // Department abbreviation only (CICS, CABEIHM, CET, ...) as picked
            // during first-time setup —” never the full college name.
            'dept' => $user->department ?: '',
            'sticker_number' => $vehicle->sticker_number,
            'coding_day' => $codingDay,                       // for the LCD (no more computing on the Pi)
            'expiring_in_days' => (function () use ($user, $vehicle) {
                $dates = array_filter([
                    $user->expiration_date,
                    $vehicle->valid_until,
                ]);
                if (empty($dates)) {
                    return 0;
                }
                $earliest = min($dates);
                return (int) now()->diffInDays($earliest, false);
            })(),
            'registration_status' => $isExpired ? 'EXPIRED REGISTRATION' : 'ACTIVE',
            'photo' => $user->photo                            // profile photo URL (for the LCD)
                ? asset('storage/' . $user->photo)
                : null,
        ]);
    }
}
