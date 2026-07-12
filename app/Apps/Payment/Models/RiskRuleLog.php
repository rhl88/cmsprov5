<?php

namespace App\Apps\Payment\Models;

use App\Models\BaseModel;

class RiskRuleLog extends BaseModel
{
    protected $table = 'app_payment_risk_rule_logs';

    public const CREATED_AT = 'create_time';
    public const UPDATED_AT = null;

    protected $fillable = [
        'rule_id',
        'order_id',
        'action',
        'result',
        'client_ip',
    ];

    protected $casts = [
        'rule_id' => 'integer',
        'order_id' => 'integer',
        'result' => 'array',
    ];
}
