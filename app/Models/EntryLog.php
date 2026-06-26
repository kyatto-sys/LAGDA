<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EntryLog extends Model
{
    protected $fillable = [
        'sr_code', 'full_name', 'department', 'vehicle_type',
        'flag_reason', 'is_flagged', 'scanned_at',
    ];

    protected $casts = [
        'is_flagged' => 'boolean',
        'scanned_at' => 'datetime',
    ];

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class, 'sr_code', 'user_id');
    }
}
