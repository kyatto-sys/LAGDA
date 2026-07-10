<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GuestSlot extends Model
{
    protected $fillable = ['slot_code', 'guest_name', 'status', 'qr_code'];
}
