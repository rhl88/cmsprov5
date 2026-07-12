<?php

namespace App\Apps\CmsproFlow\Services\NodeHandlers;

use ZipArchive;

/**
 * 文件压缩节点处理器
 *
 * 将指定文件或目录压缩为 ZIP 包。
 */
class ZipHandler extends FileHandlerBase
{
    protected string $alias = 'zip';
    protected string $name = '压缩文件';

    public function execute(array $formData, array $context): array
    {
        $source = $this->getField($formData, 'source', '');
        $target = $this->getField($formData, 'target', '');

        if (empty($source)) {
            return $this->failure('源路径不能为空');
        }
        if (empty($target)) {
            return $this->failure('目标路径不能为空');
        }

        if (!$this->isPathSafe($source)) {
            return $this->failure('源路径不安全');
        }
        if (!$this->isPathSafe($target)) {
            return $this->failure('目标路径不安全');
        }

        if (!file_exists($source)) {
            return $this->failure('源文件/目录不存在：' . $source);
        }

        try {
            $dir = dirname($target);
            if (!$this->ensureDir($dir)) {
                return $this->failure('目标目录创建失败');
            }

            $zip = new ZipArchive();
            if ($zip->open($target, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                return $this->failure('ZIP 文件创建失败：' . $target);
            }

            if (is_file($source)) {
                $zip->addFile($source, basename($source));
            } else {
                $this->addDirToZip($zip, $source, basename($source));
            }

            $fileCount = $zip->numFiles;
            $zip->close();

            return $this->success("压缩成功，包含 {$fileCount} 个文件", [
                'source' => $source,
                'target' => $target,
                'size' => filesize($target),
                'file_count' => $fileCount,
            ]);
        } catch (\Throwable $e) {
            $this->log('error', '文件压缩异常', ['source' => $source, 'error' => $e->getMessage()]);
            return $this->failure('文件压缩异常：' . $e->getMessage());
        }
    }

    /**
     * 递归添加目录到 ZIP
     */
    protected function addDirToZip(ZipArchive $zip, string $dir, string $zipPath): void
    {
        $zip->addEmptyDir($zipPath);

        $entries = @scandir($dir);
        if ($entries === false) {
            return;
        }

        foreach ($entries as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }
            $fullPath = rtrim($dir, '/') . '/' . $entry;
            $entryZipPath = $zipPath . '/' . $entry;

            if (is_dir($fullPath)) {
                $this->addDirToZip($zip, $fullPath, $entryZipPath);
            } else {
                $zip->addFile($fullPath, $entryZipPath);
            }
        }
    }
}
