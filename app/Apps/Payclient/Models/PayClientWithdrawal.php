<?php

namespace App\Apps\Payclient\Models;

use App\Models\BaseModel;

class PayClientWithdrawal extends BaseModel
{
    protected $table = 'app_payclient_withdrawals';

    public const CREATED_AT = 'create_time';
    public const UPDATED_AT = 'update_time';

    public const STATUS_PENDING = 0;
    public const STATUS_APPROVED = 1;
    public const STATUS_TRANSFERRED = 2;
    public const STATUS_REJECTED = 3;

    protected $fillable = [
        'withdrawal_no',
        'amount',
        'fee_amount',
        'real_amount',
        'status',
        'review_remark',
    ];

    protected $casts = [
        'amount' => 'float',
        'fee_amount' => 'float',
        'real_amount' => 'float',
        'status' => 'integer',
    ];
}
