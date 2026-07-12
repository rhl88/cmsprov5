<?php

namespace App\Apps\Payment\Models;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PayWithdrawal extends BaseModel
{
    protected $table = 'app_payment_withdrawals';

    public const CREATED_AT = 'create_time';
    public const UPDATED_AT = 'update_time';

    public const STATUS_PENDING = 0;
    public const STATUS_APPROVED = 1;
    public const STATUS_TRANSFERRED = 2;
    public const STATUS_REJECTED = 3;

    protected $fillable = [
        'withdrawal_no',
        'project_id',
        'amount',
        'fee_amount',
        'real_amount',
        'bank_name',
        'bank_branch',
        'bank_account',
        'bank_holder',
        'status',
        'review_remark',
        'reviewed_at',
        'transferred_at',
    ];

    protected $casts = [
        'amount' => 'float',
        'fee_amount' => 'float',
        'real_amount' => 'float',
        'status' => 'integer',
        'reviewed_at' => 'datetime:Y-m-d H:i:s',
        'transferred_at' => 'datetime:Y-m-d H:i:s',
    ];

    protected $hidden = [
        'bank_account',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(PayProject::class, 'project_id');
    }
}
