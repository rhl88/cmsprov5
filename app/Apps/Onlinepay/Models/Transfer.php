<?php

namespace App\Apps\Onlinepay\Models;

use App\Models\BaseModel;

class Transfer extends BaseModel
{
    protected $table = 'app_onlinepay_transfers';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'transfer_no',
        'out_batch_no',
        'out_detail_no',
        'appid',
        'openid',
        'amount',
        'transfer_remark',
        'user_name',
        'status',
        'channel_batch_id',
        'channel_detail_id',
        'fail_reason',
        'success_time',
    ];

    protected $casts = [
        'amount' => 'float',
        'status' => 'integer',
        'success_time' => 'datetime:Y-m-d H:i:s',
        'create_time' => 'datetime:Y-m-d H:i:s',
        'update_time' => 'datetime:Y-m-d H:i:s',
    ];
}