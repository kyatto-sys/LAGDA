<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// AUDIT LOG MODEL — this is the "record of what the admin did".
// Whenever the admin performs an action (delete, approve, etc.),
// a record is created here to know who, when, and what was done.
// Like "CCTV footage" of the admin's steps — to trace if something went wrong.
class AdminAuditLog extends Model
{
    protected $fillable = [
        'admin_id',
        'admin_name',
        'action',
        'description',
        'target_type',
        'target_id',
    ];
}
