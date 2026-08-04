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
        $vehicle = null;
        $user = null;

        // Try decryption first
        try {
            $decrypted = Crypt::decryptString($qrCode);

            // Try profile QR format (JSON)
            $profileData = json_decode($decrypted, true);
            if (is_array($profileData) && isset($profileData['sr_code'])) {
                $srCode = $profileData['sr_code'];
                $user = User::where('sr_code', $srCode)->first();
                if ($user) {
                    $vehicle = $user->vehicles()->first();
                }
                if ($vehicle) {
                    return $this->logEntry($vehicle, $user);
                }
                if ($user) {
                    return back()->with('error', "Student found ($srCode) but has no registered vehicles.")->withInput();
                }
                return back()->with('error', "No student found with SR code: $srCode")->withInput();
            }

            // Pipe-delimited format: guest|SLOT_CODE or sr_code|sticker_number
            $parts = explode('|', $decrypted);

            if (count($parts) === 2 && $parts[0] === 'guest') {
                // Guest QR
                $slotCode = $parts[1];
                $slot = GuestSlot::where('slot_code', $slotCode)->first();

                if ($slot && $slot->guest_name && $slot->status !== 'DEACTIVATED') {
                    GuestRecord::create([
                        'full_name'  => $slot->guest_name,
                        'qr_code'    => $slotCode,
                        'entry_date' => today(),
                        'entry_time' => now()->format('H:i:s'),
                    ]);

                    return redirect()->route('guard.records', [
                        'search'    => $slot->guest_name,
                        'user_type' => 'guest',
                    ]);
                }

                return back()->with('error', 'Guest slot not found or not occupied.')->withInput();
            }

            // Student QR: sr_code|sticker_number
            if (count($parts) === 2) {
                $srCode = $parts[0];
                $stickerNumber = $parts[1];

                $user = User::where('sr_code', $srCode)->first();
                if ($user) {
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
            // Not encrypted — fall through
        }

        // Fallback: plain text sr_code|sticker_number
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

        // Fallback: plain text sticker number
        if (!$vehicle) {
            $vehicle = Vehicle::with('user')->where('sticker_number', $qrCode)->first();
        }

        // Fallback: manual SR code entry (prefixed with sr:)
        if (!$vehicle && str_starts_with($qrCode, 'sr:')) {
            $srCode = substr($qrCode, 3);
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

        // Fallback: plate number
        if (!$vehicle) {
            $vehicle = Vehicle::with('user')->where('plate_number', $qrCode)->first();
        }

        if (!$vehicle || !$vehicle->user) {
            Log::warning('Guard scan failed — no vehicle found for QR code', ['qr_prefix' => substr($qrCode, 0, 30)]);
            return back()->with('error', 'No vehicle found for the scanned QR code.')->withInput();
        }

        return $this->logEntry($vehicle, $vehicle->user);
    }

    private function logEntry($vehicle, $user)
    {
        if (!$user->is_active) {
            return back()->with('error', 'Access denied: Account is deactivated. Contact the admin.')->withInput();
        }

        if ($user->expiration_date && $user->expiration_date->isPast()) {
            return back()->with('error', 'Access denied: Registration expired on ' . $user->expiration_date->format('F j, Y') . '. Please renew.')->withInput();
        }

        if ($vehicle->valid_until && $vehicle->valid_until->isPast()) {
            return back()->with('error', 'Access denied: Vehicle sticker expired on ' . $vehicle->valid_until->format('F j, Y') . '. Please renew.')->withInput();
        }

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

        $stickerValidity = $vehicle->valid_until
            ? ($vehicle->valid_until->isFuture() ? 'Valid' : 'Expired')
            : 'N/A';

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
            'source'       => 'qr',
        ]);

        return redirect()->route('guard.records', [
            'search'    => $user->sr_code,
            'user_type' => 'student',
        ]);
    }

    public function apiLookup(Request $request)
    {
        $request->validate([
            'qr_code' => 'required|string',
        ]);

        $qrCode = trim($request->qr_code);
        $vehicle = null;
        $user = null;

        // Try encrypted decryption first
        try {
            $decrypted = Crypt::decryptString($qrCode);
            $parts = explode('|', $decrypted);

            // Guest QR: guest|SLOT_CODE
            if (count($parts) === 2 && $parts[0] === 'guest') {
                $slotCode = $parts[1];
                $slot = GuestSlot::where('slot_code', $slotCode)->first();

                if ($slot && $slot->guest_name && $slot->status !== 'DEACTIVATED') {
                    GuestRecord::create([
                        'full_name'  => $slot->guest_name,
                        'qr_code'    => $slotCode,
                        'entry_date' => today(),
                        'entry_time' => now()->format('H:i:s'),
                    ]);

                    return response()->json([
                        'status'     => 'GRANTED',
                        'type'       => 'guest',
                        'full_name'  => $slot->guest_name,
                        'slot_code'  => $slotCode,
                    ]);
                }

                return response()->json([
                    'status'  => 'DENIED',
                    'message' => 'Guest slot not found or not occupied.',
                ]);
            }

            // Student QR: sr_code|sticker_number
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
            // Not encrypted — fall through to plain-text fallbacks
        }

        // Fallback: plain text sticker number
        if (!$vehicle) {
            $vehicle = Vehicle::with('user')->where('sticker_number', $qrCode)->first();
            if ($vehicle) {
                $user = $vehicle->user;
            }
        }

        // Fallback: plain text plate number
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

        if (!$user->is_active) {
            return response()->json([
                'status'  => 'DENIED',
                'reason'  => 'ACCOUNT_DEACTIVATED',
                'message' => 'Account is deactivated.',
            ]);
        }

        if ($user->expiration_date && $user->expiration_date->isPast()) {
            return response()->json([
                'status'  => 'DENIED',
                'reason'  => 'REGISTRATION_EXPIRED',
                'message' => 'Registration expired on ' . $user->expiration_date->format('F j, Y') . '.',
            ]);
        }

        if ($vehicle->isExpired()) {
            return response()->json([
                'status'  => 'DENIED',
                'reason'  => 'STICKER_EXPIRED',
                'message' => 'Vehicle sticker expired on ' . $vehicle->valid_until->format('F j, Y') . '.',
            ]);
        }

        $codingDay = CodingDay::forSticker($vehicle->sticker_number);
        $today = now()->format('l');

        if ($codingDay === $today) {
            return response()->json([
                'status'  => 'DENIED',
                'reason'  => 'CODING_DAY',
                'message' => 'Vehicle is coding today.',
            ]);
        }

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

        $stickerValidity = $vehicle->valid_until
            ? ($vehicle->valid_until->isFuture() ? 'Valid' : 'Expired')
            : 'N/A';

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
            'source'       => 'api',
        ]);

        $nameParts = preg_split('/\s+/', trim($user->name));
        $lastName = array_pop($nameParts);
        $firstName = array_shift($nameParts);
        $middleInitial = '';
        if (!empty($nameParts)) {
            $middleInitial = strtoupper(substr($nameParts[0], 0, 1)) . '.';
        }

        return response()->json([
            'status' => 'GRANTED',
            'last_name' => strtoupper($lastName),
            'first_name_mi' => trim($firstName . ' ' . $middleInitial),
            'sticker_number' => $vehicle->sticker_number,
            'coding_day' => $codingDay,
            'expiring_in_days' => $vehicle->valid_until
                ? (int) ceil(now()->diffInDays($vehicle->valid_until, false))
                : 0,
            'registration_status' => 'ACTIVE',
            'photo' => $user->photo
                ? asset('storage/' . $user->photo)
                : null,
        ]);
    }
}
