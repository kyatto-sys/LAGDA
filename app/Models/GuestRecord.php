<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GuestRecord extends Model
{
    protected $fillable = [
        'full_name', 'qr_code', 'entry_date', 'entry_time',
    ];

    protected $casts = [
        'entry_date' => 'date',
    ];
}