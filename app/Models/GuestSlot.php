<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// GUEST SLOT MODEL — the "slots" reserved for visitors.
// The admin creates them (GUEST-001, GUEST-002, etc.) and each one
// has its own QR code. When a guest arrives, scan that QR.
// Status: available / occupied / deactivated (deactivated = no longer allowed).
class GuestSlot extends Model
{
    protected $fillable = ['slot_code', 'guest_name', 'status', 'qr_code'];
}
