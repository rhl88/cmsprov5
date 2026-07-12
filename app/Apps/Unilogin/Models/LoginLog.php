<?php

namespace App\Apps\Unilogin\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use App\Models\BaseModel;

class LoginLog extends BaseModel
{
    protected $table = 'app_unilogin_login_logs';

    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'username',
        'login_type',
        'channel_code',
        'app_code',
        'ip_address',
        'location',
        'user_agent',
        'device_info',
        'login_result',
        'fail_reason',
        'risk_level',
        'create_time',
    ];

    protected $casts = [
        'login_result' => 'integer',
        'risk_level' => 'integer',
        'user_id' => 'integer',
    ];

    protected static function booted(): void
    {
        static::creating(function (LoginLog $model) {
            $model->create_time = $model->create_time ?? now();
        });
    }

    public function performUpdate(Builder $query): bool
    {
        return false;
    }

    public function performDelete(Builder $query): bool
    {
        return false;
    }
}
