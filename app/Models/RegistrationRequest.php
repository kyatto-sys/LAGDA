<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// REGISTRATION REQUEST MODEL — the student's "application"
// to register a vehicle or renew a sticker.
// When the student uploads the requirements (documents) and submits,
// it goes to the admin for review and approval/rejection.
class RegistrationRequest extends Model
{
    // user_id: which student applied
    // type: 'registration' or 'renewal'
    // status: 'pending' / 'approved' / 'rejected'
    // documents: array of file paths of the requirements
    // form_data: array of the form answers (stored as JSON in the database)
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