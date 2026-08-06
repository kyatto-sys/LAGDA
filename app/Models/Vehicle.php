<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// MODELO NG VEHICLE — ang mga rehistradong sasakyan ng mga estudyante.
// Bawat sasakyan ay may sticker number (kung ano ang naka-print sa sticker),
// plate number, QR code (para sa scanning), at validity date.
// Ang status: pending / approved / rejected / expired (kung lampas na sa valid_until).
class Vehicle extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id', 'vehicle_type', 'sticker_number', 'plate_number',
        'model', 'color', 'status', 'qr_code', 'valid_until',
    ];

    protected $casts = [
        'valid_until' => 'date',
    ];

    public function user(): BelongsTo
    {
        // Ang may-ari ng sasakyan (ang estudyante).
        return $this->belongsTo(User::class);
    }

    // Tingnan kung lampas na sa validity date ang sasakyan.
    public function isExpired(): bool
    {
        return $this->valid_until && $this->valid_until->isPast();
    }

    // "Accessor" — ang actual na status na ipapakita:
    // expired muna kung lampas na ang petsa, kundi ang naka-save na status.
    public function getEffectiveStatusAttribute(): string
    {
        if ($this->isExpired()) {
            return 'expired';
        }

        return $this->status ?? 'pending';
    }
}
