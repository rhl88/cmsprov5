<?php

namespace App\Apps\Payment\Models;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NotifyRecord extends BaseModel
{
    protected $table = 'app_payment_notify_records';

    public const CREATED_AT = 'create_time';
    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'type',
        'project_id',
        'order_no',
        'url',
        'content',
        'status',
        'retry_count',
        'max_retry',
        'next_retry_at',
        'response',
    ];

    protected $casts = [
        'content' => 'array',
        'status' => 'integer',
        'retry_count' => 'integer',
        'max_retry' => 'integer',
        'next_retry_at' => 'datetime:Y-m-d H:i:s',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(PayProject::class, 'project_id');
    }
}
