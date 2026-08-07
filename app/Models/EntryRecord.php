<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// ENTRY RECORD MODEL — the "offline" entry log.
// Whenever someone scans at the Pi kiosk and there is no internet, the kiosk accumulates
// "entry records" here until it syncs (reconnects) with the server.
// After syncing, it is consumed (gets a client_id) so it
// cannot be inserted twice.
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