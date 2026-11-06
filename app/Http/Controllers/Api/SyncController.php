<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Helpers\DeniedScan;
use App\Helpers\EntryFlag;
use App\Models\CapturedFrame;
use App\Models\DeniedEntry;
use App\Models\EntryRecord;
use App\Models\EntryLog;
use App\Models\GuestRecord;
use App\Models\GuestSlot;
use App\Models\User;
use App\Models\Vehicle;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * SyncController — the website's "sync office".
 *
 * It answers the Pi kiosk's calls:
 *   - data()         -> "I will download the students + vehicles + guest slots" (GET)
 *   - storeEntries() -> "I will upload the offline entries" (POST)
 *   - health()       -> "Are you online?" (GET)
 *
 * All these endpoints are protected by the `yolo.token` middleware
 * (see routes/api.php) — so only the Pi has access.
 */
class SyncController extends Controller
{
    /**
     * Incremental download of students + vehicles + guest slots for the Pi
     * local cache.
     * GET /api/sync/data?since=2026-08-06T00:00:00Z
     *
     * The `since` param is the "watermark" — the last timestamp the
     * Pi received. So only records CHANGED after it are
     * downloaded — a smaller payload than always downloading everything.
     */
    public function data(Request $request)
    {
        // Validate: `since` must be a valid date (nullable = no since allowed)
        $request->validate([
            'since' => 'nullable|date',
        ]);

        // If no since, start from the year 1900 (meaning: ALL records)
        $since = $request->filled('since')
            ? Carbon::parse($request->since)
            : Carbon::createFromDate(1900, 1, 1);

        // Get the users (students) updated after `since`
        $users = User::where('updated_at', '>', $since)
            ->orderBy('updated_at')
            ->get()
            ->map(fn ($user) => $this->userPayload($user));

        // Also get the vehicles updated after `since`
        $vehicles = Vehicle::where('updated_at', '>', $since)
            ->with('user')   // include the owner (to get the sr_code)
            ->orderBy('updated_at')
            ->get()
            ->map(fn ($vehicle) => $this->vehiclePayload($vehicle));

        // Also get SOFT-DELETED vehicles (so the Pi can remove them from local cache).
        $deletedVehicles = Vehicle::onlyTrashed()
            ->where('deleted_at', '>', $since)
            ->get()
            ->map(fn ($v) => [
                'id' => $v->id,
                'sticker_number' => $v->sticker_number,
            ]);

        // Also get the guest slots updated after `since` (so the Pi can
        // verify guest QRs OFFLINE, same as students/vehicles).
        $guestSlots = GuestSlot::where('updated_at', '>', $since)
            ->orderBy('updated_at')
            ->get()
            ->map(fn ($slot) => $this->guestSlotPayload($slot));

        // Granted scans from ANY gate — the guard's browser, the YOLO gate
        // and this kiosk's own pushes — so the Pi can hear about a scan it
        // never saw happen. That is the half of EntryFlag the kiosk cannot
        // work out on its own: a student scanned at the booth and again at
        // the gate ten minutes later is flagged on this site either way, but
        // only the pulled copy lets the GATE say it out loud as the student
        // arrives (Morse 'm' on the red channel).
        //
        // Incremental on `since` like everything above (created_at), so it
        // rides along on a request the kiosk already makes every few seconds
        // and costs a row or two. A full sync (no watermark = a fresh Pi) is
        // capped at the last 24 hours: the kiosk only ever looks back
        // 15 minutes, so shipping years of scans it will never read would be
        // the opposite of the point.
        $entriesSince = $request->filled('since')
            ? $since
            : now()->subHours(24);

        // BOTH logs, because EntryFlag reads both and a gap does not care
        // which table the two scans landed in. GUEST rows are left out: the
        // kiosk never flags a guest (two guest scans close together mean the
        // gate is working), so sending them would be noise. The STICKER goes
        // with each row: the rule is per vehicle, and without it the kiosk
        // could not tell two vehicles of one student apart.
        $logEntries = EntryLog::where('created_at', '>=', $entriesSince)
            ->where('sr_code', '!=', 'GUEST')
            ->orderBy('created_at')
            ->get(['sr_code', 'sticker_number', 'scanned_at'])
            ->map(fn ($e) => [
                'sr_code'       => $e->sr_code,
                'sticker_number' => $e->sticker_number,
                'scanned_at'    => $e->scanned_at?->toDateTimeString(),
            ]);

        // entry_records keeps the date and the time in separate columns; the
        // kiosk measures a gap, which needs both in one string.
        $recordEntries = EntryRecord::where('created_at', '>=', $entriesSince)
            ->where('sr_code', '!=', 'GUEST')
            ->orderBy('created_at')
            ->get(['sr_code', 'sticker_no', 'entry_date', 'entry_time'])
            ->map(fn ($e) => [
                'sr_code'       => $e->sr_code,
                'sticker_number' => $e->sticker_no,
                'scanned_at'    => $e->entry_date?->toDateString() . ' ' . $e->entry_time,
            ]);

        // The server time — used by the Pi as the new watermark for the
        // next pull (so the download is not repeated).
        $serverTime = now()->toIso8601String();

        return response()->json([
            'status'            => 'ok',
            'server_time'       => $serverTime,
            'students'          => $users,
            'vehicles'          => $vehicles,
            'deleted_vehicles'  => $deletedVehicles,
            'guest_slots'       => $guestSlots,
            'entries'           => $logEntries->concat($recordEntries)->values(),
            // Roster TOTALS, counted from the same tables the lists above
            // came from. The Pi compares these against its own cache after
            // every pull: a mismatch means a HARD delete slipped past the
            // `since` filter — a deleted row has no `updated_at` left to
            // report, it only shows up as an absence — so instead of
            // waiting for the daily reconcile, the next tick pulls the
            // whole roster and drops the difference. Two integers on a
            // request the kiosk already makes; nothing new to fetch.
            'students_count'    => User::count(),
            'vehicles_count'    => Vehicle::count(),
        ]);
    }

    /**
     * Bulk upload of pending offline entries (Pi -> website).
     * POST /api/sync/entries
     *
     * The Pi sends up to 500 entries per request. Each entry
     * has a `client_id` — the unique ID created by the Pi — so we know
     * if it is already a duplicate and do not save it again (dedupe).
     */
    public function storeEntries(Request $request)
    {
        // Validate the format of the whole request before processing.
        $request->validate([
            'entries'       => 'required|array|max:500',
            'entries.*.sr_code'       => 'nullable|string',
            'entries.*.full_name'     => 'required|string',
            'entries.*.department'    => 'nullable|string',
            'entries.*.vehicle_type'  => 'nullable|string',
            'entries.*.sticker_no'    => 'nullable|string',
            'entries.*.sticker_validity' => 'nullable|string',
            'entries.*.flag_reason'   => 'nullable|string',
            'entries.*.scanned_at'    => 'required|date',
            'entries.*.client_id'     => 'required|string',
            'entries.*.is_guest'      => 'nullable|boolean',
            'entries.*.slot_code'     => 'nullable|string',
            // A REFUSAL: the kiosk turned this student away instead of letting
            // them in. The reason is matched against a fixed set rather than
            // taken as free text, because it becomes the row an admin reads
            // and a kiosk with a typo must not be able to invent a fourth kind
            // of denial the page has no column for.
            'entries.*.denied'        => 'nullable|boolean',
            'entries.*.denial_reason' => 'nullable|string|in:'
                .DeniedScan::EXPIRED_ACCOUNT . ','
                .DeniedScan::EXPIRED_STICKER . ','
                .DeniedScan::CODING_DAY,
        ]);

        $accepted = [];   // accepted client_ids
        $rejected = [];   // rejected client_ids (with a reason)

        // Process each entry one by one.
        foreach ($request->entries as $entry) {
            try {
                $scannedAt = Carbon::parse($entry['scanned_at']);

                // --- A REFUSAL? (the kiosk turned this student away) ---
                //
                // Queued on the kiosk and uploaded in the same batch as
                // entries, because it is the same event: a student at the gate
                // who did not get in. It goes to denied_entries and nothing
                // else — an entry here would report an entry that did not
                // happen, and a row in entry_logs would let recentScan() tell
                // the camera the vehicle had legitimately passed.
                if (! empty($entry['denied'])) {
                    if (DeniedEntry::where('client_id', $entry['client_id'])->exists()) {
                        continue;   // already have it — the kiosk is replaying
                    }

                    $srCode = $entry['sr_code'] ?? '';
                    if ($srCode === '') {
                        $rejected[] = ['client_id' => $entry['client_id'], 'reason' => 'denial_without_sr_code'];
                        continue;
                    }

                    $user = User::where('sr_code', $srCode)->first();
                    if (! $user) {
                        $rejected[] = ['client_id' => $entry['client_id'], 'reason' => 'unknown_sr_code'];
                        continue;
                    }

                    // The kiosk only reports the sticker it read. A student
                    // who was deleted on the website in the meantime still
                    // gets the refusal recorded — what happened at the gate did
                    // not stop being true just because the account is gone.
                    $vehicle = Vehicle::where('user_id', $user->id)
                        ->where('sticker_number', $entry['sticker_no'] ?? '')
                        ->first();

                    DeniedEntry::create([
                        'client_id'   => $entry['client_id'],
                        'sr_code'     => $user->sr_code,
                        'full_name'   => $user->name,
                        'department'  => $user->department,
                        'vehicle_type'=> $vehicle->vehicle_type ?? ($entry['vehicle_type'] ?? null),
                        'sticker_no'  => $entry['sticker_no'] ?? null,
                        'flag_reason' => $entry['denial_reason'] ?? DeniedScan::EXPIRED_STICKER,
                        'denied_at'   => $scannedAt,
                    ]);

                    $accepted[] = $entry['client_id'];
                    continue;
                }

                // DEDUPE: is there already an entry with this client_id?
                // If yes, skip it (we have received it before — no need to repeat).
                $exists = EntryLog::where('client_id', $entry['client_id'])->exists();
                if ($exists) {
                    continue;
                }

                // --- GUEST ENTRY? (is_guest=1, a visitor scanned their slot QR) ---
                if (!empty($entry['is_guest'])) {
                    // Guests live in guest_records, not entry_records — and
                    // they have no SR code. Dedupe there instead.
                    if (GuestRecord::where('client_id', $entry['client_id'])->exists()) {
                        continue;
                    }
                    $slot = GuestSlot::where('slot_code', $entry['slot_code'] ?? '')->first();
                    if (!$slot || !$slot->guest_name) {
                        $rejected[] = ['client_id' => $entry['client_id'], 'reason' => 'unknown_guest_slot'];
                        continue;
                    }
                    GuestRecord::create([
                        'full_name'   => !empty($entry['full_name']) ? $entry['full_name'] : $slot->guest_name,
                        'qr_code'     => $entry['slot_code'] ?? $slot->slot_code,  // plain slot code, like apiLookup
                        'entry_date'  => $scannedAt->toDateString(),
                        'entry_time'  => $scannedAt->format('H:i:s'),
                        'client_id'   => $entry['client_id'],
                    ]);
                    // EntryLog row (sr_code = 'GUEST') so the YOLO
                    // recent-scan lookup can find this guest scan.
                    // Same client_id keeps replay-dedupe consistent.
                    EntryLog::create([
                        'client_id'    => $entry['client_id'],
                        'sr_code'      => 'GUEST',
                        'full_name'    => !empty($entry['full_name']) ? $entry['full_name'] : $slot->guest_name,
                        'department'   => 'N/A',
                        'vehicle_type' => 'N/A',
                        'scanned_at'   => $scannedAt,
                        'source'       => 'api',
                    ]);
                    $accepted[] = $entry['client_id'];
                    continue;
                }

                // Verify that the sr_code really exists in the database.
                $user = User::where('sr_code', $entry['sr_code'])->first();
                if (!$user) {
                    $rejected[] = ['client_id' => $entry['client_id'], 'reason' => 'unknown_sr_code'];
                    continue;
                }

                // sticker_validity is ENUM ['Valid','Invalid','Expired'] in MySQL.
                // Never save 'N/A' or empty (MySQL 1265 will error out).
                $stickerValidity = in_array($entry['sticker_validity'] ?? '', ['Valid', 'Invalid', 'Expired'], true)
                    ? $entry['sticker_validity']
                    : 'Valid';

                // --- FLAG LOGIC (server-side): a scan within 15 minutes of this
                // VEHICLE's previous one is flagged as a possible rapid
                // re-entry — the same shared rule as the guard/kiosk/YOLO
                // paths, and it is per vehicle: another vehicle of the same
                // student entering minutes earlier is its own entry. The Pi
                // never sends a meaningful flag_reason, so the server always
                // computes it. $scannedAt is the entry's own timestamp, which
                // is what the rule is measured against: a batch uploaded at
                // once still holds the gaps it scanned at.
                $flagReason = EntryFlag::forNewEntry($user->sr_code, $entry['sticker_no'] ?? null, $scannedAt);

                // The kiosk reports the sticker, not the plate. Look the
                // vehicle up so the plate can be snapshotted into the record
                // (the Manage Records list shows plate number, not type).
                $vehicle = Vehicle::where('user_id', $user->id)
                    ->where('sticker_number', $entry['sticker_no'] ?? '')
                    ->first();

                // Record in entry_records — the PERMANENT log of entries.
                EntryRecord::create([
                    'sr_code'          => $user->sr_code,
                    'full_name'        => $entry['full_name'] ?: $user->name,
                    // `??` not `?:` here: department is validated as nullable, so the key can be
// absent entirely, and reaching for it with [] throws on PHP 8 and takes the
// whole entry down with it. A kiosk that leaves an optional field out should
// cost it one field, not the entry.
                    'dept'             => ($entry['department'] ?? null) ?: ($user->department ?? 'N/A'),
                    'vehicle_type'     => $entry['vehicle_type'] ?? 'Unknown',
                    'plate_number'     => $vehicle?->plate_number ?? ($entry['plate_number'] ?? null),
                    'entry_date'       => $scannedAt->toDateString(),
                    'entry_time'       => $scannedAt->format('H:i:s'),
                    'sticker_no'       => $entry['sticker_no'] ?? 'N/A',
                    'sticker_validity' => $stickerValidity,
                    'flag_reason'      => $flagReason,
                ]);

                // Also record in entry_logs (with a client_id for dedupe).
                EntryLog::create([
                    'client_id'      => $entry['client_id'],
                    'sr_code'        => $user->sr_code,
                    'full_name'      => $entry['full_name'] ?: $user->name,
                    'department'     => ($entry['department'] ?? null) ?: $user->department,
                    'vehicle_type'   => $entry['vehicle_type'] ?? 'Unknown',
                    'sticker_number' => $entry['sticker_no'] ?? null,
                    'flag_reason'    => $flagReason,
                    'is_flagged'     => $flagReason !== null,
                    'scanned_at'     => $scannedAt,
                    'source'         => 'api',
                ]);

                $accepted[] = $entry['client_id'];
            } catch (\Throwable $e) {
                // Any error on this entry — do not crash the whole request.
                // Just log it and report it as rejected.
                Log::error('Sync entry failed', [
                    'client_id' => $entry['client_id'] ?? null,
                    'error'     => $e->getMessage(),
                ]);
                $rejected[] = ['client_id' => $entry['client_id'] ?? null, 'reason' => 'server_error'];
            }
        }

        // Return the result — the Pi will delete from its queue
        // the ones that were accepted.
        return response()->json([
            'status'   => 'ok',
            'accepted' => $accepted,
            'rejected' => $rejected,
        ]);
    }

    /**
     * Upload captured frames from the Pi kiosk.
     * POST /api/sync/frames
     *
     * The Pi sends up to 500 frames per request. Each frame has:
     *   - camera_name: which camera took the picture
     *   - captured_date: date the frame was captured (Y-m-d)
     *   - captured_time: time the frame was captured (H:i:s)
     *   - image_path: path where the image is stored on the Pi (relative to Pi's public dir)
     *   - client_id: unique ID for dedupe
     *
 * This mirrors the pattern of /api/sync/entries — bulk upload with dedupe.
     */
    public function storeFrames(Request $request)
    {
        // Validate the format of the whole request before processing.
        $request->validate([
            'frames'       => 'required|array|max:500',
            'frames.*.camera_name'      => 'required|string',
            'frames.*.captured_date'    => 'required|date',
            'frames.*.captured_time'    => 'required|string',
            'frames.*.image_data'       => 'required|string', // base64-encoded image data
            'frames.*.client_id'        => 'required|string',
        ]);

        $accepted = [];   // accepted client_ids
        $rejected = [];   // rejected client_ids (with a reason)

        // Process each frame one by one.
        foreach ($request->frames as $frame) {
            try {
                // DEDUPE: is there already an entry with this client_id?
                // If yes, skip it (we have received it before — no need to repeat).
                $exists = CapturedFrame::where('client_id', $frame['client_id'])->exists();
                if ($exists) {
                    continue;
                }

                // The Pi sends the image as base64-encoded data.
                // Decode it and save to disk.
                $imageData = base64_decode($frame['image_data']);
                if ($imageData === false || empty($imageData)) {
                    throw new \Exception("Could not decode base64 image data");
                }

                // Create a unique filename to avoid collisions.
                $filename = $frame['client_id'] . '_' . $frame['captured_date'] . '_' . $frame['captured_time'] . '.jpg';
                $path = 'frames/' . $filename;

                // Use Storage facade to store the file
                \Storage::disk('public')->put($path, $imageData);

                // Create the CapturedFrame record
                CapturedFrame::create([
                    'camera_name'   => $frame['camera_name'],
                    'image_path'    => $path,
                    'captured_date' => $frame['captured_date'],
                    'captured_time' => $frame['captured_time'],
                    'client_id'     => $frame['client_id'],
                ]);

                $accepted[] = $frame['client_id'];
            } catch (\Throwable $e) {
                // Any error on this frame — do not crash the whole request.
                // Just log it and report it as rejected.
                \Log::error('Sync frame failed', [
                    'client_id' => $frame['client_id'] ?? null,
                    'error'     => $e->getMessage(),
                ]);
                $rejected[] = ['client_id' => $frame['client_id'] ?? null, 'reason' => 'server_error'];
            }
        }

        // Return the result — the Pi will delete from its queue
        // the ones that were accepted.
        return response()->json([
            'status'   => 'ok',
            'accepted' => $accepted,
            'rejected' => $rejected,
        ]);
    }

    /**
     * Force-touch all users, vehicles, and guest slots so the next
     * incremental sync picks them up — even if changed via raw SQL.
     * POST /api/sync/touch
     */
    public function touch()
    {
        $now = now();

        $users = User::query()->update(['updated_at' => $now]);
        $vehicles = Vehicle::query()->update(['updated_at' => $now]);
        $slots = GuestSlot::query()->update(['updated_at' => $now]);

        return response()->json([
            'status'  => 'ok',
            'touched' => [
                'users'      => $users,
                'vehicles'   => $vehicles,
                'guest_slots' => $slots,
            ],
            'server_time' => $now->toIso8601String(),
        ]);
    }

    /**
     * Lightweight connectivity check used by the Pi connectivity manager.
     * GET /api/sync/health
     *
     * A simple "I'm alive" response — so the Pi knows whether the
     * website is online (like calling out and answering "hello?").
     */
    public function health()
    {
        return response()->json([
            'status'      => 'ok',
            'server_time' => now()->toIso8601String(),
        ]);
    }

    /**
     * Format a User as an array for the JSON response.
     * (These are the columns the Pi needs for offline verification)
     */
    private function userPayload(User $user): array
    {
        return [
            'id'              => $user->id,
            'sr_code'         => $user->sr_code,       // which student it is
            'name'            => $user->name,          // for the LCD display
            'email'           => $user->email,
            'department'      => $user->department,    // for the LCD display
            'photo'           => $user->photo          // profile photo URL (for the LCD)
                ? asset('storage/' . $user->photo)
                : null,
            'expiration_date' => $user->expiration_date?->toDateString(),  // kept in the kiosk's student cache (display only — the gate answers for the vehicle's own sticker now)
            'is_active'       => (bool) $user->is_active,                  // for the validity check
            'updated_at'      => $user->updated_at?->toIso8601String(),    // for the incremental sync
        ];
    }

    /**
     * Format a Vehicle as an array for the JSON response.
     * (These are the columns the Pi needs to match the sticker)
     */
    private function vehiclePayload(Vehicle $vehicle): array
    {
        return [
            'id'             => $vehicle->id,
            'sr_code'        => $vehicle->user?->sr_code,  // who the owner is
            'vehicle_type'   => $vehicle->vehicle_type,    // Car / Motorcycle
            'sticker_number' => $vehicle->sticker_number,  // e.g. S26-001 (for the QR match)
            'plate_number'   => $vehicle->plate_number,
            'model'          => $vehicle->model,
            'color'          => $vehicle->color,
            'status'         => $vehicle->status,          // approved / pending
            'valid_until'    => $vehicle->valid_until?->toDateString(),  // sticker expiry (validity check)
            'updated_at'     => $vehicle->updated_at?->toIso8601String(), // for the incremental sync
        ];
    }

    /**
     * Format a GuestSlot as an array for the JSON response.
     * (These are the columns the Pi needs for OFFLINE guest verification)
     */
    private function guestSlotPayload(GuestSlot $slot): array
    {
        return [
            'slot_code'   => $slot->slot_code,      // e.g. GUEST-001 (for the QR match)
            'guest_name'  => $slot->guest_name,     // the visitor's name (or NULL if empty)
            'plate_number' => $slot->plate_number,  // the visitor's vehicle — shown on the kiosk's guest card
            'status'      => $slot->status,         // EMPTY / OCCUPIED / DEACTIVATED
            'qr_code'     => $slot->qr_code,        // the guest's QR identifier
            'updated_at'  => $slot->updated_at?->toIso8601String(),  // for the incremental sync
        ];
    }
}
