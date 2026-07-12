<?php

namespace App\Apps\CmsproVideoanalysis\Services;

use App\Apps\CmsproVideoanalysis\Models\VideoAnalysis;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Process\Process;

/**
 * 音频提取服务
 *
 * 职责：从视频 URL 下载视频 → ffmpeg 提取音频 → 返回本地音频文件路径
 *
 * downloadVideoFile 为可插拔接口，当前默认走 Http::get 直链下载；
 * 抖音等平台的 blob: URL 场景记日志跳过，后续可覆写本方法增强。
 */
class AudioExtractor
{
    /**
     * 临时文件存储目录
     */
    protected function tempDir(): string
    {
        $dir = storage_path('app/videoanalysis');
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        return $dir;
    }

    /**
     * 下载视频文件到本地临时路径
     *
     * 可插拔接口：默认走 Http::get 直链下载；
     * blob: URL / 防盗链场景返回 null，后续可覆写本方法实现浏览器拦截等增强方案。
     *
     * @return string|null 成功返回本地视频文件绝对路径
     */
    public function downloadVideoFile(VideoAnalysis $video): ?string
    {
        $videoUrl = (string) ($video->video_url ?? '');

        if (empty($videoUrl)) {
            Log::info('视频URL为空，跳过下载', ['video_id' => $video->id]);
            return null;
        }

        // blob: URL 只能在浏览器内访问，无法直接 HTTP 下载
        if (str_starts_with($videoUrl, 'blob:')) {
            Log::info('视频为blob URL，当前下载器不支持，跳过', [
                'video_id' => $video->id,
                'url'      => $videoUrl,
            ]);
            return null;
        }

        $savePath = $this->tempDir() . '/' . $this->buildFilename($video, 'mp4');

        try {
            $response = Http::withHeaders([
                'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0 Safari/537.36',
                'Referer'    => 'https://www.douyin.com/',
            ])->timeout(180)->get($videoUrl);

            if (!$response->successful()) {
                Log::error('视频下载失败：HTTP错误', [
                    'video_id' => $video->id,
                    'url'      => $videoUrl,
                    'status'   => $response->status(),
                ]);
                return null;
            }

            $body = $response->body();
            if (empty($body)) {
                Log::error('视频下载失败：响应体为空', ['video_id' => $video->id, 'url' => $videoUrl]);
                return null;
            }

            file_put_contents($savePath, $body);
            return $savePath;
        } catch (\Throwable $e) {
            Log::error('视频下载异常', [
                'video_id' => $video->id,
                'url'      => $videoUrl,
                'error'    => $e->getMessage(),
            ]);
            return null;
        }
    }

    /**
     * 用 ffmpeg 从视频提取音频
     *
     * @param string $videoPath 本地视频文件绝对路径
     * @param string $format    输出音频格式（mp3/wav）
     * @return string|null 成功返回音频文件绝对路径
     */
    public function extractAudio(string $videoPath, string $format = 'mp3'): ?string
    {
        if (!is_file($videoPath)) {
            Log::error('音频提取失败：视频文件不存在', ['path' => $videoPath]);
            return null;
        }

        $audioPath = preg_replace('/\.[^.]+$/', '', $videoPath) . '.' . $format;

        // ffmpeg 参数：-vn 去除视频流，-acodec 指定音频编码
        if ($format === 'wav') {
            $command = ['ffmpeg', '-y', '-i', $videoPath, '-vn', '-acodec', 'pcm_s16le', '-ar', '16000', '-ac', '1', $audioPath];
        } else {
            $command = ['ffmpeg', '-y', '-i', $videoPath, '-vn', '-acodec', 'libmp3lame', '-q:a', '4', $audioPath];
        }

        try {
            $process = new Process($command);
            $process->setTimeout(300);
            $process->run();

            if (!$process->isSuccessful()) {
                Log::error('ffmpeg音频提取失败', [
                    'video_path' => $videoPath,
                    'exit_code'  => $process->getExitCode(),
                    'error'      => $process->getErrorOutput(),
                ]);
                return null;
            }

            if (!is_file($audioPath)) {
                Log::error('ffmpeg音频提取失败：输出文件未生成', ['video_path' => $videoPath, 'audio_path' => $audioPath]);
                return null;
            }

            return $audioPath;
        } catch (\Throwable $e) {
            Log::error('ffmpeg音频提取异常', [
                'video_path' => $videoPath,
                'error'      => $e->getMessage(),
            ]);
            return null;
        }
    }

    /**
     * 组合：下载视频 + 提取音频，返回最终音频文件路径
     *
     * 调用方需在用完后调用 cleanup() 清理返回的音频文件。
     *
     * @return string|null 成功返回本地音频文件绝对路径
     */
    public function getAudioFile(VideoAnalysis $video): ?string
    {
        $videoPath = $this->downloadVideoFile($video);
        if (!$videoPath) {
            return null;
        }

        $audioPath = $this->extractAudio($videoPath);

        // 下载的视频文件已无用，立即清理
        $this->cleanup($videoPath);

        return $audioPath;
    }

    /**
     * 清理临时文件
     */
    public function cleanup(string ...$paths): void
    {
        foreach ($paths as $path) {
            if ($path && is_file($path)) {
                @unlink($path);
            }
        }
    }

    /**
     * 构建临时文件名（video_id + 随机串避免并发冲突）
     */
    protected function buildFilename(VideoAnalysis $video, string $ext): string
    {
        $videoId = (string) ($video->video_id ?: $video->id);
        $random = bin2hex(random_bytes(4));
        return sprintf('va_%s_%s.%s', $videoId, $random, $ext);
    }
}
