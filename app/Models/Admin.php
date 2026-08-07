<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

// ADMIN MODEL — the officers/admins of the system.
// This is the "representation" of the `admins` table in the database — each row in
// that table is an object of this Admin model.
//
// Any model that uses "Authenticatable" means its users
// CAN log in (has email + password, has a session).
class Admin extends Authenticatable
{
    use Notifiable;

    // Where this model looks in the database (table name).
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