<?php

namespace App\Apps\CmsproFlow\Services\NodeHandlers;

/**
 * 结束节点处理器
 *
 * 流程出口节点，标记流程结束。
 */
class EndHandler extends AbstractNodeHandler
{
    protected string $alias = 'flow_end';
    protected string $name = '结束';

    public function execute(array $formData, array $context): array
    {
        $outputCount = count($context['output'] ?? []);
        return $this->success('流程结束，共执行 ' . $outputCount . ' 个节点');
    }
}
