<?php

namespace App\Apps\CmsproFlow\Services\NodeHandlers;

/**
 * 文件导出节点处理器
 *
 * 将内容写入指定路径的文件。
 * 内容可来自上游节点输出或节点配置。
 */
class FileExportHandler extends FileHandlerBase
{
    protected string $alias = 'file_export';
    protected string $name = '文件导出';

    public function execute(array $formData, array $context): array
    {
        $path = $this->getField($formData, 'path', '');
        $content = $this->getField($formData, 'content', '');

        if (empty($path)) {
            return $this->failure('输出路径不能为空');
        }

        if (!$this->isPathSafe($path)) {
            return $this->failure('路径不安全：禁止写入允许范围外的路径');
        }

        // 如果内容字段为空，尝试从上游获取
        if (empty($content)) {
            $content = $this->getUpstreamString($context);
        }

        if (empty($content)) {
            return $this->failure('写入内容不能为空');
        }

        try {
            // 确保目录存在
            $dir = dirname($path);
            if (!$this->ensureDir($dir)) {
                return $this->failure('目录创建失败：' . $dir);
            }

            $bytes = @file_put_contents($path, $content);
            if ($bytes === false) {
                return $this->failure('文件写入失败：' . $path);
            }

            return $this->success("文件导出成功，写入 {$bytes} 字节", [
                'path' => $path,
                'size' => $bytes,
            ]);
        } catch (\Throwable $e) {
            $this->log('error', '文件导出异常', ['path' => $path, 'error' => $e->getMessage()]);
            return $this->failure('文件导出异常：' . $e->getMessage());
        }
    }
}
