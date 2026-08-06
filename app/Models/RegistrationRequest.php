<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// MODELO NG REGISTRATION REQUEST — ang "application" ng estudyante
// para magrehistro ng sasakyan o mag-renew ng sticker.
// Kapag nag-upload ang estudyante ng requirements (documents) at nag-submit,
// ito ay mapupunta sa admin para i-review at i-approve/reject.
class RegistrationRequest extends Model
{
    // user_id: sinong estudyante ang nag-apply
    // type: 'registration' o 'renewal'
    // status: 'pending' / 'approved' / 'rejected'
    // documents: array ng mga file path ng requirements
    // form_data: array ng mga isinagot sa form (naka-JSON sa database)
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