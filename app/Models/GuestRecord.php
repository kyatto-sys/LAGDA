<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// MODELO NG GUEST RECORD — tala ng pagpasok ng isang GUEST (bisita).
// Hiwalay ito sa estudyante kasi walang SR code ang bisita — ang "qr_code"
// ang nag-iisang susi nito (hal. `guest|GUEST-001`).
class GuestRecord extends Model
{
    protected $fillable = [
        'full_name', 'qr_code', 'entry_date', 'entry_time',
    ];

    protected $casts = [
        'entry_date' => 'date',
    ];
}