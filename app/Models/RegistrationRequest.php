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
        'form_data',
    ];

    protected $casts = [
        'documents' => 'array',
        'form_data' => 'array',
    ];

    // Each request belongs to a user (student)
    public function user()
    {
        return $this->belongsTo(User::class);
    }
}