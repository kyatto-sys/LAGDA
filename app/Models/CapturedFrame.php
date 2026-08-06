<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// MODELO NG CAPTURED FRAME — isang "larawan" na nakuha ng camera
// (LAGDA-YOLO) habang dumadaan ang sasakyan sa gate. Iniimbak dito ang
// file path ng larawan + kung anong camera at kailan ito nakuha.
// Ginagamit ito sa "frames" page para makita ng admin/guard ang kuha ng camera.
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
