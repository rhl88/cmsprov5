<?php

namespace App\Apps\Payment\Models;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class PayProject extends BaseModel
{
    protected $table = 'app_payment_projects';

    public const CREATED_AT = 'create_time';
    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'code',
        'name',
        'description',
        'notify_url',
        'callback_url',
        'ip_whitelist',
        'rate_limit',
        'fee_rate',
        'fee_type',
        'fixed_fee',
        'total_settlement',
        'total_withdrawn',
        'available_balance',
        'bank_name',
        'bank_branch',
        'bank_account',
        'bank_holder',
        'status',
        'contact_name',
        'contact_email',
        'contact_phone',
        'app_description',
        'review_status',
        'review_remark',
        'reviewed_at',
        'apply_key',
        'apply_secret',
    ];

    protected $casts = [
        'ip_whitelist' => 'array',
        'rate_limit' => 'integer',
        'fee_rate' => 'float',
        'fee_type' => 'integer',
        'fixed_fee' => 'float',
        'total_settlement' => 'float',
        'total_withdrawn' => 'float',
        'available_balance' => 'float',
        'status' => 'integer',
        'review_status' => 'integer',
        'reviewed_at' => 'datetime:Y-m-d H:i:s',
    ];

    protected $hidden = [
        'apply_secret',
    ];

    public function channels(): BelongsToMany
    {
        return $this->belongsToMany(PayChannel::class, 'app_payment_project_channels', 'project_id', 'channel_id')
            ->withPivot(['config', 'rate', 'daily_limit', 'single_min', 'single_max', 'status'])
            ->withTimestamps('create_time', 'update_time');
    }

    public function apiKeys(): HasMany
    {
        return $this->hasMany(PayProjectApiKey::class, 'project_id');
    }

    public function members(): HasMany
    {
        return $this->hasMany(PayProjectMember::class, 'project_id');
    }

    public function refundRule(): HasOne
    {
        return $this->hasOne(PayProjectRefundRule::class, 'project_id');
    }
}
