<?php

namespace App\Apps\CmsproFlow\Services\NodeHandlers;

/**
 * 开始节点处理器
 *
 * 流程入口节点，仅标记流程开始，不做实际操作。
 */
class StartHandler extends AbstractNodeHandler
{
    protected string $alias = 'flow_start';
    protected string $name = '开始';

    public function execute(array $formData, array $context): array
    {
        return $this->success('流程开始');
    }
}
