<?php

namespace App\Apps\CmsproFlow\Services\NodeHandlers;

use ZipArchive;

/**
 * 文件解压节点处理器
 *
 * 将 ZIP 压缩包解压到指定目录。
 */
class UnzipHandler extends FileHandlerBase
{
    protected string $alias = 'unzip';
    protected string $name = '解压文件';

    public function execute(array $formData, array $context): array
    {
        $source = $this->getField($formData, 'source', '');
        $target = $this->getField($formData, 'target', '');

        if (empty($source)) {
            return $this->failure('压缩包路径不能为空');
        }
        if (empty($target)) {
            return $this->failure('解压目标路径不能为空');
        }

        if (!$this->isPathSafe($source)) {
            return $this->failure('源路径不安全');
        }
        if (!$this->isPathSafe($target)) {
            return $this->failure('目标路径不安全');
        }

        if (!is_file($source)) {
            return $this->failure('压缩包不存在：' . $source);
        }

        try {
            if (!$this->ensureDir($target)) {
                return $this->failure('目标目录创建失败');
            }

            $zip = new ZipArchive();
            if ($zip->open($source) !== true) {
                return $this->failure('ZIP 文件打开失败：' . $source);
            }

            $fileCount = $zip->numFiles;
            if (!$zip->extractTo($target)) {
                $zip->close();
                return $this->failure('解压失败：' . $source);
            }

            $zip->close();

            return $this->success("解压成功，共 {$fileCount} 个文件", [
                'source' => $source,
                'target' => $target,
                'file_count' => $fileCount,
            ]);
        } catch (\Throwable $e) {
            $this->log('error', '文件解压异常', ['source' => $source, 'error' => $e->getMessage()]);
            return $this->failure('文件解压异常：' . $e->getMessage());
        }
    }
}
