<?php

namespace App\Apps\Payment\Models;

use App\Models\BaseModel;

class NotifyTemplate extends BaseModel
{
    protected $table = 'app_payment_notify_templates';

    public const CREATED_AT = 'create_time';
    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'type',
        'name',
        'content',
        'status',
    ];

    protected $casts = [
        'content' => 'array',
        'status' => 'integer',
    ];
}
