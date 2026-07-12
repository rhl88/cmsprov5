<?php

namespace App\Apps\Payment\Models;

use App\Models\BaseModel;

class RiskRule extends BaseModel
{
    protected $table = 'app_payment_risk_rules';

    public const CREATED_AT = 'create_time';
    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'project_id',
        'name',
        'type',
        'config',
        'action',
        'priority',
        'status',
    ];

    protected $casts = [
        'config' => 'array',
        'priority' => 'integer',
        'status' => 'integer',
    ];
}
