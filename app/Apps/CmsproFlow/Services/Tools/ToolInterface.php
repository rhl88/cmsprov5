<?php

namespace App\Apps\CmsproFlow\Services\Tools;

/**
 * 工具接口（Agent Runtime · 工具调用）
 *
 * 每个工具对应一项 LLM 可在运行时自主调用的能力（Function Calling）。
 * 工具通常是对已有 NodeHandler 的适配封装，复用其执行逻辑与安全防护。
 */
interface ToolInterface
{
    /**
     * 工具唯一名称（LLM 调用时使用，需符合 ^[a-zA-Z0-9_-]+$）
     */
    public function getName(): string;

    /**
     * 工具描述（供 LLM 理解该工具的用途与适用场景）
     */
    public function getDescription(): string;

    /**
     * 工具参数定义（JSON Schema，对应 OpenAI function.parameters）
     *
     * @return array 形如 {type:object, properties:{...}, required:[...]}
     */
    public function getParameters(): array;

    /**
     * 导出为 OpenAI tools 格式
     *
     * @return array {type:function, function:{name,description,parameters}}
     */
    public function toOpenAiSchema(): array;

    /**
     * 执行工具
     *
     * @param array $arguments LLM 传入的参数（已 json_decode）
     * @param array $context   执行上下文（含 flow、output 等共享数据）
     * @return array {success:bool, message:string, data:mixed}
     */
    public function execute(array $arguments, array $context): array;
}
