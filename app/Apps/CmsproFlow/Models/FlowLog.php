<?php

namespace App\Apps\CmsproFlow\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FlowLog extends Model
{
    protected $table = 'app_cmspro_flow_logs';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = null;

    // 运行模式
    public const RUN_MODE_ONLINE = 1;
    public const RUN_MODE_WIN = 2;
    public const RUN_MODE_LINUX = 3;

    // 执行状态
    public const STATUS_FAILED = 0;
    public const STATUS_SUCCESS = 1;
    public const STATUS_RUNNING = 2;

    protected $fillable = [
        'flow_id',
        'user_id',
        'run_mode',
        'status',
        'output',
        'error',
        'start_at',
        'end_at',
        'duration',
    ];

    protected $casts = [
        'flow_id' => 'integer',
        'user_id' => 'integer',
        'run_mode' => 'integer',
        'status' => 'integer',
        'duration' => 'integer',
        'start_at' => 'datetime:Y-m-d H:i:s',
        'end_at' => 'datetime:Y-m-d H:i:s',
        'create_time' => 'datetime:Y-m-d H:i:s',
    ];

    /**
     * 运行模式映射
     */
    public static function runModeMap(): array
    {
        return [
            self::RUN_MODE_ONLINE => '在线执行',
            self::RUN_MODE_WIN => 'Win客户端',
            self::RUN_MODE_LINUX => 'Linux客户端',
        ];
    }

    /**
     * 状态映射
     */
    public static function statusMap(): array
    {
        return [
            self::STATUS_FAILED => '失败',
            self::STATUS_SUCCESS => '成功',
            self::STATUS_RUNNING => '执行中',
        ];
    }

    /**
     * 获取状态名称
     */
    public function getStatusNameAttribute(): string
    {
        return self::statusMap()[$this->status] ?? '未知';
    }

    /**
     * 关联流程
     */
    public function flow(): BelongsTo
    {
        return $this->belongsTo(Flow::class, 'flow_id');
    }
}
