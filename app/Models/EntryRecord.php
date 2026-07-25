<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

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