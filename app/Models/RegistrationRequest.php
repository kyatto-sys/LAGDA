<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RegistrationRequest extends Model
{
    protected $fillable = [
        'user_id',
        'type',
        'status',
        'documents',
    ];

    protected $casts = [
        'documents' => 'array', // auto converts JSON to array and back
    ];

    // Each request belongs to a user (student)
    public function user()
    {
        return $this->belongsTo(User::class);
    }
}