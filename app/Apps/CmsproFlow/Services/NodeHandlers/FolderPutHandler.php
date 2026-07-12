<?php

namespace App\Apps\CmsproFlow\Services\NodeHandlers;

/**
 * 写入目录节点处理器
 *
 * 将内容写入指定目录，支持自定义文件名和层级。
 */
class FolderPutHandler extends FileHandlerBase
{
    protected string $alias = 'folder_put';
    protected string $name = '写入目录';

    public function execute(array $formData, array $context): array
    {
        $path = $this->getField($formData, 'path', '');
        $content = $this->getField($formData, 'content', '');
        $folderName = $this->getField($formData, 'folder_name', '');

        if (empty($path)) {
            return $this->failure('目录路径不能为空');
        }

        if (!$this->isPathSafe($path)) {
            return $this->failure('目录路径不安全');
        }

        // 如果内容为空，尝试从上游获取
        if (empty($content)) {
            $content = $this->getUpstreamString($context);
        }

        if (empty($content)) {
            return $this->failure('写入内容不能为空');
        }

        try {
            // 如果指定了文件夹名，在路径下创建子目录
            $targetDir = $path;
            if (!empty($folderName)) {
                $targetDir = rtrim($path, '/') . '/' . $folderName;
            }

            if (!$this->ensureDir($targetDir)) {
                return $this->failure('目录创建失败：' . $targetDir);
            }

            // 生成文件名
            $filename = 'file_' . date('Ymd_His') . '_' . uniqid() . '.txt';
            $filePath = rtrim($targetDir, '/') . '/' . $filename;

            $bytes = @file_put_contents($filePath, $content);
            if ($bytes === false) {
                return $this->failure('文件写入失败：' . $filePath);
            }

            return $this->success("写入目录成功，{$bytes} 字节", [
                'dir' => $targetDir,
                'file' => $filePath,
                'size' => $bytes,
            ]);
        } catch (\Throwable $e) {
            $this->log('error', '写入目录异常', ['path' => $path, 'error' => $e->getMessage()]);
            return $this->failure('写入目录异常：' . $e->getMessage());
        }
    }
}
