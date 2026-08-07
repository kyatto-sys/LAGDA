<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// CAPTURED FRAME MODEL — a "photo" taken by the camera
// (LAGDA-YOLO) while a vehicle passes through the gate. Stored here are the
// image file path + which camera took it and when.
// Used on the "frames" page so the admin/guard can see the camera captures.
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
