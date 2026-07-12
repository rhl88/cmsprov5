<?php

namespace App\Apps\CmsproFlow\Services\NodeHandlers;

/**
 * 删除文件节点处理器
 *
 * 删除指定文件或批量删除文件列表中的文件。
 * 不支持删除目录，仅删除文件。
 */
class DeleteFileHandler extends FileHandlerBase
{
    protected string $alias = 'delete_file';
    protected string $name = '删除文件';

    public function execute(array $formData, array $context): array
    {
        $path = $this->getField($formData, 'path', '');
        $fileList = $this->getField($formData, 'file_list', '');

        // 批量删除
        if (!empty($fileList)) {
            return $this->batchDelete($fileList);
        }

        // 单个删除
        if (empty($path)) {
            return $this->failure('文件路径不能为空');
        }

        if (!$this->isPathSafe($path)) {
            return $this->failure('文件路径不安全');
        }

        if (!is_file($path)) {
            return $this->failure('文件不存在：' . $path);
        }

        if (!@unlink($path)) {
            return $this->failure('文件删除失败：' . $path);
        }

        return $this->success('文件删除成功', ['path' => $path]);
    }

    protected function batchDelete(string $list): array
    {
        $paths = array_filter(array_map('trim', explode("\n", str_replace("\r\n", "\n", $list))));
        if (empty($paths)) {
            return $this->failure('文件列表为空');
        }

        $results = [];
        $success = 0;
        foreach ($paths as $path) {
            if (!$this->isPathSafe($path)) {
                $results[] = ['path' => $path, 'success' => false, 'message' => '路径不安全'];
                continue;
            }
            if (!is_file($path)) {
                $results[] = ['path' => $path, 'success' => false, 'message' => '文件不存在'];
                continue;
            }
            if (@unlink($path)) {
                $results[] = ['path' => $path, 'success' => true];
                $success++;
            } else {
                $results[] = ['path' => $path, 'success' => false, 'message' => '删除失败'];
            }
        }

        return $this->success("批量删除完成，成功 {$success}/" . count($paths), $results);
    }
}
