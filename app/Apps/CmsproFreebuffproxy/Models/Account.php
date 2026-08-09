<?php

namespace App\Apps\CmsproFreebuffproxy\Models;

use Illuminate\Database\Eloquent\Model;

class Account extends Model
{
    protected $table = 'app_cmspro_freebuffproxy_accounts';

    const CREATED_AT = 'create_time';
    const UPDATED_AT = 'update_time';

    public const STATUS_DISABLED    = 0;
    public const STATUS_ACTIVE      = 1;
    public const STATUS_AUTH_FAILED = 3;

    protected $fillable = [
        'name', 'token', 'user_id', 'status', 'priority', 'call_count',
        'slot_instance_id', 'slot_created_at', 'slot_expires_at',
        'streak', 'streak_checked_at', 'last_used_at', 'auth_time',
    ];

    protected $casts = [
        'status'            => 'integer',
        'priority'          => 'integer',
        'call_count'        => 'integer',
        'streak'            => 'integer',
        'slot_created_at'   => 'datetime:Y-m-d H:i:s',
        'slot_expires_at'   => 'datetime:Y-m-d H:i:s',
        'streak_checked_at' => 'datetime:Y-m-d H:i:s',
        'last_used_at'      => 'datetime:Y-m-d H:i:s',
        'auth_time'         => 'datetime:Y-m-d H:i:s',
        'create_time'       => 'datetime:Y-m-d H:i:s',
        'update_time'       => 'datetime:Y-m-d H:i:s',
    ];

    protected $hidden = ['token'];

    protected function serializeDate(\DateTimeInterface $date): string
    {
        return $date->setTimezone(new \DateTimeZone('Asia/Shanghai'))->format('Y-m-d H:i:s');
    }

    public function isAvailable(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }
}
