<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;

// MODELO NG ENTRY LOG — ang "online log" ng pagpasok ng estudyante/guest.
// Ito ang tinitignan ng guard sa browser (guard_records) at tinatanggap
// mula sa Pi kiosk via /api/sync. Dito nanggagaling ang data ng real-time.
// (Iba ito sa EntryRecord na siyang "record" na galing sa offline kiosk.)
class EntryLog extends Model
{
    protected $fillable = [
        'sr_code', 'full_name', 'department', 'vehicle_type',
        'flag_reason', 'is_flagged', 'scanned_at',
        'source', 'consumed_at', 'client_id',
    ];

    protected $casts = [
        'is_flagged' => 'boolean',
        'scanned_at' => 'datetime',
        'consumed_at' => 'datetime',
    ];

    // RELASYON: ang entry log na ito ay tungkol sa isang estudyante (User),
    // hinahanap sa pamamagitan ng sr_code (hindi id — kaya ang "sr_code" ang susi).
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sr_code', 'sr_code');
    }

    // RELASYON: makuha ang sasakyan ng estudyante sa pamamagitan ng log na ito
    // (dumadaan muna sa User — "has one through" = isa lang ang resulta).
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
