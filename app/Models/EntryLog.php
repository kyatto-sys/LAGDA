<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;

class EntryLog extends Model
{
    protected $fillable = [
        'sr_code', 'full_name', 'department', 'vehicle_type',
        'flag_reason', 'is_flagged', 'scanned_at',
        'source', 'consumed_at',
    ];

    protected $casts = [
        'is_flagged' => 'boolean',
        'scanned_at' => 'datetime',
        'consumed_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sr_code', 'sr_code');
    }

    public function vehicle(): HasOneThrough
    {
        return $this->hasOneThrough(
            Vehicle::class,
            User::class,
            'sr_code',
            'user_id',
            'sr_code',
            'id',
        );
    }
}
