<?php

namespace App\Apps\CmsproFlow\Models;

use Illuminate\Database\Eloquent\Model;

class FlowAuthorize extends Model
{
    protected $table = 'app_cmspro_flow_authorizes';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    public const STATUS_DISABLED = 0;
    public const STATUS_ENABLED = 1;

    protected $fillable = [
        'user_id',
        'level',
        'secret_key',
        'end_time',
        'win_machine',
        'linux_machine',
        'status',
    ];

    protected $casts = [
        'user_id' => 'integer',
        'level' => 'integer',
        'status' => 'integer',
        'end_time' => 'datetime:Y-m-d H:i:s',
        'create_time' => 'datetime:Y-m-d H:i:s',
        'update_time' => 'datetime:Y-m-d H:i:s',
    ];

    /**
     * 生成随机密钥
     */
    public static function generateSecretKey(): string
    {
        return bin2hex(random_bytes(32));
    }

    /**
     * 是否有效（未过期且启用）
     */
    public function isValid(): bool
    {
        if ($this->status !== self::STATUS_ENABLED) {
            return false;
        }

        if ($this->end_time && $this->end_time < now()) {
            return false;
        }

        return true;
    }
}
