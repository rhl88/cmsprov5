<?php

namespace App\Apps\CmsproVideoanalysis\Services;

use App\Apps\CmsproLocalservice\Services\LocalServiceClient;
use App\Apps\CmsproVideoanalysis\Models\VideoAnalysis;
use App\Apps\CmsproVideoanalysis\Models\VideoBlogger;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * 抖音采集服务
 * 通过浏览器自动化采集抖音博主视频信息
 */
class DouyinCrawlService
{
    /**
     * @var LocalServiceClient|null
     */
    protected ?LocalServiceClient $client = null;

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
        $result = $client->exec('cmspro.videoanalysis', 'browser.open', [
            'timeout' => 30,
        ]);
        $browserId = $result['browser_id'] ?? '';
        if (empty($browserId)) {
            throw new \RuntimeException('创建浏览器会话失败：未返回 browser_id');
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
            $this->getClient()->exec('cmspro.videoanalysis', 'browser.close', [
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
        $result = $client->exec('cmspro.videoanalysis', 'browser.evaluate', [
            'browser_id' => $browserId,
            'script' => $js,
        ]);
        return $result['result'] ?? null;
    }

    /**
     * 采集博主信息+视频列表
     */
    public function crawlBlogger(VideoBlogger $blogger, int $maxVideos = 0): array
    {
        if ($maxVideos <= 0) {
            $maxVideos = (int) $this->getConfigValue('max_videos_per_crawl', 10);
        }

        $browserId = '';
        $client = $this->getClient();
        $stats = ['blogger_updated' => false, 'videos_found' => 0, 'videos_new' => 0];

        try {
            $browserId = $this->createBrowserSession();

            $client->exec('cmspro.videoanalysis', 'browser.navigate', [
                'browser_id' => $browserId,
                'url' => $blogger->blogger_url,
                'timeout' => 60,
            ]);

            // 等待博主信息加载
            try {
                $client->exec('cmspro.videoanalysis', 'browser.wait_selector', [
                    'browser_id' => $browserId,
                    'selector' => '[class*="user-info"]',
                    'timeout' => 15,
                ]);
            } catch (\Throwable $e) {
                // 选择器等待失败不中断
            }

            // 提取博主信息
            $bloggerInfo = $this->extractBloggerInfo($browserId);
            if (!empty($bloggerInfo['nickname'])) {
                $blogger->update([
                    'nickname' => $bloggerInfo['nickname'] ?? $blogger->nickname,
                    'avatar' => $bloggerInfo['avatar'] ?? $blogger->avatar,
                    'follower_count' => $bloggerInfo['follower_count'] ?? $blogger->follower_count,
                    'description' => $bloggerInfo['description'] ?? $blogger->description,
                    'total_videos' => $bloggerInfo['total_videos'] ?? $blogger->total_videos,
                ]);
                $stats['blogger_updated'] = true;
            }

            // 滚动加载视频列表
            $videoList = $this->scrollLoadVideos($browserId, $maxVideos);
            $stats['videos_found'] = count($videoList);

            // 逐个提取视频元数据并保存
            foreach ($videoList as $videoData) {
                if (empty($videoData['video_id'])) {
                    continue;
                }

                // 视频去重
                $exists = VideoAnalysis::where('video_id', $videoData['video_id'])->exists();
                if (!$exists) {
                    VideoAnalysis::create([
                        'blogger_id' => $blogger->id,
                        'video_url' => $videoData['video_url'] ?? '',
                        'video_id' => $videoData['video_id'],
                        'title' => $videoData['title'] ?? '',
                        'cover_url' => $videoData['cover_url'] ?? '',
                        'duration' => $videoData['duration'] ?? 0,
                        'published_at' => $videoData['published_at'] ?? null,
                        'view_count' => $videoData['view_count'] ?? 0,
                        'like_count' => $videoData['like_count'] ?? 0,
                        'comment_count' => $videoData['comment_count'] ?? 0,
                        'share_count' => $videoData['share_count'] ?? 0,
                        'analysis_status' => VideoAnalysis::STATUS_PENDING,
                    ]);
                    $stats['videos_new']++;
                }
            }

            // 更新最后采集时间
            $blogger->update(['last_crawled_at' => now()->format('Y-m-d H:i:s')]);

            return $stats;
        } catch (\Throwable $e) {
            Log::error('抖音博主采集失败', [
                'blogger_id' => $blogger->id,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        } finally {
            if ($browserId) {
                $this->closeBrowserSession($browserId);
            }
        }
    }

    /**
     * 从博主URL解析博主ID
     */
    public function parseBloggerId(string $url): ?string
    {
        // 抖音博主URL格式：https://www.douyin.com/user/MS4wLjABAAAA...
        if (preg_match('#douyin\.com/user/([A-Za-z0-9_-]+)#', $url, $matches)) {
            return $matches[1];
        }

        return null;
    }

    /**
     * 通过JS提取博主信息
     */
    protected function extractBloggerInfo(string $browserId): array
    {
        $js = <<<'JS'
        (function() {
            var result = {};
            // 昵称
            var nicknameEl = document.querySelector('[class*="nickname"]') || document.querySelector('h1');
            result.nickname = nicknameEl ? nicknameEl.textContent.trim() : '';
            // 头像
            var avatarEl = document.querySelector('[class*="avatar"] img') || document.querySelector('.avatar img');
            result.avatar = avatarEl ? avatarEl.src : '';
            // 粉丝数
            var followerEl = document.querySelector('[class*="follower"] span') || document.querySelector('[class*="fans"]');
            result.follower_count = followerEl ? parseCount(followerEl.textContent.trim()) : 0;
            // 简介
            var descEl = document.querySelector('[class*="desc"]') || document.querySelector('[class*="bio"]');
            result.description = descEl ? descEl.textContent.trim() : '';
            // 视频总数
            var countEl = document.querySelector('[class*="count"] span') || document.querySelector('[class*="video-count"]');
            result.total_videos = countEl ? parseCount(countEl.textContent.trim()) : 0;

            function parseCount(str) {
                if (!str) return 0;
                str = str.replace(/,/g, '');
                if (str.indexOf('万') !== -1) return Math.round(parseFloat(str) * 10000);
                if (str.indexOf('亿') !== -1) return Math.round(parseFloat(str) * 100000000);
                return parseInt(str) || 0;
            }

            return result;
        })()
        JS;

        $result = $this->evaluateJs($browserId, $js);
        return is_array($result) ? $result : [];
    }

    /**
     * 滚动加载视频列表
     */
    protected function scrollLoadVideos(string $browserId, int $maxCount): array
    {
        // 滚动加载更多视频
        $scrollJs = <<<'JS'
        (function() {
            window.scrollTo(0, document.body.scrollHeight);
            return document.querySelectorAll('[class*="video-card"], [class*="aweme-card"], ul li a[href*="video"]').length;
        })()
        JS;

        $videos = [];
        $lastCount = 0;
        $scrollAttempts = 0;
        $maxScrollAttempts = 10;

        while ($scrollAttempts < $maxScrollAttempts && count($videos) < $maxCount) {
            $currentCount = $this->evaluateJs($browserId, $scrollJs);

            if ($currentCount === $lastCount) {
                $scrollAttempts++;
            } else {
                $scrollAttempts = 0;
                $lastCount = $currentCount;
            }

            // 等待新内容加载
            usleep(1500000); // 1.5秒

            // 提取当前可见的视频数据
            $extractJs = sprintf(<<<'JS'
            (function() {
                var items = document.querySelectorAll('[class*="video-card"], [class*="aweme-card"], ul li a[href*="video"]');
                var result = [];
                var max = %d;
                for (var i = 0; i < items.length && result.length < max; i++) {
                    var el = items[i];
                    var link = el.tagName === 'A' ? el : el.querySelector('a[href*="video"]');
                    if (!link) continue;
                    var href = link.getAttribute('href') || '';
                    var videoId = '';
                    var match = href.match(/video\/(\d+)/);
                    if (match) videoId = match[1];
                    if (!videoId) continue;

                    var titleEl = el.querySelector('[class*="title"]') || el.querySelector('p') || el.querySelector('span');
                    var coverEl = el.querySelector('img');
                    var statsEls = el.querySelectorAll('[class*="like"], [class*="comment"], [class*="share"]');

                    result.push({
                        video_id: videoId,
                        video_url: 'https://www.douyin.com/video/' + videoId,
                        title: titleEl ? titleEl.textContent.trim() : '',
                        cover_url: coverEl ? coverEl.src : '',
                        view_count: 0,
                        like_count: statsEls[0] ? parseInt(statsEls[0].textContent.replace(/[^0-9]/g, '')) || 0 : 0,
                        comment_count: statsEls[1] ? parseInt(statsEls[1].textContent.replace(/[^0-9]/g, '')) || 0 : 0,
                        share_count: statsEls[2] ? parseInt(statsEls[2].textContent.replace(/[^0-9]/g, '')) || 0 : 0,
                        duration: 0,
                        published_at: null
                    });
                }
                return result;
            })()
            JS, $maxCount);

            $videos = $this->evaluateJs($browserId, $extractJs) ?: [];

            if (count($videos) >= $maxCount) {
                break;
            }
        }

        return array_slice($videos, 0, $maxCount);
    }

    /**
     * 提取单个视频元数据
     */
    protected function extractVideoMeta(string $browserId, string $videoSelector): array
    {
        $js = sprintf(<<<'JS'
        (function() {
            var el = document.querySelector('%s');
            if (!el) return {};
            var link = el.tagName === 'A' ? el : el.querySelector('a[href*="video"]');
            var href = link ? link.getAttribute('href') : '';
            var videoId = '';
            var match = href.match(/video\/(\d+)/);
            if (match) videoId = match[1];
            var titleEl = el.querySelector('[class*="title"]') || el.querySelector('p');
            var coverEl = el.querySelector('img');
            return {
                video_id: videoId,
                video_url: videoId ? 'https://www.douyin.com/video/' + videoId : '',
                title: titleEl ? titleEl.textContent.trim() : '',
                cover_url: coverEl ? coverEl.src : '',
                view_count: 0,
                like_count: 0,
                comment_count: 0,
                share_count: 0,
                duration: 0,
                published_at: null
            };
        })()
        JS, addslashes($videoSelector));

        $result = $this->evaluateJs($browserId, $js);
        return is_array($result) ? $result : [];
    }

    /**
     * 下载视频音频
     */
    public function downloadAudio(string $videoUrl, string $savePath): string
    {
        try {
            $response = Http::withHeaders([
                'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36',
                'Referer' => 'https://www.douyin.com/',
            ])->timeout(120)->get($videoUrl);

            if ($response->successful()) {
                Storage::put($savePath, $response->body());
                return $savePath;
            }

            throw new \RuntimeException('下载音频失败，HTTP状态码：' . $response->status());
        } catch (\Throwable $e) {
            Log::error('下载视频音频失败', [
                'video_url' => $videoUrl,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    /**
     * 从数据库读取配置值
     */
    protected function getConfigValue(string $name, $default = '')
    {
        try {
            $value = \App\Models\ConfigItem::where('code', 'app_cmspro_videoanalysis_' . $name)->value('value');
            return $value ?? $default;
        } catch (\Throwable $e) {
            return $default;
        }
    }
}
