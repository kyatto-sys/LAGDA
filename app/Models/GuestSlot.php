<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// MODELO NG GUEST SLOT — ang mga "pwesto" na inilalaan para sa bisita.
// Ang admin ang gumagawa nito (GUEST-001, GUEST-002, atbp.) at bawat isa
// ay may sariling QR code. Kapag may guest na dumating, i-scan ang QR na iyon.
// Status: available / occupied / deactivated (deactivated = hindi na pwede).
class GuestSlot extends Model
{
    protected $fillable = ['slot_code', 'guest_name', 'status', 'qr_code'];
}
