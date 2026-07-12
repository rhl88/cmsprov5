<?php

namespace App\Apps\CmsproFlow\Services\NodeHandlers;

/**
 * 节点流转处理器
 *
 * 中继节点，将上游输出原样传递给下游，可用于流程汇聚或分叉。
 */
class RelayHandler extends AbstractNodeHandler
{
    protected string $alias = 'flow_relay';
    protected string $name = '节点流转';

    public function execute(array $formData, array $context): array
    {
        $upstream = $this->getUpstreamOutput($context);
        return $this->success('流转节点，透传上游数据', $upstream);
    }
}
