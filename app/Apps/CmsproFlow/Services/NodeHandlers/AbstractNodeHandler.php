<?php

namespace App\Apps\CmsproFlow\Services\NodeHandlers;

use Illuminate\Support\Facades\Log;

/**
 * 节点处理器抽象基类
 *
 * 提供通用工具方法：日志、上下文读写、参数提取。
 * 具体处理器继承本类并实现 execute() 方法。
 */
abstract class AbstractNodeHandler implements NodeHandlerInterface
{
    /**
     * 节点别名（子类覆盖）
     */
    protected string $alias = '';

    /**
     * 节点名称（子类覆盖）
     */
    protected string $name = '';

    /**
     * 从表单数据中安全提取字段值
     *
     * @param array  $formData 表单数据
     * @param string $key      字段名
     * @param mixed  $default  默认值
     * @return mixed
     */
    protected function getField(array $formData, string $key, $default = null)
    {
        return $formData[$key] ?? $default;
    }

    /**
     * 记录执行日志
     *
     * @param string $level   日志级别（info/warning/error）
     * @param string $message 日志消息
     * @param array  $context 上下文数据
     */
    protected function log(string $level, string $message, array $context = []): void
    {
        $context['handler'] = $this->alias;
        Log::channel('daily')->{$level}('[Flow] ' . $message, $context);
    }

    /**
     * 构造成功响应
     */
    protected function success(string $message, $data = null): array
    {
        return [
            'success' => true,
            'message' => $message,
            'data' => $data,
        ];
    }

    /**
     * 构造失败响应
     */
    protected function failure(string $message, $data = null): array
    {
        return [
            'success' => false,
            'message' => $message,
            'data' => $data,
        ];
    }

    /**
     * 从上下文中获取上游节点输出
     */
    protected function getUpstreamOutput(array $context, string $key = 'last')
    {
        if ($key === 'last') {
            $outputs = $context['output'] ?? [];
            $last = end($outputs);
            return $last['data'] ?? null;
        }
        return $context['outputs'][$key] ?? null;
    }

    /**
     * {@inheritdoc}
     */
    public function getAlias(): string
    {
        return $this->alias;
    }

    /**
     * {@inheritdoc}
     */
    public function getName(): string
    {
        return $this->name;
    }
}
