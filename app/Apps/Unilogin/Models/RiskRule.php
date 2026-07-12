<?php

namespace App\Apps\Unilogin\Models;

use App\Models\BaseModel;

class RiskRule extends BaseModel
{
    protected $table = 'app_unilogin_risk_rules';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'rule_code',
        'rule_name',
        'rule_type',
        'conditions',
        'action',
        'priority',
        'status',
    ];

    protected $casts = [
        'conditions' => 'array',
        'priority' => 'integer',
        'status' => 'integer',
    ];
}
