<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// CAPTURED FRAME MODEL — a "photo" taken by the camera
// (LAGDA-YOLO) while a vehicle passes through the gate. Stored here are the
// image file path + which camera took it and when.
// Used on the "frames" page so the admin/guard can see the camera captures.
//
// A guard can also raise a WARNING on a frame (flagged_at / flagged_by) —
// see the migration that added those columns for why.
class CapturedFrame extends Model
{
    protected $fillable = [
        'camera_name', 'image_path', 'captured_date', 'captured_time',
        'flagged_at', 'flagged_by', 'client_id',
    ];

    protected $casts = [
        'captured_date' => 'date',
        'captured_time' => 'string',
        'flagged_at' => 'datetime',
    ];

    // Whether a guard has raised a warning on this frame. Used by both the
    // guard page (to light the button up) and the admin page (to show the
    // icon beside the picture).
    public function isFlagged(): bool
    {
        return $this->flagged_at !== null;
    }
}
