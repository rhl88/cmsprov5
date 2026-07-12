<?php

namespace App\Apps\CmsproDouyindown\Services;

use App\Apps\CmsproDouyindown\Models\Video;
use App\Apps\CmsproLocalservice\Services\LocalServiceClient;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * 抖音视频本地下载服务
 *
 * 解析成功后，将视频下载到配置的本地目录中。
 * 通过 LocalServiceClient 的 file.write + 直链下载机制实现。
 */
class DouyinVideoDownloadService
{
    /**
     * @var LocalServiceClient|null
     */
    protected ?LocalServiceClient $client = null;

    /**
     * @var DouyinLoginService|null
     */
    protected ?DouyinLoginService $loginService = null;

    protected function getClient(): LocalServiceClient
    {
        if ($this->client === null) {
            $this->client = app(LocalServiceClient::class);
        }
        return $this->client;
    }

    protected function getLoginService(): DouyinLoginService
    {
        if ($this->loginService === null) {
            $this->loginService = app(DouyinLoginService::class);
        }
        return $this->loginService;
    }

    /**
     * 获取配置的下载路径
     */
    public function getDownloadPath(): string
    {
        $settings = $this->getLoginService()->getSettings();
        $path = $settings['download_path'] ?? '';

        if (empty($path)) {
            return '';
        }

        // 确保路径存在
        $path = rtrim($path, '\\/');

        return $path;
    }

    /**
     * 下载视频到本地
     *
     * @param Video $video 视频模型
     * @return array{success: bool, message: string, path: string}
     */
    public function downloadVideo(Video $video): array
    {
        $downloadPath = $this->getDownloadPath();
        if (empty($downloadPath)) {
            return ['success' => false, 'message' => '未配置视频下载路径', 'path' => ''];
        }

        // 检查直链
        if (empty($video->direct_url)) {
            return ['success' => false, 'message' => '视频直链为空，无法下载', 'path' => ''];
        }

        $client = $this->getClient();
        if (!$client->isOnline()) {
            return ['success' => false, 'message' => '本地服务不可用，无法下载', 'path' => ''];
        }

        // 生成文件名：标题_视频ID.mp4（过滤非法字符）
        $safeTitle = preg_replace('/[\\\\\/:*?"<>|]/', '_', $video->title ?: 'video_' . $video->id);
        $safeTitle = Str::limit($safeTitle, 80, '');
        $fileName = $safeTitle . '_' . $video->video_id . '.mp4';
        $filePath = $downloadPath . '\\' . $fileName;

        // 检查文件是否已存在
        $checkRes = $client->exec('cmspro.douyindown', 'file.exists', [
            'path' => $filePath,
        ]);
        if (($checkRes['code'] ?? -1) === 0 && !empty($checkRes['data']['exists'])) {
            // 文件已存在，直接更新记录
            $video->update([
                'download_status' => 1,
                'download_path' => $filePath,
                'downloaded_at' => now()->format('Y-m-d H:i:s'),
            ]);
            return ['success' => true, 'message' => '文件已存在', 'path' => $filePath];
        }

        try {
            // 使用 system.exec 调用 curl 或 PowerShell 下载视频
            // 优先使用 PowerShell 的 Invoke-WebRequest
            $downloadCmd = sprintf(
                'powershell -Command "& {param($u,$f) try{$w=new-object System.Net.WebClient;$w.DownloadFile($u,$f);Write-Output \'ok\'}catch{$_.Exception.Message}}" -u "%s" -f "%s"',
                $video->direct_url,
                $filePath
            );

            $result = $client->exec('cmspro.douyindown', 'system.exec', [
                'command' => $downloadCmd,
                'timeout' => 300, // 5分钟超时
            ]);

            if (($result['code'] ?? -1) !== 0) {
                $errMsg = $result['message'] ?? '下载命令执行失败';
                Log::error('视频下载失败', ['video_id' => $video->id, 'error' => $errMsg]);
                return ['success' => false, 'message' => $errMsg, 'path' => ''];
            }

            // 验证文件是否下载成功
            $checkRes = $client->exec('cmspro.douyindown', 'file.info', [
                'path' => $filePath,
            ]);
            $fileExists = ($checkRes['code'] ?? -1) === 0 && !empty($checkRes['data']['exists']);
            $fileSize = $checkRes['data']['size'] ?? 0;

            if (!$fileExists || $fileSize <= 0) {
                $stdout = $result['data']['stdout'] ?? '';
                Log::warning('视频文件验证失败', ['video_id' => $video->id, 'stdout' => $stdout]);
                return ['success' => false, 'message' => '下载后文件验证失败', 'path' => ''];
            }

            // 更新数据库记录
            $video->update([
                'download_status' => 1,
                'download_path' => $filePath,
                'downloaded_at' => now()->format('Y-m-d H:i:s'),
            ]);

            Log::info('视频下载成功', [
                'video_id' => $video->id,
                'file_path' => $filePath,
                'file_size' => $fileSize,
            ]);

            return ['success' => true, 'message' => '下载成功', 'path' => $filePath];
        } catch (\Throwable $e) {
            Log::error('视频下载异常', [
                'video_id' => $video->id,
                'error' => $e->getMessage(),
            ]);
            return ['success' => false, 'message' => '下载异常：' . $e->getMessage(), 'path' => ''];
        }
    }

    /**
     * 批量下载视频
     *
     * @param array $videoIds 视频ID数组
     * @return array{success: int, failed: array, results: array}
     */
    public function batchDownload(array $videoIds): array
    {
        $success = 0;
        $failed = [];

        foreach ($videoIds as $vid) {
            $video = Video::find((int) $vid);
            if (!$video) {
                $failed[] = ['video_id' => $vid, 'message' => '视频不存在'];
                continue;
            }

            $result = $this->downloadVideo($video);
            if ($result['success']) {
                $success++;
            } else {
                $failed[] = ['video_id' => $vid, 'message' => $result['message']];
            }
        }

        return [
            'success' => $success,
            'failed' => $failed,
            'results' => compact('success', 'failed'),
        ];
    }
}
