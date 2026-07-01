<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\GuestSlot;
use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Writer\SvgWriter;
use Illuminate\Support\Facades\Storage;

class TempQrcodeController extends Controller
{
    public function index(Request $request)
    {
        $slots = GuestSlot::when($request->search, function ($q) use ($request) {
                $q->where('guest_name', 'like', "%{$request->search}%")
                  ->orWhere('slot_code', 'like', "%{$request->search}%");
            })
            ->orderBy('slot_code')
            ->paginate(6)
            ->withQueryString();

        return view('auth.admin_qr', compact('slots'));
    }

    public function assign(Request $request)
    {
        $request->validate([
            'guest_name' => 'required|string|max:255',
            'slot_id'    => 'required|exists:guest_slots,id',
        ]);

        $slot = GuestSlot::findOrFail($request->slot_id);

        if ($slot->status !== 'EMPTY') {
            return back()->with('error', 'Selected slot is already occupied.');
        }

        $slot->update([
            'guest_name' => $request->guest_name,
            'status' => 'OCCUPIED',
        ]);

        try {
            $publicUrl = $this->publicUrlForSlot($slot->slot_code);
            $result = (new Builder(
                data: $publicUrl,
                writer: new SvgWriter(),
                size: 200,
            ))->build();

            $this->storeSvgFile($slot->slot_code, $result->getString());

            return back()->with([
                'assigned_slot' => $slot->slot_code,
                'assigned_qr' => $result->getDataUri(),
                'assigned_name' => $request->guest_name,
                'guest_qr_url' => $publicUrl,
            ]);
        } catch (\Throwable $e) {
            return back()->with('error', 'Failed to generate QR code. Please try again.');
        }
    }

    public function destroy($id)
    {
        try {
            $slot = GuestSlot::findOrFail($id);
            $slot->update(['guest_name' => null, 'status' => 'EMPTY']);
            return back()->with('success', 'Slot cleared.');
        } catch (\Throwable $e) {
            return back()->with('error', 'Failed to clear slot.');
        }
    }

    public function qrSvg($slotCode)
    {
        try {
            $path = 'guest_qr/' . $slotCode . '.svg';
            if (Storage::disk('public')->exists($path)) {
                return response(Storage::disk('public')->get($path), 200, ['Content-Type' => 'image/svg+xml']);
            }

            $publicUrl = $this->publicUrlForSlot($slotCode);
            $result = (new Builder(
                data: $publicUrl,
                writer: new SvgWriter(),
                size: 200,
            ))->build();

            $this->storeSvgFile($slotCode, $result->getString());

            return response($result->getString(), 200, ['Content-Type' => 'image/svg+xml']);
        } catch (\Throwable $e) {
            abort(404, 'QR code not found.');
        }
    }

    public static function publicUrlForSlot($slotCode)
    {
        return url('/guest-qr/' . $slotCode);
    }

    public static function storeSvgFile($slotCode, $svgContent)
    {
        Storage::disk('public')->put('guest_qr/' . $slotCode . '.svg', $svgContent);
    }

    public static function generateAndStoreAll()
    {
        if (!is_dir(storage_path('app/public/guest_qr'))) {
            mkdir(storage_path('app/public/guest_qr'), 0755, true);
        }

        $codes = GuestSlot::pluck('slot_code');
        foreach ($codes as $code) {
            $publicUrl = self::publicUrlForSlot($code);
            $result = (new Builder(
                data: $publicUrl,
                writer: new SvgWriter(),
                size: 200,
            ))->build();
            self::storeSvgFile($code, $result->getString());
        }
    }
}
