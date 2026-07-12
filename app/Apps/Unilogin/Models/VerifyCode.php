<?php

namespace App\Apps\Unilogin\Models;

use Carbon\Carbon;
use App\Models\BaseModel;

class VerifyCode extends BaseModel
{
    protected $table = 'app_unilogin_verify_codes';

    public $timestamps = false;

    protected $fillable = [
        'target',
        'code_type',
        'code',
        'expires_at',
        'used',
        'ip_address',
        'create_time',
    ];

    protected $casts = [
        'code_type' => 'integer',
        'used' => 'integer',
        'expires_at' => 'datetime:Y-m-d H:i:s',
    ];

    protected static function booted(): void
    {
        static::creating(function (VerifyCode $model) {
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
