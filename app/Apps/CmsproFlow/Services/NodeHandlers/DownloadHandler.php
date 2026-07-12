<?php

namespace App\Apps\CmsproFlow\Services\NodeHandlers;

use Illuminate\Support\Facades\Http;

/**
 * 文件下载节点处理器
 *
 * 从指定 URL 下载文件到本地路径。
 * 支持单个 URL 下载或批量下载列表。
 */
class DownloadHandler extends FileHandlerBase
{
    protected string $alias = 'download';
    protected string $name = '文件下载';

    public function execute(array $formData, array $context): array
    {
        $url = $this->getField($formData, 'url', '');
        $savePath = $this->getField($formData, 'save_path', '');
        $downloadList = $this->getField($formData, 'download_list', '');

        // 批量下载
        if (!empty($downloadList)) {
            return $this->batchDownload($downloadList, $savePath);
        }

        // 单个下载
        if (empty($url)) {
            return $this->failure('下载 URL 不能为空');
        }
        if (empty($savePath)) {
            return $this->failure('保存路径不能为空');
        }

        if (!$this->isPathSafe($savePath)) {
            return $this->failure('保存路径不安全');
        }

        return $this->downloadOne($url, $savePath);
    }

    protected function downloadOne(string $url, string $savePath): array
    {
        try {
            $dir = dirname($savePath);
            if (!$this->ensureDir($dir)) {
                return $this->failure('目录创建失败：' . $dir);
            }

            $response = Http::timeout(120)->get($url);

            if (!$response->successful()) {
                return $this->failure("下载失败：HTTP {$response->status()}");
            }

            $bytes = @file_put_contents($savePath, $response->body());
            if ($bytes === false) {
                return $this->failure('文件保存失败：' . $savePath);
            }

            return $this->success("下载成功，{$bytes} 字节", [
                'url' => $url,
                'path' => $savePath,
                'size' => $bytes,
            ]);
        } catch (\Throwable $e) {
            $this->log('error', '文件下载异常', ['url' => $url, 'error' => $e->getMessage()]);
            return $this->failure('文件下载异常：' . $e->getMessage());
        }
    }

    protected function batchDownload(string $list, string $baseDir): array
    {
        $urls = array_filter(array_map('trim', explode("\n", str_replace("\r\n", "\n", $list))));
        if (empty($urls)) {
            return $this->failure('下载列表为空');
        }

        $results = [];
        $success = 0;
        foreach ($urls as $url) {
            $filename = basename(parse_url($url, PHP_URL_PATH) ?: 'file_' . uniqid());
            $savePath = rtrim($baseDir, '/') . '/' . $filename;
            $r = $this->downloadOne($url, $savePath);
            $results[] = ['url' => $url, 'success' => $r['success'], 'message' => $r['message']];
            if ($r['success']) {
                $success++;
            }
        }

        return $this->success("批量下载完成，成功 {$success}/" . count($urls), $results);
    }
}
