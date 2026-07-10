<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\GuestSlot;
use Illuminate\Support\Facades\Log;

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

        $dataUri = $slot->qr_code
            ? 'data:image/svg+xml;base64,' . base64_encode($slot->qr_code)
            : null;

        return back()->with([
            'assigned_slot' => $slot->slot_code,
            'assigned_qr' => $dataUri,
            'assigned_name' => $request->guest_name,
        ]);
    }

    public function destroy($id)
    {
        try {
            $slot = GuestSlot::findOrFail($id);
            $slot->update(['guest_name' => null, 'status' => 'EMPTY']);
            return back()->with('success', 'Slot returned to EMPTY.');
        } catch (\Throwable $e) {
            return back()->with('error', 'Failed to return slot.');
        }
    }

    public function deactivate($id)
    {
        try {
            $slot = GuestSlot::findOrFail($id);

            if ($slot->status !== 'OCCUPIED') {
                return back()->with('error', 'Only occupied slots can be deactivated.');
            }

            $slot->update(['status' => 'DEACTIVATED', 'guest_name' => null]);

            return back()->with('success', $slot->slot_code . ' has been deactivated.');
        } catch (\Throwable $e) {
            Log::error('Guest QR deactivation failed for slot ' . $slot->slot_code . ': ' . $e->getMessage());
            return back()->with('error', 'Failed to deactivate slot.');
        }
    }

    public function reactivate($id)
    {
        try {
            $slot = GuestSlot::findOrFail($id);

            if ($slot->status !== 'DEACTIVATED') {
                return back()->with('error', 'Only deactivated slots can be reactivated.');
            }

            $slot->update(['status' => 'OCCUPIED']);

            return back()->with('success', $slot->slot_code . ' has been reactivated.');
        } catch (\Throwable $e) {
            Log::error('Guest QR reactivation failed for slot ' . $slot->slot_code . ': ' . $e->getMessage());
            return back()->with('error', 'Failed to reactivate slot.');
        }
    }

    public function printAll()
    {
        $slots = GuestSlot::orderBy('slot_code')->get();

        return view('auth.admin_qr_print', compact('slots'));
    }
}
