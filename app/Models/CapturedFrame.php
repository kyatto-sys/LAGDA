<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CapturedFrame extends Model
{
    protected $fillable = [
        'camera_name', 'image_path', 'captured_date', 'captured_time',
    ];

    protected $casts = [
        'captured_date' => 'date',
        'captured_time' => 'string',
    ];
}
