<?php

namespace App\Apps\CmsproIplocation\Models;

use App\Models\BaseModel;

class IpLocationLog extends BaseModel
{
    protected $table = 'app_cmspro_iplocation_logs';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = null;

    protected $fillable = [
        'ip',
        'country',
        'region',
        'province',
        'city',
        'isp',
        'version',
        'source',
        'user_id',
    ];

    protected $casts = [
        'create_time' => 'datetime:Y-m-d H:i:s',
    ];
}
