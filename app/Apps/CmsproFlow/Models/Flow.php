<?php

namespace App\Apps\CmsproFlow\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Flow extends Model
{
    protected $table = 'app_cmspro_flow_flows';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    // 类型
    public const TYPE_CATEGORY = 1;
    public const TYPE_FLOW = 2;

    // 运行模式
    public const RUN_MODE_NONE = 0;
    public const RUN_MODE_ONLINE = 1;
    public const RUN_MODE_WIN = 2;
    public const RUN_MODE_LINUX = 3;

    // 状态
    public const STATUS_DISABLED = 0;
    public const STATUS_ENABLED = 1;

    protected $fillable = [
        'type',
        'run_mode',
        'user_id',
        'parent_id',
        'template_id',
        'agent_source',
        'name',
        'description',
        'sort',
        'status',
        'debug',
    ];

    protected $casts = [
        'type' => 'integer',
        'run_mode' => 'integer',
        'user_id' => 'integer',
        'parent_id' => 'integer',
        'status' => 'integer',
        'debug' => 'integer',
        'create_time' => 'datetime:Y-m-d H:i:s',
        'update_time' => 'datetime:Y-m-d H:i:s',
    ];

    /**
     * 运行模式映射
     */
    public static function runModeMap(): array
    {
        return [
            self::RUN_MODE_NONE => '无',
            self::RUN_MODE_ONLINE => '在线执行',
            self::RUN_MODE_WIN => 'Win客户端',
            self::RUN_MODE_LINUX => 'Linux客户端',
        ];
    }

    /**
     * 获取运行模式名称
     */
    public function getRunModeNameAttribute(): string
    {
        return self::runModeMap()[$this->run_mode] ?? '未知';
    }

    /**
     * 关联节点与连线
     */
    public function nodes(): HasMany
    {
        return $this->hasMany(FlowNode::class, 'flow_id');
    }

    /**
     * 关联执行日志
     */
    public function logs(): HasMany
    {
        return $this->hasMany(FlowLog::class, 'flow_id');
    }

    /**
     * 子分类
     */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }
}
