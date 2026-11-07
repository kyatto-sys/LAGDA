<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\GuestSlot;
use App\Services\GuestQrPdf;
use Illuminate\Support\Facades\Log;

// TEMP QR CODE / GUEST SLOTS CONTROLLER (Admin)
// Here the GUEST SLOTS are handled — the reserved slots for
// visitors (GUEST-001, GUEST-002, ...). Each slot has its own QR.
// ACTIONS here: assign a visitor's name to a slot (becomes OCCUPIED),
// return to EMPTY, deactivate (delete the QR), reactivate, and print all.
class TempQrcodeController extends Controller
{
    // Main page: list of all guest slots (searchable).
    public function index(Request $request)
    {
        $slots = GuestSlot::when($request->search, function ($q) use ($request) {
                // Every column the table shows: the guest's name, the
                // vehicle plate number, the slot code, and the status
                // badge (so "occupied" or "deactivated" finds the slots
                // in that state).
                $q->where('guest_name', 'like', "%{$request->search}%")
                  ->orWhere('plate_number', 'like', "%{$request->search}%")
                  ->orWhere('slot_code', 'like', "%{$request->search}%")
                  ->orWhere('status', 'like', "%{$request->search}%");
            })
            ->orderBy('slot_code')
            ->get();

        return view('auth.admin_qr', compact('slots'));
    }

    // ACTION: assign a visitor to an EMPTY slot.
    // The stored QR (SVG text) is converted to base64 so it
    // can be displayed in the browser as an image.
    // The plate is REQUIRED exactly like the name: this pass only exists
    // for a VEHICLE at the gate, and the guard matches the plate on the
    // card to the vehicle that just scanned it. Stored uppercased so
    // "abc-123" and "ABC-123" never read as two different vehicles.
    public function assign(Request $request)
    {
        $request->validate([
            'first_name'   => 'required|string|max:255|regex:/^[a-zA-Z\s]+$/',
            'last_name'    => 'required|string|max:255|regex:/^[a-zA-Z\s]+$/',
            'plate_number' => 'required|string|min:6|max:7',
            'slot_id'      => 'required|exists:guest_slots,id',
        ]);

        $slot = GuestSlot::findOrFail($request->slot_id);

        if ($slot->status !== 'EMPTY') {
            return back()->with('error', 'Selected slot is already occupied.');
        }

        $fullName = trim($request->first_name . ' ' . $request->last_name);

        $slot->update([
            'first_name'   => $request->first_name,
            'last_name'    => $request->last_name,
            'guest_name'   => $fullName,        // kept so Pi/guard logic ($slot->guest_name as full_name) is unchanged
            'plate_number' => strtoupper(trim($request->plate_number)),
            'status'       => 'OCCUPIED',
        ]);

        $dataUri = $slot->qr_code
            ? 'data:image/svg+xml;base64,' . base64_encode($slot->qr_code)
            : null;

        return back()->with([
            'assigned_slot'     => $slot->slot_code,
            'assigned_qr'       => $dataUri,
            'assigned_name'     => $fullName,
            'assigned_first_name' => $request->first_name,
            'assigned_last_name'  => $request->last_name,
            'assigned_plate'    => $slot->plate_number,
        ]);
    }

    // ACTION: return the slot to EMPTY (removes the visitor's name and plate).
    public function destroy($id)
    {
        try {
            $slot = GuestSlot::findOrFail($id);
            $slot->update(['guest_name' => null, 'plate_number' => null, 'status' => 'EMPTY']);
            return back()->with('success', 'Slot returned to EMPTY.');
        } catch (\Throwable $e) {
            return back()->with('error', 'Failed to return slot.');
        }
    }

    // ACTION: deactivate the slot (its QR can no longer be used at the gate).
    public function deactivate($id)
    {
        try {
            $slot = GuestSlot::findOrFail($id);

            if ($slot->status !== 'OCCUPIED') {
                return back()->with('error', 'Only occupied slots can be deactivated.');
            }

            $slot->update(['status' => 'DEACTIVATED', 'guest_name' => null, 'plate_number' => null]);

            return back()->with('success', $slot->slot_code . ' has been deactivated.');
        } catch (\Throwable $e) {
            Log::error('Guest QR deactivation failed for slot ' . $slot->slot_code . ': ' . $e->getMessage());
            return back()->with('error', 'Failed to deactivate slot.');
        }
    }

    // ACTION: reactivate a deactivated slot (back to EMPTY and available for assignment).
    public function reactivate($id)
    {
        try {
            $slot = GuestSlot::findOrFail($id);

            if ($slot->status !== 'DEACTIVATED') {
                return back()->with('error', 'Only deactivated slots can be reactivated.');
            }

            $slot->update(['status' => 'EMPTY', 'guest_name' => null, 'plate_number' => null]);

            return back()->with('success', $slot->slot_code . ' has been reactivated and is ready for use.');
        } catch (\Throwable $e) {
            Log::error('Guest QR reactivation failed for slot ' . $slot->slot_code . ': ' . $e->getMessage());
            return back()->with('error', 'Failed to reactivate slot.');
        }
    }

    // ACTION: print the QRs of all slots — handed back as a PDF, the same way
    // the registration form prints. This used to render a print-friendly web
    // page, so "Print All QR Codes" landed the admin on a website instead of a
    // document; the browser's own print dialog now takes over the sheet itself.
    public function printAll()
    {
        $slots = GuestSlot::orderBy('slot_code')->get();

        if ($slots->isEmpty()) {
            return redirect()->back()->with('error', 'There are no guest slots to print.');
        }

        try {
            $pdf = (new GuestQrPdf())->fill($slots->all());
        } catch (\Throwable $e) {
            Log::error('Failed to build guest QR sheet: ' . $e->getMessage());

            return redirect()->back()->with('error', 'Failed to build the guest QR sheet.');
        }

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="guest-qr-codes.pdf"',
        ]);
    }
}
