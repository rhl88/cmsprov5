<?php

namespace App\Apps\Unilogin\Models;

use Carbon\Carbon;
use App\Models\BaseModel;

class UserSession extends BaseModel
{
    protected $table = 'app_unilogin_sessions';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'session_id',
        'user_id',
        'app_id',
        'login_type',
        'login_channel',
        'ip_address',
        'user_agent',
        'device_info',
        'location',
        'expired_at',
        'status',
    ];

    protected $casts = [
        'status' => 'integer',
        'user_id' => 'integer',
        'expired_at' => 'datetime:Y-m-d H:i:s',
    ];

    public function isExpired(): bool
    {
        return Carbon::now()->isAfter($this->expired_at);
    }

    public function invalidate(): void
    {
        $this->status = 0;
        $this->save();
    }
}
