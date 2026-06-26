<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EntryRecord extends Model
{
    protected $fillable = [
        'sr_code', 'full_name', 'dept', 'vehicle_type',
        'entry_date', 'entry_time', 'entry_status',
        'sticker_no', 'sticker_validity',
    ];

    protected $casts = [
        'entry_date' => 'date',
    ];
}