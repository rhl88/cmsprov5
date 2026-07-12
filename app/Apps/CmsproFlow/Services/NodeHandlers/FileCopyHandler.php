<?php

namespace App\Apps\CmsproFlow\Services\NodeHandlers;

/**
 * 文件复制节点处理器
 *
 * 将源文件复制到目标路径，支持多份复制和后缀命名。
 */
class FileCopyHandler extends FileHandlerBase
{
    protected string $alias = 'file_copy';
    protected string $name = '文件复制';

    public function execute(array $formData, array $context): array
    {
        $source = $this->getField($formData, 'source', '');
        $target = $this->getField($formData, 'target', '');
        $copyNum = (int) $this->getField($formData, 'copy_num', 1);
        $copySuffix = $this->getField($formData, 'copy_suffix', '00');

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

        if (!is_file($source)) {
            return $this->failure('源文件不存在：' . $source);
        }

        try {
            $results = [];

            if ($copyNum <= 1) {
                // 单份复制
                $dir = dirname($target);
                if (!$this->ensureDir($dir)) {
                    return $this->failure('目标目录创建失败');
                }
                if (!@copy($source, $target)) {
                    return $this->failure('文件复制失败：' . $source . ' → ' . $target);
                }
                $results[] = ['path' => $target, 'size' => filesize($target)];
            } else {
                // 多份复制
                $dir = dirname($target);
                if (!$this->ensureDir($dir)) {
                    return $this->failure('目标目录创建失败');
                }

                $pathInfo = pathinfo($target);
                $base = $pathInfo['filename'];
                $ext = isset($pathInfo['extension']) ? '.' . $pathInfo['extension'] : '';

                for ($i = 0; $i < $copyNum; $i++) {
                    $suffix = str_pad((string) $i, strlen($copySuffix), '0', STR_PAD_LEFT);
                    $destPath = $dir . '/' . $base . '_' . $suffix . $ext;
                    if (!@copy($source, $destPath)) {
                        $results[] = ['path' => $destPath, 'success' => false];
                        continue;
                    }
                    $results[] = ['path' => $destPath, 'success' => true, 'size' => filesize($destPath)];
                }
            }

            return $this->success('文件复制成功，共 ' . count($results) . ' 份', $results);
        } catch (\Throwable $e) {
            $this->log('error', '文件复制异常', ['source' => $source, 'error' => $e->getMessage()]);
            return $this->failure('文件复制异常：' . $e->getMessage());
        }
    }
}
