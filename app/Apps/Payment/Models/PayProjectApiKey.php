<?php

namespace App\Apps\Payment\Models;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PayProjectApiKey extends BaseModel
{
    protected $table = 'app_payment_project_api_keys';

    public const CREATED_AT = 'create_time';
    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'project_id',
        'name',
        'api_key',
        'api_secret',
        'allowed_ips',
        'last_used_at',
        'expired_at',
        'status',
    ];

    protected $casts = [
        'allowed_ips' => 'array',
        'last_used_at' => 'datetime:Y-m-d H:i:s',
        'expired_at' => 'datetime:Y-m-d H:i:s',
        'status' => 'integer',
    ];

    protected $hidden = [
        'api_secret',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(PayProject::class, 'project_id');
    }
}
