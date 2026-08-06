<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// MODELO NG ENTRY RECORD — ang "offline" na tala ng pagpasok.
// Tuwing may nag-scan sa Pi kiosk at walang internet, ang kiosk ay nag-iipon
// ng mga "entry record" dito hanggang mag-sync (makonekta) sa server.
// Pagkatapos ma-sync, kokonsumahin ito (magkakaroon ng client_id) para
// hindi maipasok nang dalawang beses.
class EntryRecord extends Model
{
    protected $fillable = [
        'sr_code', 'full_name', 'dept', 'vehicle_type',
        'entry_date', 'entry_time',
        'sticker_no', 'sticker_validity', 'flag_reason',
    ];

    protected $casts = [
        'entry_date' => 'date',
    ];
}