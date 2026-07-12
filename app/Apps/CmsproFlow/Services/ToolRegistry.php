<?php

namespace App\Apps\CmsproFlow\Services;

use App\Apps\CmsproFlow\Services\Tools\AiTool;
use App\Apps\CmsproFlow\Services\Tools\AppCallTool;
use App\Apps\CmsproFlow\Services\Tools\DatabaseTool;
use App\Apps\CmsproFlow\Services\Tools\HttpTool;
use App\Apps\CmsproFlow\Services\Tools\ToolInterface;

/**
 * 工具注册表（Agent Runtime · 工具调用）
 *
 * 管理所有可供 LLM 自主调用的工具。
 * 内置工具在构造时自动注册，扩展工具通过 register() 动态注册。
 */
class ToolRegistry
{
    /**
     * 已注册工具 [name => ToolInterface]
     *
     * @var array<string, ToolInterface>
     */
    protected array $tools = [];

    public function __construct()
    {
        $this->registerBuiltins();
    }

    /**
     * 注册内置工具
     */
    protected function registerBuiltins(): void
    {
        $builtins = [
            new HttpTool(),
            new DatabaseTool(),
            new AppCallTool(),
            new AiTool(),
        ];

        foreach ($builtins as $tool) {
            $this->tools[$tool->getName()] = $tool;
        }
    }

    /**
     * 注册工具
     */
    public function register(ToolInterface $tool): void
    {
        $this->tools[$tool->getName()] = $tool;
    }

    /**
     * 获取工具
     */
    public function get(string $name): ?ToolInterface
    {
        return $this->tools[$name] ?? null;
    }

    /**
     * 是否存在工具
     */
    public function has(string $name): bool
    {
        return isset($this->tools[$name]);
    }

    /**
     * 获取所有工具
     *
     * @return ToolInterface[]
     */
    public function all(): array
    {
        return array_values($this->tools);
    }

    /**
     * 导出为 OpenAI tools schema 数组
     *
     * @param string[] $whitelist 工具名白名单，为空则导出全部
     * @return array
     */
    public function toOpenAiSchemas(array $whitelist = []): array
    {
        $schemas = [];
        foreach ($this->tools as $name => $tool) {
            if (!empty($whitelist) && !in_array($name, $whitelist, true)) {
                continue;
            }
            $schemas[] = $tool->toOpenAiSchema();
        }
        return $schemas;
    }

    /**
     * 执行工具
     *
     * @param string $name      工具名
     * @param array  $arguments LLM 传入参数
     * @param array  $context   执行上下文
     * @return array {success:bool, message:string, data:mixed}
     */
    public function execute(string $name, array $arguments, array $context): array
    {
        $tool = $this->get($name);
        if ($tool === null) {
            return [
                'success' => false,
                'message' => "未找到工具：{$name}",
                'data' => null,
            ];
        }
        return $tool->execute($arguments, $context);
    }
}
