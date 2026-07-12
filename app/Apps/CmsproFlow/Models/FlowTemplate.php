<?php

namespace App\Apps\CmsproFlow\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * 工作流-Agent模板库
 *
 * @property int $id
 * @property string $name 模板名称
 * @property string $alias 模板标识
 * @property string $category 分类
 * @property string|null $description 描述
 * @property string $icon 图标
 * @property int $sort 排序
 * @property string|null $trigger_type 触发方式模板 JSON
 * @property string $flow_definition 工作流节点拓扑定义 JSON
 * @property string|null $prompt_hint 用户输入提示词模板
 * @property string|null $params_schema 参数声明 JSON Schema
 * @property int $status
 * @property string $create_time
 * @property string $update_time
 */
class FlowTemplate extends Model
{
    protected $table = 'app_cmspro_flow_templates';

    public const CREATED_AT = 'create_time';
    public const UPDATED_AT = 'update_time';

    public const CATEGORY_COMMON = 'common';
    public const CATEGORY_CRON = 'cron';
    public const CATEGORY_AI = 'ai';
    public const CATEGORY_NOTICE = 'notice';
    public const CATEGORY_WEBHOOK = 'webhook';

    protected $fillable = [
        'name', 'alias', 'category', 'description', 'icon', 'sort',
        'trigger_type', 'flow_definition', 'prompt_hint', 'params_schema', 'status',
    ];

    protected $casts = [
        'sort' => 'integer',
        'status' => 'integer',
        'create_time' => 'datetime:Y-m-d H:i:s',
        'update_time' => 'datetime:Y-m-d H:i:s',
    ];

    /**
     * 获取触发方式配置（解析 JSON）
     */
    public function getTriggerConfig(): ?array
    {
        if (empty($this->trigger_type)) {
            return null;
        }
        $decoded = json_decode($this->trigger_type, true);
        return json_last_error() === JSON_ERROR_NONE ? $decoded : null;
    }

    /**
     * 获取工作流定义（解析 JSON）
     */
    public function getFlowDefinition(): ?array
    {
        if (empty($this->flow_definition)) {
            return null;
        }
        $decoded = json_decode($this->flow_definition, true);
        return json_last_error() === JSON_ERROR_NONE ? $decoded : null;
    }

    /**
     * 获取参数 Schema（解析 JSON）
     */
    public function getParamsSchema(): ?array
    {
        if (empty($this->params_schema)) {
            return null;
        }
        $decoded = json_decode($this->params_schema, true);
        return json_last_error() === JSON_ERROR_NONE ? $decoded : null;
    }

    /**
     * 分类映射
     */
    public static function categoryMap(): array
    {
        return [
            self::CATEGORY_COMMON => '通用模板',
            self::CATEGORY_CRON => '定时采集',
            self::CATEGORY_AI => '智能分析',
            self::CATEGORY_NOTICE => '通知推送',
            self::CATEGORY_WEBHOOK => 'HTTP入口',
        ];
    }
}
