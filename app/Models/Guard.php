<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Factories\HasFactory;

// GUARD MODEL — the gate personnel who watches over and scans QRs.
// Has its own login account (separate from admin and student),
// so it can use the guard_login page and the guard_scan_qr page.
class Guard extends Authenticatable
{
    use HasFactory, Notifiable;

    // Table name: `guards` (separate table from `users` and `admins`).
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
