<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;

// ENTRY LOG MODEL — the "online log" of student/guest entries.
// This is what the guard views in the browser (guard_records) and receives
// from the Pi kiosk via /api/sync. The real-time data comes from here.
// (Different from EntryRecord, which is the "record" from the offline kiosk.)
class EntryLog extends Model
{
    protected $fillable = [
        'sr_code', 'full_name', 'department', 'vehicle_type',
        'sticker_number',
        'flag_reason', 'is_flagged', 'scanned_at',
        'source', 'consumed_at', 'client_id',
    ];

    protected $casts = [
        'is_flagged' => 'boolean',
        'scanned_at' => 'datetime',
        'consumed_at' => 'datetime',
    ];

    // RELATIONSHIP: this entry log is about a student (User),
    // looked up by sr_code (not id — so "sr_code" is the key).
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sr_code', 'sr_code');
    }

    // RELATIONSHIP: get the student's vehicle through this log
    // (goes through User first — "has one through" = only one result).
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
