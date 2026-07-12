<?php

namespace App\Apps\CmsproUsercenter\Models;

use App\Models\BaseModel;

class SyncRecord extends BaseModel
{
    protected $table = 'app_cmspro_usercenter_sync_records';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'slave_app_id',
        'data_type',
        'last_sync_id',
        'last_sync_at',
    ];

    /**
     * 获取或创建同步记录
     */
    public static function getOrCreate(string $slaveAppId, string $dataType): static
    {
        return static::firstOrCreate(
            ['slave_app_id' => $slaveAppId, 'data_type' => $dataType],
            ['last_sync_id' => 0, 'last_sync_at' => null]
        );
    }

    /**
     * 更新同步进度
     */
    public function updateProgress(int $lastSyncId): void
    {
        $this->update([
            'last_sync_id' => $lastSyncId,
            'last_sync_at' => now(),
        ]);
    }
}
