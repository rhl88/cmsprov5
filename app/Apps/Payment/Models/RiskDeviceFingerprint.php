<?php

namespace App\Apps\Payment\Models;

use App\Models\BaseModel;

class RiskDeviceFingerprint extends BaseModel
{
    protected $table = 'app_payment_risk_device_fingerprints';

    public const CREATED_AT = 'create_time';
    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'fingerprint',
        'user_id',
        'client_ip',
        'risk_score',
        'status',
        'first_seen_at',
        'last_seen_at',
    ];

    protected $casts = [
        'user_id' => 'integer',
        'risk_score' => 'integer',
        'status' => 'integer',
        'first_seen_at' => 'datetime:Y-m-d H:i:s',
        'last_seen_at' => 'datetime:Y-m-d H:i:s',
    ];
}
