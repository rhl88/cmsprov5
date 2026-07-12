<?php

namespace App\Apps\CmsproFlow\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * 工作流-AI创建工作流记录
 *
 * 记录每次 AI 创建流程的原始输入、LLM 返回和工作流结果。
 *
 * @property int $id
 * @property int $user_id
 * @property int $flow_id
 * @property int $template_id
 * @property string $source 生成方式：llm/template/manual
 * @property string $user_prompt 用户原始输入
 * @property string|null $llm_response LLM 原始返回 JSON
 * @property string|null $parsed_definition 解析后的节点定义 JSON
 * @property int $status 0-待创建 1-已创建 2-失败
 * @property string|null $error_message
 * @property string $create_time
 * @property string $update_time
 */
class FlowAgent extends Model
{
    protected $table = 'app_cmspro_flow_agents';

    public const CREATED_AT = 'create_time';
    public const UPDATED_AT = 'update_time';

    public const SOURCE_LLM = 'llm';
    public const SOURCE_TEMPLATE = 'template';
    public const SOURCE_MANUAL = 'manual';

    public const STATUS_PENDING = 0;
    public const STATUS_CREATED = 1;
    public const STATUS_FAILED = 2;

    protected $fillable = [
        'user_id', 'flow_id', 'template_id', 'source',
        'user_prompt', 'llm_response', 'parsed_definition',
        'status', 'error_message',
    ];

    protected $casts = [
        'user_id' => 'integer',
        'flow_id' => 'integer',
        'template_id' => 'integer',
        'status' => 'integer',
        'create_time' => 'datetime:Y-m-d H:i:s',
        'update_time' => 'datetime:Y-m-d H:i:s',
    ];

    /**
     * 获取解析后的定义
     */
    public function getParsedDefinition(): ?array
    {
        if (empty($this->parsed_definition)) {
            return null;
        }
        $decoded = json_decode($this->parsed_definition, true);
        return json_last_error() === JSON_ERROR_NONE ? $decoded : null;
    }

    /**
     * 获取 LLM 原始返回
     */
    public function getLlmResponse(): ?array
    {
        if (empty($this->llm_response)) {
            return null;
        }
        $decoded = json_decode($this->llm_response, true);
        return json_last_error() === JSON_ERROR_NONE ? $decoded : null;
    }
}
