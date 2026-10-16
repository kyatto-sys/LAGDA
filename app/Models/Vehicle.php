<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

// VEHICLE MODEL — the registered vehicles of the students.
// Each vehicle has a sticker number (what is printed on the sticker),
// plate number, QR code (for scanning), and validity date.
// Status: pending / approved / rejected / expired (when past valid_until).
class Vehicle extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id', 'vehicle_type', 'sticker_number', 'plate_number',
        'model', 'color', 'status', 'qr_code', 'qr_sticker_number', 'qr_payload', 'valid_until',
    ];

    protected $casts = [
        'valid_until' => 'date',
        'sticker_reminder_sent_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        // The owner of the vehicle (the student).
        return $this->belongsTo(User::class);
    }

    // Check if the vehicle is past its validity date.
    public function isExpired(): bool
    {
        return $this->valid_until && $this->valid_until->isPast();
    }

    // "Accessor" — the actual status to display:
    // expired first if the date has passed, otherwise the saved status.
    public function getEffectiveStatusAttribute(): string
    {
        if ($this->isExpired()) {
            return 'expired';
        }

        return $this->status ?? 'pending';
    }
}
