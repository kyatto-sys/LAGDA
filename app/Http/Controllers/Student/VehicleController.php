<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\EntryLog;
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
        $lastEntry = EntryLog::where('sr_code', $user->sr_code)->latest()->first();

        return view('auth.my_vehicle', compact('vehicle', 'vehicles', 'lastEntry'));
    }

    // ACTION: show the vehicle's QR code page.
    public function qr()
    {
        $user = auth()->user();
        $vehicles = $user->vehicles()->oldest()->get();

        $this->ensureVehicleQrCodes($user, $vehicles);

        $vehicle = $vehicles->first();
        $lastEntry = EntryLog::where('sr_code', $user->sr_code)->latest()->first();

        return view('auth.generate_qr', compact('vehicle', 'vehicles', 'lastEntry'));
    }

    // ACTION: show the renewal form page.
    public function renewal()
    {
        $user = auth()->user();
        $vehicles = $user->vehicles()->oldest()->get();

        $this->ensureVehicleQrCodes($user, $vehicles);

        $vehicle = $vehicles->first();
        $lastEntry = EntryLog::where('sr_code', $user->sr_code)->latest()->first();

        return view('auth.renewal', compact('vehicle', 'vehicles', 'lastEntry'));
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
            if ($v->qr_sticker_number !== $v->sticker_number) {
                try {
                    $qrData = Crypt::encryptString($user->sr_code . '|' . $v->sticker_number);
                    $result = (new Builder(
                        data: $qrData,
                        writer: new SvgWriter(),
                        size: 200,
                    ))->build();
                    $v->update([
                        'qr_code'          => $result->getString(),
                        'qr_sticker_number' => $v->sticker_number,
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

        $png = (new \App\Services\StudentQrCardImage())->build(
            (string) $user->sr_code,
            (string) $user->name,
            $vehicle->sticker_number,
        );

        $filename = 'QR_Card_' . str_replace([' ', '/', '\\'], '_', (string) $user->sr_code)
            . '_' . str_replace([' ', '/', '\\'], '_', (string) $vehicle->sticker_number) . '.png';

        return response($png, 200, [
            'Content-Type' => 'image/png',
            'Content-Length' => (string) strlen($png),
            // inline, so the card still shows on the page; the filename is
            // what "Save image as" offers when the student right-clicks it.
            'Content-Disposition' => 'inline; filename="' . $filename . '"',
            // The card is redrawn on every request and is cheap to make, so
            // it must never be served from the browser's cache: a cached
            // copy is what made an updated card look like "nothing changed".
            'Cache-Control' => 'no-cache, no-store, must-revalidate',
            'Pragma' => 'no-cache',
            'Expires' => '0',
        ]);
    }

    // ACTION: download the printable QR card as a PDF — the same sheet the
    // Print button shows (logo, university line, the student's name, then
    // the code), so what is printed and what is saved are one document.
    // SECURITY: if the vehicle does not belong to this student, forbidden (403).
    public function downloadPng(Vehicle $vehicle)
    {
        $user = auth()->user();

        if ($vehicle->user_id !== $user->id) {
            abort(403);
        }

        $pdf = (new \App\Services\StudentQrCardPdf())->build(
            (string) $user->sr_code,
            (string) $user->name,
            $vehicle->sticker_number,
        );

        $filename = 'QR_' . str_replace([' ', '/', '\\'], '_', $user->sr_code)
            . '_' . str_replace([' ', '/', '\\'], '_', (string) $vehicle->sticker_number) . '.pdf';

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }
}
