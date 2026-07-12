<?php

namespace App\Apps\Unilogin\Models;

use Carbon\Carbon;
use App\Models\BaseModel;

class AuthorizationCode extends BaseModel
{
    protected $table = 'app_unilogin_authorization_codes';

    public $timestamps = false;

    protected $fillable = [
        'code',
        'user_id',
        'app_id',
        'redirect_uri',
        'scope',
        'nonce',
        'code_challenge',
        'code_challenge_method',
        'expires_at',
        'used',
        'create_time',
    ];

    protected $casts = [
        'used' => 'integer',
        'user_id' => 'integer',
        'app_id' => 'integer',
        'expires_at' => 'datetime:Y-m-d H:i:s',
    ];

    protected static function booted(): void
    {
        static::creating(function (AuthorizationCode $model) {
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
