<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// GUEST SLOT MODEL — the "slots" reserved for visitors.
// The admin creates them (GUEST-001, GUEST-002, etc.) and each one
// has its own QR code. When a guest arrives, scan that QR.
// Status: available / occupied / deactivated (deactivated = no longer allowed).
// Each assigned slot also carries the visitor's vehicle plate number —
// the guard matches the plate against the vehicle at the gate.
class GuestSlot extends Model
{
    protected $fillable = ['slot_code', 'first_name', 'last_name', 'guest_name', 'plate_number', 'status', 'qr_code'];
}
