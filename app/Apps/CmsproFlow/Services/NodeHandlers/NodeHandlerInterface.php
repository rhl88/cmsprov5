<?php

namespace App\Apps\CmsproFlow\Services\NodeHandlers;

/**
 * 节点处理器接口
 *
 * 每个支持在线执行的节点应用需实现此接口。
 * 在线执行引擎按拓扑顺序调用 execute() 方法。
 */
interface NodeHandlerInterface
{
    /**
     * 执行节点
     *
     * @param array $formData 节点表单配置数据
     * @param array $context  执行上下文（含 flow、output 等共享数据）
     * @return array {
     *     @var bool   $success 是否成功
     *     @var string $message  执行结果描述
     *     @var mixed  $data     可选输出数据，传递给下游节点
     * }
     */
    public function execute(array $formData, array $context): array;

    /**
     * 处理器别名（对应 NodeApp.alias）
     */
    public function getAlias(): string;

    /**
     * 处理器名称
     */
    public function getName(): string;
}
