<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\EntryLog;
use App\Models\RegistrationRequest;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Http\Request;
use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Writer\PngWriter;
use Endroid\QrCode\Writer\SvgWriter;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;

// STUDENT VEHICLE CONTROLLER
// Here the student views their VEHICLES:
// - show(): the "My Vehicle" page (vehicle details + latest entry)
// - qr(): the QR code page (to print/download the QR)
// - renewal(): the renewal form page
// - downloadPng(): download the printable QR card as a PDF (to print and stick on the vehicle)
class VehicleController extends Controller
{
    // ACTION: show the "My Vehicle" page.
    public function show()
    {
        $user = auth()->user();
        $vehicles = $user->vehicles()->oldest()->get();
        $vehicle = $vehicles->first();

        // LAST ENTRY FOLLOWS THE VEHICLE ON SCREEN. The selector switches
        // between the student's vehicles without reloading, so every
        // vehicle's last entry has to be ready for the page. Reading only
        // by sr_code — as this used to — meant choosing vehicle 2 kept
        // showing whichever of the student's vehicles entered last, which
        // was almost always vehicle 1.
        $lastEntries = $this->lastEntryBySticker($user, $vehicles);
        $lastEntry = $vehicle ? ($lastEntries[$vehicle->sticker_number] ?? null) : null;

        return view('auth.my_vehicle', compact('vehicle', 'vehicles', 'lastEntry', 'lastEntries'));
    }

    // ACTION: show the vehicle's QR code page.
    public function qr()
    {
        $user = auth()->user();
        $vehicles = $user->vehicles()->oldest()->get();

        $this->ensureVehicleQrCodes($user, $vehicles);

        $vehicle = $vehicles->first();
        $lastEntries = $this->lastEntryBySticker($user, $vehicles);
        $lastEntry = $vehicle ? ($lastEntries[$vehicle->sticker_number] ?? null) : null;

        return view('auth.generate_qr', compact('vehicle', 'vehicles', 'lastEntry', 'lastEntries'));
    }

    // ACTION: show the renewal form page.
    public function renewal()
    {
        $user = auth()->user();
        $vehicles = $user->vehicles()->oldest()->get();

        $this->ensureVehicleQrCodes($user, $vehicles);

        $vehicle = $vehicles->first();
        $lastEntries = $this->lastEntryBySticker($user, $vehicles);
        $lastEntry = $vehicle ? ($lastEntries[$vehicle->sticker_number] ?? null) : null;

        // A renewal stands down the card of the ONE vehicle it is about —
        // matched by the plate it carries in form_data, the same plate the
        // approval looks that vehicle up by. The student's other vehicles
        // keep their own states: a second car still valid into next year
        // is not "awaiting review" because its sibling renewed. (An
        // approval needs no button of its own: it moves that vehicle's
        // expiry a year out, beyond the renewal window, so "Renewal Not
        // Available Yet" returns on its own.) Only a REJECTION reopens the
        // door — for that vehicle.
        $pendingRenewalPlates = RegistrationRequest::where('user_id', $user->id)
            ->where('type', 'renewal')
            ->where('status', 'pending')
            ->get()
            ->map(fn ($r) => $this->renewalPlate($r->form_data['plate_number'] ?? null))
            ->unique()
            ->values()
            ->all();

        $renewalPendingByVehicle = [];
        foreach ($vehicles as $v) {
            $renewalPendingByVehicle[$v->id] = in_array(
                $this->renewalPlate($v->plate_number),
                $pendingRenewalPlates,
                true
            );
        }

        // A pending filing that matches no card anymore (its plate edited,
        // its row gone) still blocks the form — so it still has to say so
        // somewhere: it lands on the vehicle the form itself renews, the
        // oldest one, where the blocked submit would have gone.
        if ($pendingRenewalPlates !== [] && !in_array(true, $renewalPendingByVehicle, true) && $vehicle) {
            $renewalPendingByVehicle[$vehicle->id] = true;
        }

        return view('auth.renewal', compact('vehicle', 'vehicles', 'lastEntry', 'lastEntries', 'renewalPendingByVehicle'));
    }

    /**
     * A plate the way the renewal flow compares it: trimmed and upper-cased
     * so case never splits one plate into two, with N/A and blanks folded
     * to null — an E-Bike carries no plate at all, and its renewal must
     * still find its own vehicle.
     */
    private function renewalPlate(?string $plate): ?string
    {
        $plate = strtoupper(trim((string) $plate));

        return ($plate === '' || $plate === 'N/A') ? null : $plate;
    }

    /**
     * The most recent EntryLog FOR EACH of the student's vehicles, keyed by
     * sticker number.
     *
     * The pages open on vehicle 1, but their selectors switch vehicles
     * without a reload, and the Last Entry box has to describe the vehicle
     * being shown — not whichever of the student's vehicles entered the gate
     * last. One query with a sticker filter covers every vehicle, and
     * keeping the newest row per sticker (the rows are already ordered by
     * scanned_at, so the first sighting of a sticker wins) avoids a query
     * per vehicle.
     *
     * @return array<string, EntryLog>
     */
    private function lastEntryBySticker(User $user, $vehicles): array
    {
        $stickers = $vehicles->pluck('sticker_number')->filter()->values();

        if ($stickers->isEmpty()) {
            return [];
        }

        return EntryLog::where('sr_code', $user->sr_code)
            ->whereIn('sticker_number', $stickers)
            ->orderByDesc('scanned_at')
            ->get()
            ->unique('sticker_number')
            ->keyBy('sticker_number')
            ->all();
    }

    // HELPER: regenerate the QR only when the vehicle's sticker number
    // differs from the one the current QR was generated with (tracked in
    // qr_sticker_number). This way a renewal or admin sticker update gets a
    // fresh QR encoding the current sr_code|sticker_number, and nothing is
    // regenerated needlessly when the sticker hasn't changed.
    // QR content = ENCRYPTED "sr_code|sticker_number" (what the scanner reads).
    // Also sets valid_until (+1 year) if not set yet.
    private function ensureVehicleQrCodes(User $user, $vehicles)
    {
        foreach ($vehicles as $v) {
            // Regenerate when the sticker has changed, and once for vehicles
            // made before the payload was stored. Either way ONE payload is
            // written and both the stored code and the printed card are
            // drawn from that same string — so the code stops coming out
            // different on every load.
            if ($v->qr_sticker_number !== $v->sticker_number || !$v->qr_payload) {
                try {
                    $qrData = Crypt::encryptString($user->sr_code . '|' . $v->sticker_number);
                    $result = (new Builder(
                        data: $qrData,
                        writer: new SvgWriter(),
                        size: 200,
                    ))->build();
                    $v->update([
                        'qr_code'           => $result->getString(),
                        'qr_sticker_number' => $v->sticker_number,
                        'qr_payload'        => $qrData,
                    ]);
                } catch (\Throwable $e) {
                    Log::error('QR generation failed for vehicle ' . $v->id . ': ' . $e->getMessage());
                }
            }
            if (!$v->valid_until && $v->created_at) {
                $v->update(['valid_until' => $v->created_at->addYear()->toDateString()]);
            }
        }
    }

    // ACTION: the printable QR card as ONE PNG image — the same sheet the
    // Print button shows and the Download button saves, drawn as a single
    // picture. That is what makes "Save image as" on the card hand back a
    // ready-to-print PNG of the whole card instead of a bare QR in SVG.
    // SECURITY: if the vehicle does not belong to this student, forbidden (403).
    public function cardImage(Vehicle $vehicle)
    {
        $user = auth()->user();

        if ($vehicle->user_id !== $user->id) {
            abort(403);
        }

        $png = $this->cardPng($user, $vehicle);

        return response($png, 200, [
            'Content-Type' => 'image/png',
            'Content-Length' => (string) strlen($png),
            // inline, so the card still shows on the page; the filename is
            // what "Save image as" offers when the student right-clicks it.
            'Content-Disposition' => 'inline; filename="' . $this->cardFilename($user, $vehicle) . '"',
            // The card is redrawn on every request and is cheap to make, so
            // it must never be served from the browser's cache: a cached
            // copy is what made an updated card look like "nothing changed".
            'Cache-Control' => 'no-cache, no-store, must-revalidate',
            'Pragma' => 'no-cache',
            'Expires' => '0',
        ]);
    }

    // ACTION: download the printable QR card as a PNG — the very picture the
    // Print button prints, handed back as a file. It used to be a PDF, which
    // left the student with two different documents to keep straight; the
    // card is one picture, so the download is that same picture, at the same
    // 1.5in by 2.5in the card is drawn to.
    // SECURITY: if the vehicle does not belong to this student, forbidden (403).
    public function downloadPng(Vehicle $vehicle)
    {
        $user = auth()->user();

        if ($vehicle->user_id !== $user->id) {
            abort(403);
        }

        $png = $this->cardPng($user, $vehicle);

        return response($png, 200, [
            'Content-Type' => 'image/png',
            'Content-Length' => (string) strlen($png),
            'Content-Disposition' => 'attachment; filename="' . $this->cardFilename($user, $vehicle) . '"',
        ]);
    }

    // The card as PNG bytes, shared by the on-page image and the download so
    // the two can never drift apart. The vehicle's stored payload is passed
    // through, which is what keeps the code identical across every render.
    private function cardPng(User $user, Vehicle $vehicle): string
    {
        // A vehicle that has never been through the QR page yet has no
        // payload to draw from. Settle it first, so the card is never built
        // from a throwaway code that would differ from the one on the panel.
        if (!$vehicle->qr_payload) {
            $this->ensureVehicleQrCodes($user, [$vehicle]);
            $vehicle->refresh();
        }

        return (new \App\Services\StudentQrCardImage())->build(
            (string) $user->sr_code,
            (string) $user->name,
            $vehicle->sticker_number,
            $vehicle->qr_payload,
        );
    }

    // QR_Card_<sr>_<sticker>.png — the same name for the card on the page
    // and the one the Download button saves.
    private function cardFilename(User $user, Vehicle $vehicle): string
    {
        return 'QR_Card_' . str_replace([' ', '/', '\\'], '_', (string) $user->sr_code)
            . '_' . str_replace([' ', '/', '\\'], '_', (string) $vehicle->sticker_number) . '.png';
    }
}
