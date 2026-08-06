<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Factories\HasFactory;

// MODELO NG GUARD — ang tauhan sa gate na nagbabantay at nag-scan ng QR.
// May sariling login account ito (hiwalay sa admin at sa student),
// kaya nakakagamit ito ng guard_login page at ng guard_scan_qr page.
class Guard extends Authenticatable
{
    use HasFactory, Notifiable;

    // Table name: `guards` (hiwalay na table sa `users` at `admins`).
    protected $table = 'guards';

    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];
}
