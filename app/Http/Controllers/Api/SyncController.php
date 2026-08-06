<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\EntryRecord;
use App\Models\EntryLog;
use App\Models\User;
use App\Models\Vehicle;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * SyncController — ang "opisina ng sync" ng website.
 *
 * Ito ang sumasagot sa mga tawag ng Pi kiosk:
 *   - students()     -> "I-download ko ang mga students + vehicles" (GET)
 *   - storeEntries() -> "I-upload ko ang mga offline entries" (POST)
 *   - health()       -> "Online ka ba?" (GET)
 *
 * Lahat ng endpoints na ito ay naka-protect ng `yolo.token` middleware
 * (tingnan ang routes/api.php) — kaya ang Pi lamang ang may access.
 */
class SyncController extends Controller
{
    /**
     * Incremental download ng students + vehicles para sa Pi local cache.
     * GET /api/sync/students?since=2026-08-06T00:00:00Z
     *
     * Ang `since` param ay ang "watermark" — kung anong timestamp ang huling
     * natanggap ng Pi. Kaya mga records na NAGBAGO lang pagkatapos nito ang
     * ida-download — mas maliit na payload kaysa i-download ang lahat lagi.
     */
    public function students(Request $request)
    {
        // Validate: ang `since` ay dapat valid date (nullable = pwede walang since)
        $request->validate([
            'since' => 'nullable|date',
        ]);

        // Kung walang since, magsimula sa taong 1900 (ibig sabihin: LAHAT ng records)
        $since = $request->filled('since')
            ? Carbon::parse($request->since)
            : Carbon::createFromDate(1900, 1, 1);

        // Kunin ang mga users (students) na updated pagkatapos ng `since`
        $users = User::where('updated_at', '>', $since)
            ->orderBy('updated_at')
            ->get()
            ->map(fn ($user) => $this->userPayload($user));

        // Kunin din ang mga vehicles na updated pagkatapos ng `since`
        $vehicles = Vehicle::where('updated_at', '>', $since)
            ->with('user')   // isama ang may-ari (para makuha ang sr_code)
            ->orderBy('updated_at')
            ->get()
            ->map(fn ($vehicle) => $this->vehiclePayload($vehicle));

        // Ang server time — gagamitin ng Pi bilang bagong watermark para sa
        // susunod na pull (para hindi maulit ang pag-download).
        $serverTime = now()->toIso8601String();

        return response()->json([
            'status'       => 'ok',
            'server_time'  => $serverTime,
            'students'     => $users,
            'vehicles'     => $vehicles,
        ]);
    }

    /**
     * Bulk upload ng pending offline entries (Pi -> website).
     * POST /api/sync/entries
     *
     * Ang Pi ay nagpapadala ng hanggang 500 entries kada request. Bawat entry
     * ay may `client_id` — ang unique ID na ginawa ng Pi — para malaman natin
     * kung duplicate na at hindi na ito i-save ulit (dedupe).
     */
    public function storeEntries(Request $request)
    {
        // Validate ang format ng buong request bago i-process.
        $request->validate([
            'entries'       => 'required|array|max:500',
            'entries.*.sr_code'       => 'required|string',
            'entries.*.full_name'     => 'required|string',
            'entries.*.department'    => 'nullable|string',
            'entries.*.vehicle_type'  => 'nullable|string',
            'entries.*.sticker_no'    => 'nullable|string',
            'entries.*.sticker_validity' => 'nullable|string',
            'entries.*.flag_reason'   => 'nullable|string',
            'entries.*.scanned_at'    => 'required|date',
            'entries.*.client_id'     => 'required|string',
        ]);

        $accepted = [];   // mga client_ids na tinanggap
        $rejected = [];   // mga client_ids na tinanggihan (may dahilan)

        // I-process ang bawat entry nang isa-isa.
        foreach ($request->entries as $entry) {
            try {
                $scannedAt = Carbon::parse($entry['scanned_at']);

                // DEDUPE: may existing na bang entry na may ganitong client_id?
                // Kung oo, i-skip (naka-receive na natin ito dati — hindi na uulitin).
                $exists = EntryLog::where('client_id', $entry['client_id'])->exists();
                if ($exists) {
                    continue;
                }

                // I-verify na ang sr_code ay umiiral talaga sa database.
                $user = User::where('sr_code', $entry['sr_code'])->first();
                if (!$user) {
                    $rejected[] = ['client_id' => $entry['client_id'], 'reason' => 'unknown_sr_code'];
                    continue;
                }

                // sticker_validity ay ENUM ['Valid','Invalid','Expired'] sa MySQL.
                // Huwag kailanman mag-save ng 'N/A' o empty (mag-i-error ang MySQL 1265).
                $stickerValidity = in_array($entry['sticker_validity'] ?? '', ['Valid', 'Invalid', 'Expired'], true)
                    ? $entry['sticker_validity']
                    : 'Valid';

                // I-record sa entry_records — ang PERMANENT na log ng entries.
                EntryRecord::create([
                    'sr_code'          => $user->sr_code,
                    'full_name'        => $entry['full_name'] ?: $user->name,
                    'dept'             => $entry['department'] ?: $user->department,
                    'vehicle_type'     => $entry['vehicle_type'] ?? 'Unknown',
                    'entry_date'       => $scannedAt->toDateString(),
                    'entry_time'       => $scannedAt->format('H:i:s'),
                    'sticker_no'       => $entry['sticker_no'] ?? 'N/A',
                    'sticker_validity' => $stickerValidity,
                    'flag_reason'      => $entry['flag_reason'] ?? null,
                ]);

                // I-record din sa entry_logs (na may client_id para sa dedupe).
                EntryLog::create([
                    'client_id'    => $entry['client_id'],
                    'sr_code'      => $user->sr_code,
                    'full_name'    => $entry['full_name'] ?: $user->name,
                    'department'   => $entry['department'] ?: $user->department,
                    'vehicle_type' => $entry['vehicle_type'] ?? 'Unknown',
                    'flag_reason'  => $entry['flag_reason'] ?? null,
                    'is_flagged'   => !empty($entry['flag_reason']),
                    'scanned_at'   => $scannedAt,
                    'source'       => 'api',
                ]);

                $accepted[] = $entry['client_id'];
            } catch (\Throwable $e) {
                // Anumang error sa entry na ito — huwag i-crash ang buong request.
                // I-log lang at i-report bilang rejected.
                Log::error('Sync entry failed', [
                    'client_id' => $entry['client_id'] ?? null,
                    'error'     => $e->getMessage(),
                ]);
                $rejected[] = ['client_id' => $entry['client_id'] ?? null, 'reason' => 'server_error'];
            }
        }

        // Ibalik ang resulta — ang Pi ang bahalang mag-bura sa queue nito
        // para sa mga tinanggap (accepted).
        return response()->json([
            'status'   => 'ok',
            'accepted' => $accepted,
            'rejected' => $rejected,
        ]);
    }

    /**
     * Lightweight connectivity check na ginagamit ng Pi connectivity manager.
     * GET /api/sync/health
     *
     * Simpleng "I'm alive" response — para malaman ng Pi kung online ang
     * website (parang pag-tawag at pagsagot ng "hello?").
     */
    public function health()
    {
        return response()->json([
            'status'      => 'ok',
            'server_time' => now()->toIso8601String(),
        ]);
    }

    /**
     * I-format ang isang User bilang array para sa JSON response.
     * (Ang mga column na ito ang kailangan ng Pi para sa offline verification)
     */
    private function userPayload(User $user): array
    {
        return [
            'id'              => $user->id,
            'sr_code'         => $user->sr_code,       // kung sino ang estudyante
            'name'            => $user->name,          // para sa LCD display
            'email'           => $user->email,
            'department'      => $user->department,    // para sa LCD display
            'photo'           => $user->photo          // profile photo URL (para sa LCD)
                ? asset('storage/' . $user->photo)
                : null,
            'expiration_date' => $user->expiration_date?->toDateString(),  // para sa validity check
            'is_active'       => (bool) $user->is_active,                  // para sa validity check
            'updated_at'      => $user->updated_at?->toIso8601String(),    // para sa incremental sync
        ];
    }

    /**
     * I-format ang isang Vehicle bilang array para sa JSON response.
     * (Ang mga column na ito ang kailangan ng Pi para i-match ang sticker)
     */
    private function vehiclePayload(Vehicle $vehicle): array
    {
        return [
            'id'             => $vehicle->id,
            'sr_code'        => $vehicle->user?->sr_code,  // sino ang may-ari
            'vehicle_type'   => $vehicle->vehicle_type,    // Car / Motorcycle
            'sticker_number' => $vehicle->sticker_number,  // hal. S26-001 (para sa QR match)
            'plate_number'   => $vehicle->plate_number,
            'model'          => $vehicle->model,
            'color'          => $vehicle->color,
            'status'         => $vehicle->status,          // approved / pending
            'valid_until'    => $vehicle->valid_until?->toDateString(),  // sticker expiry (validity check)
            'updated_at'     => $vehicle->updated_at?->toIso8601String(), // para sa incremental sync
        ];
    }
}
