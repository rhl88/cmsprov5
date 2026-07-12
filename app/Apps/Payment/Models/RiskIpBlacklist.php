<?php

namespace App\Apps\Payment\Models;

use App\Models\BaseModel;

class RiskIpBlacklist extends BaseModel
{
    protected $table = 'app_payment_risk_ip_blacklist';

    public const CREATED_AT = 'create_time';
    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'project_id',
        'ip',
        'type',
        'reason',
        'expired_at',
        'status',
    ];

    protected $casts = [
        'project_id' => 'integer',
        'type' => 'integer',
        'expired_at' => 'datetime:Y-m-d H:i:s',
        'status' => 'integer',
    ];
}
