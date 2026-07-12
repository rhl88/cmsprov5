<?php

namespace App\Apps\CmsproFlow\Services\Tools;

use App\Apps\CmsproFlow\Services\NodeHandlers\AiHandler;

/**
 * AI 文本生成工具
 *
 * 让 LLM 能调用另一个模型完成子任务（如摘要、翻译、改写）。
 * 复用 AiHandler，但不携带 tools 参数（避免工具递归调用）。
 */
class AiTool extends AbstractTool
{
    protected string $name = 'ai_generate';
    protected string $description = '调用 AI 大模型完成一次文本生成子任务（如摘要、翻译、润色、分类）。';

    public function __construct()
    {
        parent::__construct(new AiHandler());
    }

    public function getParameters(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'system_prompt' => [
                    'type' => 'string',
                    'description' => '系统提示词，定义模型角色与任务要求',
                ],
                'user_message' => [
                    'type' => 'string',
                    'description' => '用户消息，即要处理的具体内容',
                ],
                'model' => [
                    'type' => 'string',
                    'description' => '模型名称，可选，默认 deepseek-chat',
                ],
            ],
            'required' => ['user_message'],
        ];
    }

    protected function mapArgumentsToFormData(array $arguments): array
    {
        // 显式关闭工具，防止 AI 工具内部再次触发工具调用形成递归
        return [
            'system_prompt' => $arguments['system_prompt'] ?? '你是一个有用的AI助手。',
            'user_message' => $arguments['user_message'] ?? '',
            'model' => $arguments['model'] ?? 'deepseek-chat',
            'enable_tools' => false,
        ];
    }
}
