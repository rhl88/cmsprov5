<?php

namespace App\Apps\CmsproFlow\Services;

/**
 * 条件求值服务（Agent Runtime · P0-4 条件分支/循环）
 *
 * 负责解析条件表达式并求值，供 ConditionHandler 决定路由走向。
 * 支持占位符 {{node_no.path}} 引用上游节点输出，以及常量比较。
 * 不使用 eval，仅白名单操作符，保证求值安全。
 */
class ConditionEvaluator
{
    /**
     * 支持的操作符
     */
    public const OPERATORS = [
        '==', '!=', '>', '>=', '<', '<=',
        'contains', 'not_contains', 'empty', 'not_empty',
    ];

    /**
     * 解析表达式：占位符 {{node_no.path}} 从上游输出取值，否则原样作为常量返回
     *
     * @param mixed $expr    表达式（通常为字符串）
     * @param array $context 执行上下文（含 outputs）
     * @return mixed
     */
    public function resolve($expr, array $context)
    {
        if (!is_string($expr)) {
            return $expr;
        }

        $trimmed = trim($expr);
        // 完整占位符：整体是一个 {{...}}，返回解析后的原始类型值
        if (preg_match('/^\{\{\s*([^}]+?)\s*\}\}$/', $trimmed, $matches)) {
            return $this->resolvePath(trim($matches[1]), $context);
        }

        // 内嵌占位符：字符串中插值，统一转字符串
        if (strpos($trimmed, '{{') !== false) {
            return preg_replace_callback('/\{\{\s*([^}]+?)\s*\}\}/', function ($m) use ($context) {
                $value = $this->resolvePath(trim($m[1]), $context);
                if (is_array($value)) {
                    return json_encode($value, JSON_UNESCAPED_UNICODE);
                }
                return is_scalar($value) ? (string) $value : '';
            }, $trimmed);
        }

        return $trimmed;
    }

    /**
     * 按 node_no.path 从 context['outputs'] 取值（点路径逐层深入）
     *
     * @return mixed 取不到返回 null
     */
    protected function resolvePath(string $path, array $context)
    {
        $segments = explode('.', $path);
        $nodeNo = array_shift($segments);

        $value = $context['outputs'][$nodeNo] ?? null;

        foreach ($segments as $segment) {
            if (is_array($value) && array_key_exists($segment, $value)) {
                $value = $value[$segment];
            } elseif (is_object($value) && isset($value->{$segment})) {
                $value = $value->{$segment};
            } else {
                return null;
            }
        }

        return $value;
    }

    /**
     * 按操作符比较左右值
     */
    public function compare($left, string $op, $right): bool
    {
        switch ($op) {
            case '==':
                return $this->looseEquals($left, $right);
            case '!=':
                return !$this->looseEquals($left, $right);
            case '>':
                return $this->numeric($left) > $this->numeric($right);
            case '>=':
                return $this->numeric($left) >= $this->numeric($right);
            case '<':
                return $this->numeric($left) < $this->numeric($right);
            case '<=':
                return $this->numeric($left) <= $this->numeric($right);
            case 'contains':
                return mb_strpos((string) $this->stringify($left), (string) $this->stringify($right)) !== false;
            case 'not_contains':
                return mb_strpos((string) $this->stringify($left), (string) $this->stringify($right)) === false;
            case 'empty':
                return $this->isEmpty($left);
            case 'not_empty':
                return !$this->isEmpty($left);
            default:
                return false;
        }
    }

    /**
     * 求值一组分支规则，返回命中的下一节点编号
     *
     * @param array  $branches       [{left, op, right, target_node_no}, ...]
     * @param string $defaultTarget  全不命中时的默认目标
     * @param array  $context        执行上下文
     * @return array{next_node_no:string, matched_index:int} matched_index=-1 表示走默认
     */
    public function evaluateBranches(array $branches, string $defaultTarget, array $context): array
    {
        foreach ($branches as $index => $branch) {
            $op = (string) ($branch['op'] ?? '==');
            if (!in_array($op, self::OPERATORS, true)) {
                continue;
            }

            $left = $this->resolve($branch['left'] ?? '', $context);

            // 一元操作符（empty/not_empty）不需要右值
            if ($op === 'empty' || $op === 'not_empty') {
                $matched = $this->compare($left, $op, null);
            } else {
                $right = $this->resolve($branch['right'] ?? '', $context);
                $matched = $this->compare($left, $op, $right);
            }

            $target = trim((string) ($branch['target_node_no'] ?? ''));
            if ($matched && $target !== '') {
                return ['next_node_no' => $target, 'matched_index' => (int) $index];
            }
        }

        return ['next_node_no' => trim($defaultTarget), 'matched_index' => -1];
    }

    /**
     * 宽松相等：数值可比时按数值，否则按字符串
     */
    protected function looseEquals($left, $right): bool
    {
        if (is_numeric($left) && is_numeric($right)) {
            return (float) $left == (float) $right;
        }
        return $this->stringify($left) === $this->stringify($right);
    }

    /**
     * 转数值（非数值转 0）
     */
    protected function numeric($value): float
    {
        return is_numeric($value) ? (float) $value : 0.0;
    }

    /**
     * 转字符串（数组转 JSON）
     */
    protected function stringify($value): string
    {
        if (is_array($value) || is_object($value)) {
            return (string) json_encode($value, JSON_UNESCAPED_UNICODE);
        }
        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }
        return (string) $value;
    }

    /**
     * 判断是否为空（null / 空字符串 / 空数组 / 0 视为非空）
     */
    protected function isEmpty($value): bool
    {
        if ($value === null) {
            return true;
        }
        if (is_string($value)) {
            return trim($value) === '';
        }
        if (is_array($value)) {
            return count($value) === 0;
        }
        return false;
    }
}
