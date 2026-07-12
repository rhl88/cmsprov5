<?php

namespace App\Apps\CmsproDouyindown\Services;

use App\Apps\CmsproDouyindown\Models\Blogger;
use App\Apps\CmsproDouyindown\Models\Video;
use App\Apps\CmsproLocalservice\Services\LocalServiceClient;
use Illuminate\Support\Facades\Log;

/**
 * 抖音抓取服务
 * 通过浏览器自动化抓取博主信息和视频列表
 */
class DouyinCrawlService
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
        $browserId = $result['data']['browser_id'] ?? '';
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
        return $result['data']['result'] ?? null;
    }

    /**
     * 在浏览器页面上下文中执行异步 JS 脚本（等待 Promise 完成）
     *
     * @return mixed
     */
    protected function evaluateJsAsync(string $browserId, string $js)
    {
        $client = $this->getClient();
        $result = $client->exec('cmspro.douyindown', 'browser.evaluate', [
            'browser_id' => $browserId,
            'script' => $js,
            'await_promise' => true,
        ]);
        return $result['data']['result'] ?? null;
    }

    /**
     * 从用户输入（抖音号或URL）解析出 sec_uid 和 blogger_url
     *
     * @param string $input 抖音号或博主主页URL
     * @return array|null ['sec_uid' => ..., 'blogger_url' => ...] 或 null
     */
    public function parseDouyinId(string $input): ?array
    {
        $input = trim($input);
        if ($input === '') {
            return null;
        }

        // URL 输入：直接正则提取 sec_uid
        if (preg_match('#douyin\.com/user/([A-Za-z0-9_-]+)#', $input, $matches)) {
            $secUid = $matches[1];
            return [
                'sec_uid' => $secUid,
                'blogger_url' => 'https://www.douyin.com/user/' . $secUid,
            ];
        }

        // 纯抖音号输入：通过搜索页解析
        if (preg_match('#^[A-Za-z0-9_-]+$#', $input)) {
            return $this->parseDouyinIdBySearch($input);
        }

        return null;
    }

    /**
     * 通过搜索页解析抖音号对应的 sec_uid
     */
    protected function parseDouyinIdBySearch(string $douyinId): ?array
    {
        $browserId = '';
        $client = $this->getClient();

        try {
            $browserId = $this->createBrowserSession();

            // 注入已保存的抖音 Cookie（如果存在）
            $this->getLoginService()->injectCookies($client, $browserId);

            $searchUrl = 'https://www.douyin.com/search/' . urlencode($douyinId) . '?type=user';
            $client->exec('cmspro.douyindown', 'browser.navigate', [
                'browser_id' => $browserId,
                'url' => $searchUrl,
                'timeout' => 60,
            ]);

            // 等待搜索结果加载
            try {
                $client->exec('cmspro.douyindown', 'browser.wait_selector', [
                    'browser_id' => $browserId,
                    'selector' => '[class*="user-item"], [class*="search-result"]',
                    'timeout' => 15,
                ]);
            } catch (\Throwable $e) {
                // 选择器等待失败不中断，继续尝试提取
            }

            // 提取首个用户匹配的 sec_uid
            $js = <<<'JS'
            (function() {
                var link = document.querySelector('a[href*="/user/"]');
                if (!link) return null;
                var href = link.getAttribute('href') || '';
                var match = href.match(/\/user\/([A-Za-z0-9_-]+)/);
                if (!match) return null;
                return {
                    sec_uid: match[1],
                    blogger_url: 'https://www.douyin.com/user/' + match[1]
                };
            })()
            JS;

            $result = $this->evaluateJs($browserId, $js);
            return is_array($result) && !empty($result['sec_uid']) ? $result : null;
        } catch (\Throwable $e) {
            Log::error('抖音号解析失败', [
                'douyin_id' => $douyinId,
                'error' => $e->getMessage(),
            ]);
            return null;
        } finally {
            if ($browserId) {
                $this->closeBrowserSession($browserId);
            }
        }
    }

    /**
     * 抓取博主信息和视频列表
     *
     * @param Blogger $blogger 博主模型
     * @param int $maxVideos 最大抓取视频数（0表示使用配置默认值）
     * @return array ['blogger_updated' => bool, 'videos_found' => int, 'videos_new' => int]
     */
    public function crawlBlogger(Blogger $blogger, int $maxVideos = 0): array
    {
        if ($maxVideos <= 0) {
            $maxVideos = (int) $this->getConfigValue('crawl_max_videos', 20);
        }

        if (empty($blogger->sec_uid)) {
            throw new \RuntimeException('博主 sec_uid 为空，无法抓取');
        }

        $browserId = '';
        $client = $this->getClient();
        $stats = ['blogger_updated' => false, 'videos_found' => 0, 'videos_new' => 0];

        try {
            $browserId = $this->createBrowserSession();

            // 注入已保存的抖音 Cookie（如果存在）
            $this->getLoginService()->injectCookies($client, $browserId);

            $client->exec('cmspro.douyindown', 'browser.navigate', [
                'browser_id' => $browserId,
                'url' => $blogger->blogger_url,
                'timeout' => 60,
            ]);

            // 等待博主信息加载
            try {
                $client->exec('cmspro.douyindown', 'browser.wait_selector', [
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

            // 通过抖音 Web API 抓取视频列表（页面上下文 fetch，自动携带 Cookie 与签名）
            $videoList = $this->fetchVideosViaApi($browserId, $blogger->sec_uid, $maxVideos);
            // API 抓取失败时降级为 DOM 滚动
            if (empty($videoList)) {
                Log::info('API抓取未获得视频，降级为DOM滚动');
                $videoList = $this->scrollLoadVideos($browserId, $maxVideos);
            }
            $stats['videos_found'] = count($videoList);

            // 逐个保存视频元数据
            foreach ($videoList as $videoData) {
                if (empty($videoData['video_id'])) {
                    continue;
                }

                $exists = Video::where('video_id', $videoData['video_id'])->exists();
                if (!$exists) {
                    Video::create([
                        'blogger_id' => $blogger->id,
                        'video_id' => $videoData['video_id'],
                        'video_url' => $videoData['video_url'] ?? '',
                        'title' => $videoData['title'] ?? '',
                        'cover_url' => $videoData['cover_url'] ?? '',
                        'duration' => $videoData['duration'] ?? 0,
                        'published_at' => $videoData['published_at'] ?? null,
                        'view_count' => $videoData['view_count'] ?? 0,
                        'like_count' => $videoData['like_count'] ?? 0,
                        'comment_count' => $videoData['comment_count'] ?? 0,
                        'share_count' => $videoData['share_count'] ?? 0,
                        'resolve_status' => Video::STATUS_PENDING,
                    ]);
                    $stats['videos_new']++;
                }
            }

            // 更新最后抓取时间
            $blogger->update(['last_crawled_at' => now()->format('Y-m-d H:i:s')]);

            // 触发抓取完成 Hook
            $this->triggerHook('douyindown.blogger.crawled', $blogger, $stats);

            return $stats;
        } catch (\Throwable $e) {
            Log::error('抖音博主抓取失败', [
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
     * 通过JS提取博主信息
     */
    protected function extractBloggerInfo(string $browserId): array
    {
        $js = <<<'JS'
        (function() {
            var result = {};
            var nicknameEl = document.querySelector('[class*="nickname"]') || document.querySelector('h1');
            result.nickname = nicknameEl ? nicknameEl.textContent.trim() : '';
            var avatarEl = document.querySelector('[class*="avatar"] img') || document.querySelector('.avatar img');
            result.avatar = avatarEl ? avatarEl.src : '';
            var followerEl = document.querySelector('[class*="follower"] span') || document.querySelector('[class*="fans"]');
            result.follower_count = followerEl ? parseCount(followerEl.textContent.trim()) : 0;
            var descEl = document.querySelector('[class*="desc"]') || document.querySelector('[class*="bio"]');
            result.description = descEl ? descEl.textContent.trim() : '';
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
     * 通过抖音 Web API 抓取博主视频列表
     *
     * 在已导航到抖音站点的页面上下文中使用 fetch 调用 /aweme/v1/web/aweme/post/ 接口，
     * 由页面内的抖音签名 JS 自动补全 a_bogus 等签名参数，并携带登录 Cookie。
     * 采用 max_cursor 分页，直到抓满 maxCount 或没有更多数据。
     *
     * @param string $browserId 浏览器会话 ID
     * @param string $secUid    博主 sec_uid
     * @param int    $maxCount  最大抓取数量
     * @return array 视频数据数组
     */
    protected function fetchVideosViaApi(string $browserId, string $secUid, int $maxCount): array
    {
        // 诊断：测试 evaluateJsAsync 是否正常工作
        $testResult = $this->evaluateJsAsync($browserId, '(async function(){ return {test:1,ts:Date.now()}; })()');
        if (!is_array($testResult) || !isset($testResult['test'])) {
            Log::error('evaluateJsAsync 不可用，async JS 返回异常', ['test_result' => $testResult]);
            return [];
        }
        Log::info('evaluateJsAsync 诊断正常', ['test_result' => $testResult]);

        // 诊断：检查当前页面 URL 和签名 SDK 可用性
        $diagJs = <<<'JS'
        (function() {
            var url = location.href;
            var hasBytedAcrawler = typeof window.byted_acrawler !== 'undefined';
            var hasWebmssdk = typeof window._webmsxk !== 'undefined' || typeof window.__ac_nonce !== 'undefined';
            return { url: url, byted_acrawler: hasBytedAcrawler, webmssdk: hasWebmssdk };
        })()
        JS;
        $diag = $this->evaluateJs($browserId, $diagJs);
        Log::info('页面诊断信息', ['sec_uid' => $secUid, 'diag' => $diag]);

        // 确保页面在抖音域名上，否则导航到抖音首页加载签名 SDK
        $currentUrl = $diag['url'] ?? '';
        if (strpos($currentUrl, 'douyin.com') === false) {
            Log::warning('当前页面不在抖音域名，导航到首页加载签名SDK', ['current_url' => $currentUrl]);
            $this->getClient()->exec('cmspro.douyindown', 'browser.navigate', [
                'browser_id' => $browserId,
                'url' => 'https://www.douyin.com',
                'timeout' => 30,
            ]);
            usleep(3000000); // 3秒等待页面加载
        }

        $videos = [];
        $maxCursor = 0;
        $pageCount = 0;
        $maxPages = 15; // 分页安全上限，防止死循环

        while (count($videos) < $maxCount && $pageCount < $maxPages) {
            $pageCount++;
            $count = min(18, $maxCount - count($videos));

            $js = sprintf(<<<'JS'
            (async function() {
                var params = new URLSearchParams({
                    device_platform: 'webapp',
                    aid: '6383',
                    channel: 'channel_pc_web',
                    sec_user_id: '%s',
                    max_cursor: '%d',
                    locate_query: 'false',
                    show_live_replay_strategy: '1',
                    need_time_list: '1',
                    time_list_query: '0',
                    whale_cut_token: '',
                    cut_version: '1',
                    count: '%d',
                    publish_video_strategy_type: '2',
                    version_code: '170400',
                    version_name: '17.4.0',
                    cookie_enabled: 'true',
                    platform: 'PC',
                    downlink: '10'
                });
                var url = 'https://www.douyin.com/aweme/v1/web/aweme/post/?' + params.toString();
                try {
                    var resp = await fetch(url, {
                        method: 'GET',
                        headers: { 'Accept': 'application/json, text/plain, */*' },
                        credentials: 'include'
                    });
                    var text = await resp.text();
                    if (!text) return { error: 'empty_response', status: resp.status, url: url };
                    try {
                        var data = JSON.parse(text);
                    } catch(pe) {
                        return { error: 'json_parse_error', raw: text.substring(0, 200), status: resp.status };
                    }
                    if (data.status_code !== 0) {
                        return { error: 'api_status_error', status_code: data.status_code, status: resp.status };
                    }
                    return {
                        status_code: data.status_code,
                        has_more: data.has_more,
                        max_cursor: data.max_cursor,
                        aweme_list: (data.aweme_list || []).map(function(a) {
                            var v = (a.video || {});
                            var stats = (a.statistics || {});
                            var cover = '';
                            if (v.cover && v.cover.url_list && v.cover.url_list.length) cover = v.cover.url_list[0];
                            return {
                                video_id: a.aweme_id || '',
                                title: (a.desc || '').substring(0, 100),
                                cover_url: cover,
                                duration: v.duration ? Math.round(v.duration / 1000) : 0,
                                create_time: a.create_time || 0,
                                digg_count: stats.digg_count || 0,
                                comment_count: stats.comment_count || 0,
                                share_count: stats.share_count || 0,
                                play_count: stats.play_count || 0
                            };
                        })
                    };
                } catch (e) {
                    return { error: String(e), url: url };
                }
            })()
            JS, addslashes($secUid), $maxCursor, $count);

            $resp = $this->evaluateJsAsync($browserId, $js);
            Log::debug('API分页请求结果', ['page' => $pageCount, 'max_cursor' => $maxCursor, 'resp_type' => gettype($resp)]);

            if (!is_array($resp)) {
                Log::warning('抖音视频API返回非数组', ['blogger_sec_uid' => $secUid, 'resp' => $resp, 'page' => $pageCount]);
                break;
            }
            if (!empty($resp['error'])) {
                Log::warning('抖音视频API请求异常', ['blogger_sec_uid' => $secUid, 'error' => $resp['error'], 'resp' => $resp]);
                break;
            }

            $awemeList = $resp['aweme_list'] ?? [];
            foreach ($awemeList as $item) {
                if (empty($item['video_id'])) {
                    continue;
                }
                $videos[] = [
                    'video_id' => $item['video_id'],
                    'video_url' => 'https://www.douyin.com/video/' . $item['video_id'],
                    'title' => $item['title'] ?? '',
                    'cover_url' => $item['cover_url'] ?? '',
                    'duration' => (int) ($item['duration'] ?? 0),
                    'published_at' => !empty($item['create_time'])
                        ? date('Y-m-d H:i:s', (int) $item['create_time'])
                        : null,
                    'view_count' => (int) ($item['play_count'] ?? 0),
                    'like_count' => (int) ($item['digg_count'] ?? 0),
                    'comment_count' => (int) ($item['comment_count'] ?? 0),
                    'share_count' => (int) ($item['share_count'] ?? 0),
                ];
                if (count($videos) >= $maxCount) {
                    break;
                }
            }

            // 判断是否还有下一页
            $hasMore = !empty($resp['has_more']);
            $maxCursor = (int) ($resp['max_cursor'] ?? 0);
            if (!$hasMore || $maxCursor <= 0 || empty($awemeList)) {
                break;
            }

            usleep(800000); // 0.8秒，降低风控风险
        }

        return array_slice($videos, 0, $maxCount);
    }

    /**
     * 滚动加载视频列表
     */
    protected function scrollLoadVideos(string $browserId, int $maxCount): array
    {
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

            usleep(1500000); // 1.5秒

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
     * 触发 Hook
     */
    protected function triggerHook(string $hookName, ...$args): void
    {
        try {
            $hookManager = app(\App\Services\HookManager::class);
            $hookManager->doAction($hookName, ...$args);
        } catch (\Throwable $e) {
            Log::warning('触发Hook失败', [
                'hook' => $hookName,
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
