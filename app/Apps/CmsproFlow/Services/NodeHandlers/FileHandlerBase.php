<?php

namespace App\Apps\CmsproFlow\Services\NodeHandlers;

/**
 * 文件操作节点处理器基类
 *
 * 提供路径安全校验，防止目录穿越攻击。
 * 子类继承本类并实现 execute() 方法。
 */
abstract class FileHandlerBase extends AbstractNodeHandler
{
    /**
     * 允许操作的根目录（为空表示不限制，但不推荐）
     * 建议在 config('cmspro.flow.file_root') 中配置
     */
    protected function getAllowedRoot(): string
    {
        return config('cmspro.flow.file_root', storage_path('app/flow'));
    }

    /**
     * 校验路径是否安全
     *
     * - 解析真实路径，防止 ../ 穿越
     * - 检查是否在允许的根目录内
     * - 允许绝对路径但必须解析后校验
     */
    protected function isPathSafe(string $path): bool
    {
        if (empty($path)) {
            return false;
        }

        $root = $this->getAllowedRoot();
        $realPath = realpath($path);

        // 路径不存在时，检查父目录
        if ($realPath === false) {
            $parent = dirname($path);
            $realParent = realpath($parent);
            if ($realParent === false) {
                return false;
            }
            return str_starts_with($realParent, $root);
        }

        return str_starts_with($realPath, $root);
    }

    /**
     * 确保目录存在
     */
    protected function ensureDir(string $dir): bool
    {
        if (is_dir($dir)) {
            return true;
        }
        return @mkdir($dir, 0755, true);
    }

    /**
     * 获取上游节点输出作为字符串
     */
    protected function getUpstreamString(array $context): string
    {
        $data = $this->getUpstreamOutput($context);
        if (is_string($data)) {
            return $data;
        }
        if (is_array($data)) {
            return $data['body'] ?? $data['content'] ?? json_encode($data, JSON_UNESCAPED_UNICODE);
        }
        return (string) $data;
    }
}
