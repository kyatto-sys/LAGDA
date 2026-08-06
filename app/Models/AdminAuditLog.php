<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// MODELO NG AUDIT LOG — ito ang "talaan ng ginawa ng admin".
// Tuwing may ginagawang action ang admin (mag-delete, mag-approve, atbp.),
// may record na nililikha dito para malaman kung sino, kailan, at ano ang ginawa.
// Parang "CCTV footage" ng mga hakbang ng admin — para ma-trace kung may mali.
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
