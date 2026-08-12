<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// GUEST RECORD MODEL - entry log of a GUEST (visitor).
// Separate from the student because the visitor has no SR code - the "qr_code"
// is its only key (e.g. `guest|GUEST-001`).
class GuestRecord extends Model
{
    protected $fillable = [
        'full_name', 'qr_code', 'entry_date', 'entry_time', 'client_id',
    ];

    protected $casts = [
        'entry_date' => 'date',
    ];
}
