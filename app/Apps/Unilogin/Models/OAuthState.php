<?php

namespace App\Apps\Unilogin\Models;

use Carbon\Carbon;
use App\Models\BaseModel;

class OAuthState extends BaseModel
{
    protected $table = 'app_unilogin_oauth_states';

    public $timestamps = false;

    protected $fillable = [
        'state',
        'user_id',
        'channel_code',
        'redirect_uri',
        'mode',
        'expires_at',
        'used',
        'create_time',
    ];

    protected $casts = [
        'used' => 'integer',
        'user_id' => 'integer',
        'expires_at' => 'datetime:Y-m-d H:i:s',
    ];

    protected static function booted(): void
    {
        static::creating(function (OAuthState $model) {
            $model->create_time = $model->create_time ?? now();
        });
    }

    public function isExpired(): bool
    {
        return Carbon::now()->isAfter($this->expires_at);
    }

    public function markUsed(): void
    {
        $this->used = 1;
        $this->save();
    }
}
