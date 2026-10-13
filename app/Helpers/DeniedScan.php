<?php

namespace App\Helpers;

use App\Models\DeniedEntry;
use App\Models\User;
use App\Models\Vehicle;
use Carbon\Carbon;

/**
 * DeniedScan — writing down a scan the gate refused.
 *
 * A refusal used to be invisible. The guard saw DENIED, the kiosk saw DENIED,
 * and the server kept nothing, so a student turned away every morning for a
 * month left no trace an admin could find. Everything a refusal tells you —
 * that the sticker lapsed and nobody renewed it, that a coding day is being
 * ignored, that one account is being used by somebody who is not its owner —
 * only becomes visible if the refusal is written down.
 *
 * These rows go in denied_entries and nowhere else. See the migration for why
 * entry_logs in particular must not see them: recentScan() answers the YOLO
 * camera from that table, and a refused scan found there would tell the camera
 * the vehicle had legitimately passed.
 *
 * Only refusals about a real student's entitlement are written. A scan of a
 * QR that matches nothing, or a guest slot that is empty, is a misread or an
 * idle kiosk and tells an admin nothing — it would just bury the refusals that
 * matter under rows that do not.
 *
 * A refusal from the Pi kiosk is recorded exactly like one from the guard's
 * browser. Which gate it came from is not kept: the admin's question is who
 * was turned away and why, and that is the same answer either way.
 */
class DeniedScan
{
    /** The student's registration lapsed. */
    public const EXPIRED_ACCOUNT = 'Expired account';

    /** The vehicle's sticker lapsed. */
    public const EXPIRED_STICKER = 'Expired sticker';

    /** The vehicle is due at coding today. */
    public const CODING_DAY = 'Coding day';

    /**
     * Write down one refused scan.
     *
     * Never throws: a failure to record a refusal must not stop the gate
     * answering. The student is still turned away either way — losing the
     * record is bad, refusing to open the gate is worse.
     */
    public static function record(
        User $user,
        ?Vehicle $vehicle,
        string $reason,
        ?Carbon $at = null
    ): ?DeniedEntry {
        try {
            return DeniedEntry::create([
                'sr_code'      => $user->sr_code,
                'full_name'    => $user->name,
                'department'   => $user->department,
                'vehicle_type' => $vehicle->vehicle_type,
                'sticker_no'   => $vehicle->sticker_number,
                'flag_reason'  => $reason,
                'denied_at'    => $at ?? now(),
            ]);
        } catch (\Throwable $e) {
            report($e);

            return null;
        }
    }
}