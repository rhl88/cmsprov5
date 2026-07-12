<?php

namespace App\Apps\CmsproFlow\Services\Tools;

use App\Apps\CmsproFlow\Services\NodeHandlers\NodeHandlerInterface;
use Illuminate\Support\Facades\Log;

/**
 * 工具抽象基类
 *
 * 提供工具的通用能力：
 * - 持有一个 NodeHandler，复用其执行逻辑与安全防护
 * - 通用的 OpenAI schema 导出
 * - 子类负责将 LLM 参数映射为 handler 的 formData
 */
abstract class AbstractTool implements ToolInterface
{
    /** 工具名称（子类覆盖） */
    protected string $name = '';

    /** 工具描述（子类覆盖） */
    protected string $description = '';

    /** 底层节点处理器 */
    protected NodeHandlerInterface $handler;

    public function __construct(NodeHandlerInterface $handler)
    {
        $this->handler = $handler;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    /**
     * 导出为 OpenAI tools 格式
     */
    public function toOpenAiSchema(): array
    {
        return [
            'type' => 'function',
            'function' => [
                'name' => $this->getName(),
                'description' => $this->getDescription(),
                'parameters' => $this->getParameters(),
            ],
        ];
    }

    /**
     * 执行工具：子类实现参数映射，本方法统一调用 handler 并包装异常
     *
     * @param array $arguments LLM 参数
     * @param array $context   执行上下文
     */
    public function execute(array $arguments, array $context): array
    {
        try {
            $formData = $this->mapArgumentsToFormData($arguments);
            return $this->handler->execute($formData, $context);
        } catch (\Throwable $e) {
            Log::channel('daily')->error('[Flow][Tool] 工具执行异常', [
                'tool' => $this->getName(),
                'error' => $e->getMessage(),
            ]);
            return [
                'success' => false,
                'message' => "工具 {$this->getName()} 执行异常：" . $e->getMessage(),
                'data' => null,
            ];
        }
    }

    /**
     * 将 LLM 参数映射为底层 handler 所需的 formData
     *
     * @param array $arguments LLM 传入参数
     * @return array handler formData
     */
    abstract protected function mapArgumentsToFormData(array $arguments): array;
}
