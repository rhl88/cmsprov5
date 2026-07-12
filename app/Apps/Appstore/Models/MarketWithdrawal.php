<?php

namespace App\Apps\Appstore\Models;

use DateTimeInterface;
use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MarketWithdrawal extends BaseModel
{
    protected $table = 'app_appstore_withdrawals';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'developer_id',
        'amount',
        'account_type',
        'account_name',
        'account_no',
        'bank_name',
        'bank_branch',
        'status',
        'reviewer_id',
        'review_time',
        'review_remark',
        'transfer_no',
        'transfer_time',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'status' => 'integer',
        'review_time' => 'datetime:Y-m-d H:i:s',
        'transfer_time' => 'datetime:Y-m-d H:i:s',
        'create_time' => 'datetime:Y-m-d H:i:s',
        'update_time' => 'datetime:Y-m-d H:i:s',
    ];

    protected function serializeDate(DateTimeInterface $date): string
    {
        return $date->format('Y-m-d H:i:s');
    }

    public function developer(): BelongsTo
    {
        return $this->belongsTo(MarketDeveloper::class, 'developer_id');
    }
}
