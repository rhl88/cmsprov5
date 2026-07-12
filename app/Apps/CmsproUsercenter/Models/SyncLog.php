<?php

namespace App\Apps\CmsproUsercenter\Models;

use App\Models\BaseModel;

class SyncLog extends BaseModel
{
    protected $table = 'app_cmspro_usercenter_sync_logs';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = null;

    protected $fillable = [
        'direction',
        'target_url',
        'data_type',
        'data_id',
        'payload',
        'status',
        'retry_count',
        'error_message',
    ];

    protected $casts = [
        'payload' => 'array',
    ];

    // 状态常量
    public const STATUS_PENDING = 0;
    public const STATUS_SUCCESS = 1;
    public const STATUS_FAILED = 2;

    /**
     * 标记为成功
     */
    public function markSuccess(): void
    {
        $this->update(['status' => self::STATUS_SUCCESS]);
    }

    /**
     * 标记为失败
     */
    public function markFailed(string $error): void
    {
        $this->update([
            'status' => self::STATUS_FAILED,
            'error_message' => $error,
            'retry_count' => $this->retry_count + 1,
        ]);
    }
}
