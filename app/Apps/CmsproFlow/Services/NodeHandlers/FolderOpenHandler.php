<?php

namespace App\Apps\CmsproFlow\Services\NodeHandlers;

/**
 * 打开目录节点处理器
 *
 * 列出指定目录下的文件和子目录，支持层级深度控制。
 */
class FolderOpenHandler extends FileHandlerBase
{
    protected string $alias = 'folder_open';
    protected string $name = '打开目录';

    public function execute(array $formData, array $context): array
    {
        $path = $this->getField($formData, 'path', '');
        $hierarchy = (int) $this->getField($formData, 'hierarchy', 1);

        if (empty($path)) {
            return $this->failure('目录路径不能为空');
        }

        if (!$this->isPathSafe($path)) {
            return $this->failure('目录路径不安全');
        }

        if (!is_dir($path)) {
            return $this->failure('目录不存在：' . $path);
        }

        try {
            $items = $this->scanDirectory($path, $hierarchy);

            return $this->success('目录读取成功，共 ' . count($items) . ' 项', [
                'path' => $path,
                'items' => $items,
            ]);
        } catch (\Throwable $e) {
            $this->log('error', '打开目录异常', ['path' => $path, 'error' => $e->getMessage()]);
            return $this->failure('打开目录异常：' . $e->getMessage());
        }
    }

    /**
     * 递归扫描目录
     */
    protected function scanDirectory(string $dir, int $depth): array
    {
        if ($depth <= 0) {
            return [];
        }

        $items = [];
        $entries = @scandir($dir);
        if ($entries === false) {
            return [];
        }

        foreach ($entries as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }

            $fullPath = rtrim($dir, '/') . '/' . $entry;
            $isDir = is_dir($fullPath);

            $item = [
                'name' => $entry,
                'path' => $fullPath,
                'type' => $isDir ? 'dir' : 'file',
            ];

            if ($isDir && $depth > 1) {
                $item['children'] = $this->scanDirectory($fullPath, $depth - 1);
            } elseif (!$isDir) {
                $item['size'] = @filesize($fullPath) ?: 0;
            }

            $items[] = $item;
        }

        return $items;
    }
}
