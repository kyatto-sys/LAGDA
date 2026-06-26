<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\GuestSlot;
use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Writer\SvgWriter;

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

        $result = (new Builder(
            data: $slot->slot_code,
            writer: new SvgWriter(),
            size: 200,
        ))->build();

        return back()->with([
            'assigned_slot' => $slot->slot_code,
            'assigned_qr' => $result->getDataUri(),
            'assigned_name' => $request->guest_name,
        ]);
    }

    public function destroy($id)
    {
        $slot = GuestSlot::findOrFail($id);
        $slot->update(['guest_name' => null, 'status' => 'EMPTY']);
        return back()->with('success', 'Slot cleared.');
    }

    public function qrSvg($slotCode)
    {
        $result = (new Builder(
            data: $slotCode,
            writer: new SvgWriter(),
            size: 200,
        ))->build();

        return response($result->getString(), 200, ['Content-Type' => 'image/svg+xml']);
    }
}
