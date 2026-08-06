<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\GuestSlot;
use Illuminate\Support\Facades\Log;

// CONTROLLER NG TEMP QR CODE / GUEST SLOTS (Admin)
// Dito hinahawakan ang mga GUEST SLOT — ang mga inilalaang pwesto para sa
// mga bisita (GUEST-001, GUEST-002, ...). Bawat slot ay may sariling QR.
// AKSIYON dito: i-assign ang pangalan ng bisita sa slot (magiging OCCUPIED),
// i-return sa EMPTY, i-deactivate (burahin ang QR), i-reactivate, at i-print lahat.
class TempQrcodeController extends Controller
{
    // Main page: listahan ng lahat ng guest slots (searchable).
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

    // AKSIYON: i-assign ang isang bisita sa isang EMPTY slot.
    // Ang naka-imbak na QR (SVG text) ay iko-convert sa base64 para
    // maipakita sa browser bilang larawan.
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

    // AKSIYON: balik sa EMPTY ang slot (aalisin ang pangalan ng bisita).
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

    // AKSIYON: i-deactivate ang slot (hindi na magagamit ang QR nito sa gate).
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

    // AKSIYON: i-reactivate ang isang deactivated slot (bumalik sa OCCUPIED).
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

    // AKSIYON: i-print lahat ng QR ng lahat ng slots (print-friendly page).
    public function printAll()
    {
        $slots = GuestSlot::orderBy('slot_code')->get();

        return view('auth.admin_qr_print', compact('slots'));
    }
}
