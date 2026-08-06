<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

// MODELO NG MGA ADMIN (mga officer/admin ng sistema).
// Ito ang "representasyon" ng `admins` table sa database — bawat row sa
// table na iyon ay isang object ng Admin na ito.
//
// Lahat ng model na may "Authenticatable" ay ibig sabihin ang gumagamit
// nito ay PWDENG mag-login (may email + password, may session).
class Admin extends Authenticatable
{
    use Notifiable;

    // Saan nakatingin ang model na ito sa database (table name).
    protected $table = 'admins';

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