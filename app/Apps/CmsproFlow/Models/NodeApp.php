<?php

namespace App\Apps\CmsproFlow\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NodeApp extends Model
{
    protected $table = 'app_cmspro_flow_node_apps';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    public const STATUS_DISABLED = 0;
    public const STATUS_ENABLED = 1;

    // 端口类型
    public const PORT_TYPE_IN = 'in';
    public const PORT_TYPE_OUT = 'out';
    public const PORT_TYPE_ALL = 'all';

    protected $fillable = [
        'class_id',
        'name',
        'alias',
        'icon',
        'config',
        'port_type',
        'handler',
        'local_handler',
        'status',
        'sort',
    ];

    protected $casts = [
        'class_id' => 'integer',
        'config' => 'array',
        'handler' => 'array',
        'status' => 'integer',
        'sort' => 'integer',
        'create_time' => 'datetime:Y-m-d H:i:s',
        'update_time' => 'datetime:Y-m-d H:i:s',
    ];

    /**
     * 关联分类
     */
    public function class(): BelongsTo
    {
        return $this->belongsTo(NodeAppClass::class, 'class_id');
    }

    /**
     * 是否支持在线执行
     */
    public function supportsOnlineExecution(): bool
    {
        $handlers = $this->handler ?: [];
        return in_array('online', $handlers, true);
    }

    /**
     * 是否支持桌面端执行
     *
     * 条件：handler 包含 windows 或 linux，且配置了 local_handler（Go 任务类型）。
     */
    public function supportsDesktopExecution(): bool
    {
        $handlers = $this->handler ?: [];
        $hasDesktop = in_array('windows', $handlers, true) || in_array('linux', $handlers, true);
        return $hasDesktop && !empty($this->local_handler);
    }

    /**
     * 获取可读的执行环境标签
     *
     * @return array<int, array{label: string, color: string}>
     */
    public function getHandlerBadges(): array
    {
        $handlers = $this->handler ?: [];
        if (empty($handlers)) {
            return [];
        }

        $badgeMap = [
            'online' => ['label' => '在线', 'color' => 'layui-bg-green'],
            'windows' => ['label' => 'Win', 'color' => 'layui-bg-blue'],
            'linux' => ['label' => 'Linux', 'color' => 'layui-bg-orange'],
        ];

        $badges = [];
        foreach ($handlers as $h) {
            if (isset($badgeMap[$h])) {
                $badges[] = $badgeMap[$h];
            }
        }
        return $badges;
    }
}
