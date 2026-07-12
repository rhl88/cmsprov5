<?php

namespace App\Apps\CmsproDouyindown\Services;

use App\Apps\CmsproDouyindown\Models\Video;
use App\Apps\CmsproDouyindown\Services\DouyinVideoDownloadService;
use App\Apps\CmsproLocalservice\Services\LocalServiceClient;
use Illuminate\Support\Facades\Log;

/**
 * 抖音无水印直链解析服务（核心）
 *
 * 通过浏览器自动化访问视频页，执行 JS 从 window._ROUTER_DATA 提取视频直链。
 * 降级策略：从 DOM 的 <video> 标签提取。
 */
class DouyinResolverService
{
    /**
     * @var DouyinLoginService|null
     */
    protected ?DouyinLoginService $loginService = null;

    /**
     * @var LocalServiceClient|null
     */
    protected ?LocalServiceClient $client = null;

    /**
     * 获取登录服务实例
     */
    protected function getLoginService(): DouyinLoginService
    {
        if ($this->loginService === null) {
            $this->loginService = app(DouyinLoginService::class);
        }
        return $this->loginService;
    }

    /**
     * 获取 LocalServiceClient 实例
     */
    protected function getClient(): LocalServiceClient
    {
        if ($this->client === null) {
            $this->client = app(LocalServiceClient::class);
        }
        return $this->client;
    }

    /**
     * 创建浏览器会话
     *
     * @return string browserId
     */
    protected function createBrowserSession(): string
    {
        $client = $this->getClient();
        $result = $client->exec('cmspro.douyindown', 'browser.open', [
            'timeout' => 30,
        ]);
        $browserId = $result['browser_id'] ?? '';
        if (empty($browserId)) {
            throw new \RuntimeException('创建浏览器会话失败：未返回 browser_id');
        }

        // 设置反爬请求头
        try {
            $client->exec('cmspro.douyindown', 'browser.set_headers', [
                'browser_id' => $browserId,
                'headers' => DouyinLoginService::BROWSER_HEADERS,
            ]);
        } catch (\Throwable $e) {
            Log::warning('设置浏览器请求头失败', [
                'browser_id' => $browserId,
                'error' => $e->getMessage(),
            ]);
        }

        return $browserId;
    }

    /**
     * 关闭浏览器会话
     */
    protected function closeBrowserSession(string $browserId): void
    {
        if (empty($browserId)) {
            return;
        }
        try {
            $this->getClient()->exec('cmspro.douyindown', 'browser.close', [
                'browser_id' => $browserId,
            ]);
        } catch (\Throwable $e) {
            Log::warning('关闭浏览器会话失败', [
                'browser_id' => $browserId,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * 在浏览器中执行 JS 脚本
     *
     * @return mixed
     */
    protected function evaluateJs(string $browserId, string $js)
    {
        $client = $this->getClient();
        $result = $client->exec('cmspro.douyindown', 'browser.evaluate', [
            'browser_id' => $browserId,
            'script' => $js,
        ]);
        return $result['result'] ?? null;
    }

    /**
     * 清晰度优先级（高到低）
     */
    protected const RATIO_PRIORITY = ['1080p', '720p', '540p', '480p'];

    /**
     * 解析视频对象的无水印直链
     *
     * @param Video $video 视频模型
     * @return string|null 直链URL或null
     */
    public function resolveDirectUrl(Video $video): ?string
    {
        if (empty($video->video_id)) {
            throw new \RuntimeException('视频 video_id 为空，无法解析');
        }

        // 标记为解析中
        $video->update([
            'resolve_status' => Video::STATUS_RESOLVING,
            'resolve_error' => null,
        ]);

        try {
            $directUrl = $this->resolveByVideoId($video->video_id);

            if (empty($directUrl)) {
                $video->update([
                    'resolve_status' => Video::STATUS_FAILED,
                    'resolve_error' => '未能从页面提取到视频直链',
                    'resolved_at' => now()->format('Y-m-d H:i:s'),
                ]);
                return null;
            }

            // 计算过期时间
            $expireHours = (int) $this->getConfigValue('direct_url_expire', 6);
            $expiresAt = now()->addHours($expireHours)->format('Y-m-d H:i:s');

            $video->update([
                'direct_url' => $directUrl,
                'direct_url_expires_at' => $expiresAt,
                'resolve_status' => Video::STATUS_SUCCESS,
                'resolve_error' => null,
                'resolved_at' => now()->format('Y-m-d H:i:s'),
            ]);

            // 解析成功后自动下载视频到本地（如果配置了下载路径）
            $this->triggerAutoDownload($video);

            return $directUrl;
        } catch (\Throwable $e) {
            Log::error('抖音直链解析失败', [
                'video_id' => $video->id,
                'douyin_video_id' => $video->video_id,
                'error' => $e->getMessage(),
            ]);

            $video->update([
                'resolve_status' => Video::STATUS_FAILED,
                'resolve_error' => $e->getMessage(),
                'resolved_at' => now()->format('Y-m-d H:i:s'),
            ]);

            throw $e;
        }
    }

    /**
     * 通过视频ID解析直链
     *
     * @param string $videoId 抖音视频ID
     * @return string|null
     */
    public function resolveByVideoId(string $videoId): ?string
    {
        $browserId = '';
        $client = $this->getClient();

        try {
            $browserId = $this->createBrowserSession();

            // 注入已保存的抖音 Cookie（如果存在）
            $this->getLoginService()->injectCookies($client, $browserId);

            $url = 'https://www.douyin.com/video/' . $videoId;
            $client->exec('cmspro.douyindown', 'browser.navigate', [
                'browser_id' => $browserId,
                'url' => $url,
                'timeout' => 60,
            ]);

            // 等待页面加载
            try {
                $client->exec('cmspro.douyindown', 'browser.wait_selector', [
                    'browser_id' => $browserId,
                    'selector' => '[class*="video-container"], [class*="player"], video',
                    'timeout' => 15,
                ]);
            } catch (\Throwable $e) {
                // 选择器等待失败不中断
            }

            // 额外等待确保 SSR 数据写入
            usleep(2000000); // 2秒

            // 策略1：从 _ROUTER_DATA 提取
            $directUrl = $this->extractFromRouterData($browserId);
            if (!empty($directUrl)) {
                return $directUrl;
            }

            // 策略2（降级）：从 DOM 的 <video> 标签提取
            $directUrl = $this->extractFromVideoDom($browserId);
            if (!empty($directUrl)) {
                return $directUrl;
            }

            return null;
        } finally {
            if ($browserId) {
                $this->closeBrowserSession($browserId);
            }
        }
    }

    /**
     * 从 window._ROUTER_DATA 提取视频直链
     */
    protected function extractFromRouterData(string $browserId): ?string
    {
        $js = <<<'JS'
        (function() {
            try {
                var routerData = window._ROUTER_DATA;
                if (!routerData || !routerData.loaderData) return null;

                // 遍历 loaderData 查找视频项
                var loaderData = routerData.loaderData;
                for (var key in loaderData) {
                    if (!loaderData.hasOwnProperty(key)) continue;
                    var item = loaderData[key];
                    if (!item) continue;

                    // 多种可能的数据路径
                    var videoItem = null;
                    if (item.videoInfoRes && item.videoInfoRes.item_list && item.videoInfoRes.item_list.length > 0) {
                        videoItem = item.videoInfoRes.item_list[0];
                    } else if (item.video && item.video.play_addr) {
                        videoItem = item;
                    } else if (item.aweme_detail && item.aweme_detail.video) {
                        videoItem = item.aweme_detail;
                    }

                    if (!videoItem || !videoItem.video || !videoItem.video.play_addr) continue;

                    var urlList = videoItem.video.play_addr.url_list;
                    if (!urlList || !urlList.length) continue;

                    return urlList;
                }
                return null;
            } catch (e) {
                return null;
            }
        })()
        JS;

        $urlList = $this->evaluateJs($browserId, $js);
        if (!is_array($urlList) || empty($urlList)) {
            return null;
        }

        return $this->selectBestUrl($urlList);
    }

    /**
     * 从 DOM 的 <video> 标签提取直链（降级策略）
     */
    protected function extractFromVideoDom(string $browserId): ?string
    {
        $js = <<<'JS'
        (function() {
            var videoEl = document.querySelector('video');
            if (!videoEl) return null;

            // 优先取 source 标签
            var sources = videoEl.querySelectorAll('source');
            var urls = [];
            for (var i = 0; i < sources.length; i++) {
                var src = sources[i].getAttribute('src') || '';
                if (src) urls.push(src);
            }

            // 取 video 的 src
            if (videoEl.src) urls.push(videoEl.src);

            // 取 currentSrc
            if (videoEl.currentSrc) urls.push(videoEl.currentSrc);

            return urls.length ? urls : null;
        })()
        JS;

        $urls = $this->evaluateJs($browserId, $js);
        if (!is_array($urls) || empty($urls)) {
            return null;
        }

        return $this->selectBestUrl($urls);
    }

    /**
     * 从 URL 列表中按清晰度优先级选择最佳直链
     */
    protected function selectBestUrl(array $urls): ?string
    {
        $urls = array_values(array_filter($urls, function ($url) {
            return is_string($url) && $url !== '';
        }));

        if (empty($urls)) {
            return null;
        }

        // 按清晰度优先级匹配
        foreach (self::RATIO_PRIORITY as $ratio) {
            foreach ($urls as $url) {
                if (stripos($url, 'ratio=' . $ratio) !== false) {
                    return $url;
                }
            }
        }

        // 无 ratio 参数时取第一个
        return $urls[0];
    }

    /**
     * 解析成功后触发自动下载（非阻塞，失败不中断解析流程）
     */
    protected function triggerAutoDownload(Video $video): void
    {
        try {
            $settings = app(DouyinLoginService::class)->getSettings();
            $downloadPath = $settings['download_path'] ?? '';

            if (empty($downloadPath)) {
                return; // 未配置下载路径，跳过
            }

            $downloadService = app(DouyinVideoDownloadService::class);
            $result = $downloadService->downloadVideo($video);

            if ($result['success']) {
                Log::info('解析后自动下载成功', [
                    'video_id' => $video->id,
                    'path' => $result['path'],
                ]);
            } else {
                Log::warning('解析后自动下载失败（非致命）', [
                    'video_id' => $video->id,
                    'message' => $result['message'],
                ]);
            }
        } catch (\Throwable $e) {
            Log::warning('解析后自动下载异常（非致命）', [
                'video_id' => $video->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * 从数据库读取配置值
     */
    protected function getConfigValue(string $name, $default = '')
    {
        try {
            $value = \App\Models\ConfigItem::where('code', 'app_cmspro_douyindown_' . $name)->value('value');
            return $value ?? $default;
        } catch (\Throwable $e) {
            return $default;
        }
    }
}
