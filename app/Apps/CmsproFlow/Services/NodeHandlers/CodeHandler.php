<?php

namespace App\Apps\CmsproFlow\Services\NodeHandlers;

/**
 * 执行代码节点处理器
 *
 * 执行用户编写的 PHP 代码片段。
 * 代码在独立作用域中执行，可访问 $context（上游输出）和 $formData（节点配置）。
 */
class CodeHandler extends AbstractNodeHandler
{
    protected string $alias = 'flow_code';
    protected string $name = '执行代码';

    public function execute(array $formData, array $context): array
    {
        $code = $this->getField($formData, 'code', '');

        if (empty($code)) {
            return $this->failure('执行代码不能为空');
        }

        // 禁止危险函数
        $forbidden = ['exec', 'system', 'passthru', 'shell_exec', 'proc_open', 'popen', 'eval', 'pcntl_exec'];
        foreach ($forbidden as $fn) {
            if (preg_match('/\b' . preg_quote($fn, '/') . '\s*\(/', $code)) {
                return $this->failure('代码中包含禁止使用的函数：' . $fn);
            }
        }

        try {
            $closure = function ($formData, $context) {
                return eval('?>' . $code);
            };
            $result = $closure($formData, $context);

            if ($result === false) {
                return $this->failure('代码执行返回 false');
            }

            $output = $result === null ? '' : (is_string($result) ? $result : json_encode($result, JSON_UNESCAPED_UNICODE));
            return $this->success('代码执行成功', $output);
        } catch (\Throwable $e) {
            $this->log('error', '代码执行异常', ['error' => $e->getMessage()]);
            return $this->failure('代码执行异常：' . $e->getMessage());
        }
    }
}
