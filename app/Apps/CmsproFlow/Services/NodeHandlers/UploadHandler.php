<?php

namespace App\Apps\CmsproFlow\Services\NodeHandlers;

use Illuminate\Support\Facades\Http;

/**
 * 文件上传节点处理器
 *
 * 将本地文件上传到指定 URL 或存储服务。
 * 支持 URL 上传方式。
 */
class UploadHandler extends FileHandlerBase
{
    protected string $alias = 'upload';
    protected string $name = '文件上传';

    public function execute(array $formData, array $context): array
    {
        $filePath = $this->getField($formData, 'file_path', '');
        $url = $this->getField($formData, 'url', '');
        $uploadType = (int) $this->getField($formData, 'upload_type', 1);

        if (empty($filePath)) {
            return $this->failure('文件路径不能为空');
        }
        if (empty($url)) {
            return $this->failure('上传 URL 不能为空');
        }

        if (!$this->isPathSafe($filePath)) {
            return $this->failure('文件路径不安全');
        }

        if (!is_file($filePath)) {
            return $this->failure('文件不存在：' . $filePath);
        }

        // 仅支持 URL 方式（1=URL），其他类型暂不支持
        if ($uploadType !== 1) {
            return $this->failure('当前仅支持 URL 上传方式（upload_type=1）');
        }

        try {
            $content = @file_get_contents($filePath);
            if ($content === false) {
                return $this->failure('文件读取失败：' . $filePath);
            }

            $filename = basename($filePath);
            $response = Http::timeout(120)
                ->attach('file', $content, $filename)
                ->post($url);

            if (!$response->successful()) {
                return $this->failure("上传失败：HTTP {$response->status()}");
            }

            return $this->success('文件上传成功', [
                'url' => $url,
                'file' => $filename,
                'size' => strlen($content),
                'response' => $response->body(),
            ]);
        } catch (\Throwable $e) {
            $this->log('error', '文件上传异常', ['path' => $filePath, 'error' => $e->getMessage()]);
            return $this->failure('文件上传异常：' . $e->getMessage());
        }
    }
}
