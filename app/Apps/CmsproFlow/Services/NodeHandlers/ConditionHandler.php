<?php

namespace App\Apps\CmsproFlow\Services\NodeHandlers;

use App\Apps\CmsproFlow\Services\ConditionEvaluator;

/**
 * 条件分支节点处理器（Agent Runtime · P0-4）
 *
 * 根据配置的分支规则求值，决定流程路由到哪条出边。
 * 命中某条规则则返回其目标节点编号；全不命中走默认目标。
 * 引擎读取返回 data.next_node_no 作为下一执行节点，支持循环回跳。
 */
class ConditionHandler extends AbstractNodeHandler
{
    protected string $alias = 'flow_condition';
    protected string $name = '条件分支';

    public function execute(array $formData, array $context): array
    {
        $branches = $this->getField($formData, 'branches', []);
        if (!is_array($branches)) {
            $branches = [];
        }
        $defaultTarget = (string) $this->getField($formData, 'default_target_node_no', '');

        $evaluator = app(ConditionEvaluator::class);
        $result = $evaluator->evaluateBranches($branches, $defaultTarget, $context);

        $nextNodeNo = $result['next_node_no'];
        $matchedIndex = $result['matched_index'];

        if ($nextNodeNo === '') {
            // 无匹配分支且无默认目标：交由引擎按普通出边处理（返回 null 走默认路由）
            return $this->success('条件分支：无命中且未配置默认目标', [
                'next_node_no' => null,
                'matched_index' => $matchedIndex,
            ]);
        }

        $message = $matchedIndex >= 0
            ? "条件分支：命中第 " . ($matchedIndex + 1) . " 条规则，路由至节点 {$nextNodeNo}"
            : "条件分支：无规则命中，走默认路由至节点 {$nextNodeNo}";

        return $this->success($message, [
            'next_node_no' => $nextNodeNo,
            'matched_index' => $matchedIndex,
        ]);
    }
}
