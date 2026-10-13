<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// DENIED ENTRY MODEL — a student who was refused at the gate.
//
// NOT an entry: this student did not come in. These rows never enter the entry
// pipeline (entry_records, entry_logs) and must not — see the migration that
// created this table for what happens if a refused scan ends up in entry_logs.
//
// Every row here is a refusal worth a look, so there is no is_flagged column.
// What can be done with one is decided at the edges: the admin reads it, and
// the student fixes the underlying sticker, registration or coding day.
class DeniedEntry extends Model
{
    protected $fillable = [
        'client_id',
        'sr_code', 'full_name', 'department', 'vehicle_type',
        'sticker_no', 'flag_reason', 'denied_at', 'cleared_at',
    ];

    protected $casts = [
        'denied_at' => 'datetime',
        'cleared_at' => 'datetime',
    ];

    /**
     * Refusals an admin has not dealt with yet.
     *
     * Cleared rows stay in the table — a refusal is the record of somebody
     * being turned away and is not the admin's to erase — they just stop being
     * something to look at.
     */
    public function scopeOutstanding($query)
    {
        return $query->whereNull('cleared_at');
    }
}