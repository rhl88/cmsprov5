<?php

namespace App\Apps\CmsproDouyindown\Services;

use App\Apps\CmsproLocalservice\Services\LocalServiceClient;
use App\Models\ConfigGroup;
use App\Models\ConfigItem;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * 抖音登录服务
 * 支持扫码登录和手动 Cookie 管理，提供 Cookie 的存储、注入、验证能力
 */
class DouyinLoginService
{
    /**
     * 配置组 code
     */
    protected const CONFIG_GROUP_CODE = 'cmspro_douyindown';

    /**
     * 配置组名称
     */
    protected const CONFIG_GROUP_NAME = '抖音下载配置';

    /**
     * Cookie 存储的 ConfigItem code
     */
    protected const COOKIE_CODE = 'app_cmspro_douyindown_douyin_session';

    /**
     * 扫码登录 session 缓存前缀
     */
    protected const SCAN_CACHE_PREFIX = 'douyindown_scan_';

    /**
     * Chrome 登录 session 缓存前缀
     */
    protected const CHROME_LOGIN_CACHE_PREFIX = 'douyindown_chrome_';

    /**
     * 扫码登录超时（秒）
     */
    protected const SCAN_TIMEOUT = 120;

    /**
     * 扫码登录轮询间隔（秒）
     */
    protected const SCAN_POLL_INTERVAL = 3;

    /**
     * 反爬请求头清单
     */
    public const BROWSER_HEADERS = [
        'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,image/avif,image/webp,image/apng,*/*;q=0.8',
        'Accept-Language' => 'zh-CN,zh;q=0.9',
        'Connection' => 'keep-alive',
        'Sec-Ch-Ua' => '"Not_A Brand";v="8", "Chromium";v="120", "Google Chrome";v="120"',
        'Sec-Ch-Ua-Mobile' => '?0',
        'Sec-Ch-Ua-Platform' => '"Windows"',
        'Sec-Fetch-Dest' => 'document',
        'Sec-Fetch-Mode' => 'navigate',
        'Sec-Fetch-Site' => 'none',
        'Sec-Fetch-User' => '?1',
        'Upgrade-Insecure-Requests' => '1',
    ];

    // ============================================================
    //  Chrome 网页登录
    // ============================================================

    /**
     * 启动 Chrome 网页登录。
     *
     * 在用户交互桌面会话中启动 Chrome 浏览器并导航到抖音登录页，
     * 用户手动输入账号密码登录。登录完成后点击「保存状态」保存 Cookie。
     *
     * @return array{session_token: string}
     * @throws \RuntimeException
     */
    public function startChromeLogin(): array
    {
        $client = app(LocalServiceClient::class);

        if (!$client->isOnline()) {
            throw new \RuntimeException('本地服务不可用，请先在后台启动服务');
        }

        // 在用户交互桌面会话中启动浏览器
        $res = $client->exec('cmspro.douyindown', 'browser.open_interactive', [
            'debug_port' => 9222,
        ], 30);

        $browserId = '';
        if (($res['code'] ?? -1) === 0 && !empty($res['data']['browser_id'])) {
            $browserId = $res['data']['browser_id'];
        } else {
            // 降级：尝试普通模式
            Log::warning('交互式浏览器启动失败，降级为 headless:new 模式', ['res' => $res]);
            $res = $client->exec('cmspro.douyindown', 'browser.open', ['headless' => true]);
            if (($res['code'] ?? -1) !== 0 || empty($res['data']['browser_id'])) {
                throw new \RuntimeException('打开浏览器失败：' . ($res['message'] ?? '未知错误'));
            }
            $browserId = $res['data']['browser_id'];
        }

        try {
            // 设置反爬请求头
            $this->setBrowserHeaders($client, $browserId);

            // 导航到抖音登录页
            $res = $client->exec('cmspro.douyindown', 'browser.navigate', [
                'browser_id' => $browserId,
                'url' => 'https://www.douyin.com',
                'wait_seconds' => 5,
            ], 60);

            // 注入反检测 JS
            $this->injectAntiDetectionJs($client, $browserId);
        } catch (\Throwable $e) {
            Log::warning('Chrome 登录初始化异常（浏览器可能已打开）', ['error' => $e->getMessage()]);
        }

        // 生成 sessionToken 并写入 Cache（不关闭浏览器，等用户手动登录后保存状态）
        $sessionToken = Str::random(32);
        Cache::put(self::CHROME_LOGIN_CACHE_PREFIX . $sessionToken, [
            'browser_id' => $browserId,
            'started_at' => time(),
        ], now()->addHours(2));

        Log::info('Chrome 网页登录已启动', ['session_token' => $sessionToken, 'browser_id' => $browserId]);

        return [
            'session_token' => $sessionToken,
        ];
    }

    /**
     * 保存 Chrome 登录状态。
     *
     * 读取当前 Chrome 浏览器中的 Cookie 和登录信息并保存到数据库。
     *
     * @return array{success: bool, message: string, cookie_count?: int, nickname?: string}
     */
    public function saveChromeLoginState(string $sessionToken): array
    {
        $cacheKey = self::CHROME_LOGIN_CACHE_PREFIX . $sessionToken;
        $data = Cache::get($cacheKey);

        if (!$data) {
            return ['success' => false, 'message' => '会话已过期，请重新启动 Chrome 登录'];
        }

        $client = app(LocalServiceClient::class);
        $browserId = $data['browser_id'] ?? '';

        try {
            // 检查是否已登录
            if (!$this->isLoggedIn($client, $browserId)) {
                return ['success' => false, 'message' => '当前浏览器尚未登录抖音，请先在 Chrome 中完成登录'];
            }

            // 读取 Cookie 和登录信息
            $cookies = $this->getPageCookies($client, $browserId);
            if (empty($cookies)) {
                return ['success' => false, 'message' => '未读取到抖音 Cookie，请确认已在 Chrome 中登录抖音'];
            }

            $loginInfo = $this->extractLoginInfo($client, $browserId);

            // 保存 Cookie 数据
            $this->saveCookiesData($cookies, $loginInfo);

            // 清除缓存
            Cache::forget($cacheKey);

            Log::info('Chrome 登录状态已保存', [
                'session_token' => $sessionToken,
                'cookie_count' => count($cookies),
                'nickname' => $loginInfo['nickname'] ?? '',
            ]);

            return [
                'success' => true,
                'message' => '登录状态保存成功',
                'cookie_count' => count($cookies),
                'nickname' => $loginInfo['nickname'] ?? '',
            ];
        } catch (\Throwable $e) {
            Log::error('保存 Chrome 登录状态异常', ['error' => $e->getMessage()]);
            return ['success' => false, 'message' => '保存失败：' . $e->getMessage()];
        }
    }

    // ============================================================
    //  扫码登录
    // ============================================================

    /**
     * 发起扫码登录。
     *
     * 流程：
     * 1. 使用 browser.open_interactive 在用户交互桌面会话中启动 Chrome
     *    （绕过 Windows 服务 Session 0 隔离，Chrome 能正确加载 CSS/JS）
     * 2. 导航到 https://www.douyin.com/user/self
     * 3. 等待 #douyin_login_comp_flat_panel 出现
     * 4. 检查「一键登录」按钮，有则点击
     * 5. 等待二维码 img 出现，读取 base64 src
     *
     * @return array{session_token: string, qrcode: ?string}
     * @throws \RuntimeException 本地服务不可用或浏览器操作失败时抛出
     */
    public function startScanLogin(): array
    {
        $client = app(LocalServiceClient::class);

        if (!$client->isOnline()) {
            throw new \RuntimeException('本地服务不可用，请先在后台启动服务');
        }

        // 1. 在用户交互桌面会话中启动浏览器（绕过 Session 0 限制）
        $res = $client->exec('cmspro.douyindown', 'browser.open_interactive', [
            'debug_port' => 9222,
        ], 30);
        if (($res['code'] ?? -1) !== 0 || empty($res['data']['browser_id'])) {
            // 降级：尝试普通模式（headless: new）
            Log::warning('交互式浏览器启动失败，降级为 headless:new 模式', ['res' => $res]);
            $res = $client->exec('cmspro.douyindown', 'browser.open', ['headless' => true]);
            if (($res['code'] ?? -1) !== 0 || empty($res['data']['browser_id'])) {
                throw new \RuntimeException('打开浏览器失败：' . ($res['message'] ?? '未知错误'));
            }
        }
        $browserId = $res['data']['browser_id'];

        try {
            // 2. 设置反爬请求头
            $this->setBrowserHeaders($client, $browserId);

            // 3. 导航到抖音个人主页（未登录会自动跳转登录面板）
            $res = $client->exec('cmspro.douyindown', 'browser.navigate', [
                'browser_id' => $browserId,
                'url' => 'https://www.douyin.com',
                'wait_seconds' => 8,
            ], 60);
            if (($res['code'] ?? -1) !== 0) {
                throw new \RuntimeException('导航失败：' . ($res['message'] ?? '未知错误'));
            }

            // 4. 等待登录面板 #douyin_login_comp_flat_panel 出现
            try {
                $client->exec('cmspro.douyindown', 'browser.wait_for', [
                    'browser_id' => $browserId,
                    'selector' => '#douyin_login_comp_flat_panel',
                    'timeout' => 15,
                ]);
            } catch (\Throwable $e) {
                Log::warning('登录面板未出现，可能已登录或页面异常', ['error' => $e->getMessage()]);
            }

            // 5. 注入反检测 JS
            $this->injectAntiDetectionJs($client, $browserId);

            // 6. 检查并点击「一键登录」按钮（如存在）
            $this->tryClickOneKeyLogin($client, $browserId);

            // 7. 等待并读取二维码图片
            $qrcode = $this->extractQrcode($client, $browserId);

            // 8. 生成 sessionToken 并写入 Cache
            $sessionToken = Str::random(32);
            Cache::put(self::SCAN_CACHE_PREFIX . $sessionToken, [
                'status' => 'waiting',
                'message' => '请使用抖音 App 扫描二维码',
                'qrcode' => $qrcode,
                'browser_id' => $browserId,
                'started_at' => time(),
                'last_qrcode' => $qrcode,
            ], now()->addSeconds(self::SCAN_TIMEOUT + 30));

            Log::info('扫码登录已发起', ['session_token' => $sessionToken, 'browser_id' => $browserId]);

            return [
                'session_token' => $sessionToken,
                'qrcode' => $qrcode,
            ];
        } catch (\Throwable $e) {
            $this->closeBrowser($client, $browserId);
            throw $e;
        }
    }

    /**
     * 尝试点击「一键登录」按钮。
     * 检查 #douyin_login_comp_btn_id 内文本是否包含「一键登录」，是则点击。
     */
    protected function tryClickOneKeyLogin(LocalServiceClient $client, string $browserId): void
    {
        $js = <<<'JS'
(function() {
    var btn = document.querySelector('#douyin_login_comp_btn_id');
    if (!btn) return false;
    var text = (btn.textContent || '').trim();
    if (text.indexOf('一键登录') === -1) return false;
    btn.click();
    return true;
})()
JS;
        try {
            $client->exec('cmspro.douyindown', 'browser.execute', [
                'browser_id' => $browserId,
                'script' => $js,
            ]);
            sleep(2);
        } catch (\Throwable $e) {
            Log::warning('点击一键登录失败（非致命）', ['error' => $e->getMessage()]);
        }
    }

    /**
     * 注入反检测 JavaScript。
     * 覆盖 navigator.webdriver、plugins、languages、chrome.runtime 等自动化特征。
     */
    protected function injectAntiDetectionJs(LocalServiceClient $client, string $browserId): void
    {
        $js = <<<'JS'
(function() {
    // 覆盖 webdriver
    Object.defineProperty(navigator, 'webdriver', { get: () => undefined });
    // 覆盖 plugins（无头浏览器为空）
    Object.defineProperty(navigator, 'plugins', {
        get: () => [
            { name: 'Chrome PDF Plugin', filename: 'internal-pdf-viewer' },
            { name: 'Chrome PDF Viewer', filename: 'mhjfbmdgcfjbbpaeojofohoefgiehjai' },
            { name: 'Native Client', filename: 'internal-nacl-plugin' },
        ]
    });
    // 覆盖 mimeTypes
    Object.defineProperty(navigator, 'mimeTypes', {
        get: () => [
            { type: 'application/pdf', suffixes: 'pdf', description: 'Portable Document Format' },
            { type: 'application/x-google-chrome-pdf', suffixes: 'pdf', description: 'Portable Document Format' },
        ]
    });
    // 确保 languages 返回正常值
    Object.defineProperty(navigator, 'languages', { get: () => ['zh-CN', 'zh', 'en'] });
    // 覆盖 chrome.runtime
    if (window.chrome) {
        window.chrome.runtime = {
            onInstalled: { addListener: function() {}, hasListener: function() {}, removeListener: function() {} },
            onMessage: { addListener: function() {}, hasListener: function() {}, removeListener: function() {} },
            connect: function() { return null; },
        };
        window.chrome.app = {
            isInstalled: false,
            InstallState: { DISABLED: 'disabled', INSTALLED: 'installed', NOT_INSTALLED: 'not_installed' },
            RunningState: { CANNOT_RUN: 'cannot_run', READY_TO_RUN: 'ready_to_run', RUNNING: 'running' },
        };
    }
    // 覆盖 permissions API
    var originalQuery = window.navigator.permissions.query;
    window.navigator.permissions.query = function(parameters) {
        if (parameters.name === 'notifications') {
            return Promise.resolve({ state: Notification.permission });
        }
        return originalQuery(parameters);
    };
})()
JS;
        try {
            $client->exec('cmspro.douyindown', 'browser.execute', [
                'browser_id' => $browserId,
                'script' => $js,
            ]);
        } catch (\Throwable $e) {
            Log::warning('反检测脚本注入失败（非致命）', ['error' => $e->getMessage()]);
        }
    }

    /**
     * 查询扫码状态并推进状态机。
     *
     * 完整状态机流程（每次轮询执行）：
     * 1. 检查是否已登录（URL 离开登录页 或 有头像/昵称）→ success
     * 2. 检查「需在手机上进行确认」→ 已扫码等待确认（更新 message）
     * 3. 检查「身份验证」→ 点击「手机刷脸验证」
     * 4. 检查「请确保为xx本人操作」+ 新二维码 → 读取新二维码返回
     * 5. 检查二维码 img 是否刷新 → 更新 qrcode 返回
     * 6. 超时 → timeout
     *
     * @return array{status: string, message: string, qrcode: ?string, login_info: ?array}
     */
    public function getScanStatus(string $sessionToken): array
    {
        $cacheKey = self::SCAN_CACHE_PREFIX . $sessionToken;
        $data = Cache::get($cacheKey);

        if (!$data) {
            return ['status' => 'expired', 'message' => '会话已过期，请重新扫码', 'qrcode' => null, 'login_info' => null];
        }

        // 非 waiting 状态直接返回（success/timeout/error）
        if ($data['status'] !== 'waiting') {
            return $data;
        }

        $client = app(LocalServiceClient::class);
        $browserId = $data['browser_id'] ?? '';

        // 检查超时
        if (time() - ($data['started_at'] ?? 0) > self::SCAN_TIMEOUT) {
            $this->closeBrowser($client, $browserId);
            $data['status'] = 'timeout';
            $data['message'] = '扫码超时，请重试';
            $data['qrcode'] = null;
            Cache::put($cacheKey, $data, now()->addSeconds(60));
            return $data;
        }

        try {
            // 1. 检查是否已登录
            if ($this->isLoggedIn($client, $browserId)) {
                $cookies = $this->getPageCookies($client, $browserId);
                $loginInfo = $this->extractLoginInfo($client, $browserId);
                $this->saveCookiesData($cookies, $loginInfo);
                $this->closeBrowser($client, $browserId);

                $data['status'] = 'success';
                $data['message'] = '登录成功';
                $data['qrcode'] = null;
                $data['login_info'] = $loginInfo;
                Cache::put($cacheKey, $data, now()->addSeconds(300));

                Log::info('扫码登录成功', ['session_token' => $sessionToken, 'nickname' => $loginInfo['nickname'] ?? '']);
                return $data;
            }

            // 2. 读取页面状态（文字+二维码）
            $pageState = $this->detectPageState($client, $browserId);

            // 3. 检查「需在手机上进行确认」→ 已扫码等待确认
            if ($pageState['has_confirm_text']) {
                $data['message'] = '已扫码，请在手机上确认登录';
                $data['qrcode'] = null;
                Cache::put($cacheKey, $data, now()->addSeconds(self::SCAN_TIMEOUT + 30));
                return $data;
            }

            // 4. 检查「身份验证」→ 点击「手机刷脸验证」
            if ($pageState['has_verify_text']) {
                $this->clickFaceVerify($client, $browserId);
                // 点击后等待新二维码出现
                sleep(2);
                $newQrcode = $this->extractQrcode($client, $browserId);
                if ($newQrcode) {
                    $data['qrcode'] = $newQrcode;
                    $data['last_qrcode'] = $newQrcode;
                    $data['message'] = '请使用抖音 App 扫描人脸验证二维码';
                } else {
                    $data['message'] = '正在切换到人脸验证...';
                }
                Cache::put($cacheKey, $data, now()->addSeconds(self::SCAN_TIMEOUT + 30));
                return $data;
            }

            // 5. 检查「请确保为xx本人操作」+ 新二维码 → 读取新二维码
            if ($pageState['has_ensure_text']) {
                $newQrcode = $this->extractQrcode($client, $browserId);
                if ($newQrcode && $newQrcode !== ($data['last_qrcode'] ?? '')) {
                    $data['qrcode'] = $newQrcode;
                    $data['last_qrcode'] = $newQrcode;
                    $data['message'] = '请使用抖音 App 扫描人脸验证二维码';
                }
                Cache::put($cacheKey, $data, now()->addSeconds(self::SCAN_TIMEOUT + 30));
                return $data;
            }

            // 6. 检查二维码是否刷新（抖音会定期刷新二维码）
            $currentQrcode = $pageState['qrcode'] ?? '';
            if ($currentQrcode && $currentQrcode !== ($data['last_qrcode'] ?? '')) {
                $data['qrcode'] = $currentQrcode;
                $data['last_qrcode'] = $currentQrcode;
                $data['message'] = '请使用抖音 App 扫描二维码';
            }

            Cache::put($cacheKey, $data, now()->addSeconds(self::SCAN_TIMEOUT + 30));
            return $data;
        } catch (\Throwable $e) {
            Log::error('检测登录状态异常', ['error' => $e->getMessage(), 'session_token' => $sessionToken]);
            $this->closeBrowser($client, $browserId);
            $data['status'] = 'error';
            $data['message'] = '检测登录状态异常：' . $e->getMessage();
            $data['qrcode'] = null;
            Cache::put($cacheKey, $data, now()->addSeconds(60));
            return $data;
        }
    }

    /**
     * 检测页面状态。
     *
     * 一次性读取页面所有关键文字和二维码 src，避免多次 JS 调用。
     *
     * 返回字段：
     * - has_confirm_text: 是否有「需在手机上进行确认」字样
     * - has_verify_text: 是否有「身份验证」字样
     * - has_ensure_text: 是否有「请确保为xx本人操作」字样
     * - qrcode: 当前二维码 img 的 src（base64）
     */
    protected function detectPageState(LocalServiceClient $client, string $browserId): array
    {
        $js = <<<'JS'
(function() {
    var result = {
        has_confirm_text: false,
        has_verify_text: false,
        has_ensure_text: false,
        qrcode: ''
    };

    // 读取整个页面文本
    var bodyText = document.body ? (document.body.textContent || '') : '';

    // 1. 检查「需在手机上进行确认」
    if (bodyText.indexOf('需在手机上进行确认') !== -1) {
        result.has_confirm_text = true;
    }

    // 2. 检查「身份验证」
    if (bodyText.indexOf('身份验证') !== -1) {
        result.has_verify_text = true;
    }

    // 3. 检查「请确保为xx本人操作」
    if (bodyText.indexOf('请确保为') !== -1 && bodyText.indexOf('本人操作') !== -1) {
        result.has_ensure_text = true;
    }

    // 4. 读取二维码 img src
    var img = document.querySelector('img[aria-label="二维码"]')
           || document.querySelector('img[alt="二维码"]')
           || document.querySelector('#douyin_login_comp_flat_panel img[src^="data:image"]')
           || document.querySelector('#animate_qrcode_container img[src^="data:image"]')
           || document.querySelector('img[src^="data:image/png;base64,"]');
    if (img) {
        var src = img.src || img.getAttribute('src') || '';
        if (src.indexOf('data:image') === 0) {
            result.qrcode = src;
        }
    }

    return result;
})()
JS;

        $res = $client->exec('cmspro.douyindown', 'browser.execute', [
            'browser_id' => $browserId,
            'script' => $js,
        ]);

        if (($res['code'] ?? -1) !== 0) {
            return [
                'has_confirm_text' => false,
                'has_verify_text' => false,
                'has_ensure_text' => false,
                'qrcode' => '',
            ];
        }

        $state = $res['data']['result'] ?? [];
        return [
            'has_confirm_text' => (bool) ($state['has_confirm_text'] ?? false),
            'has_verify_text' => (bool) ($state['has_verify_text'] ?? false),
            'has_ensure_text' => (bool) ($state['has_ensure_text'] ?? false),
            'qrcode' => (string) ($state['qrcode'] ?? ''),
        ];
    }

    /**
     * 点击「手机刷脸验证」按钮。
     */
    protected function clickFaceVerify(LocalServiceClient $client, string $browserId): void
    {
        $js = <<<'JS'
(function() {
    // 查找「手机刷脸验证」元素并点击
    var els = document.querySelectorAll('div, span, a, button');
    for (var i = 0; i < els.length; i++) {
        var el = els[i];
        var text = (el.textContent || '').trim();
        if (text === '手机刷脸验证') {
            el.click();
            return true;
        }
    }
    // 降级：使用 class 查找
    var verifyEl = document.querySelector('.uc_verification_component_typography-IDQpSA');
    if (verifyEl) {
        verifyEl.click();
        return true;
    }
    return false;
})()
JS;
        try {
            $client->exec('cmspro.douyindown', 'browser.execute', [
                'browser_id' => $browserId,
                'script' => $js,
            ]);
        } catch (\Throwable $e) {
            Log::warning('点击手机刷脸验证失败', ['error' => $e->getMessage()]);
        }
    }

    /**
     * 设置浏览器反爬请求头。
     */
    protected function setBrowserHeaders(LocalServiceClient $client, string $browserId): void
    {
        try {
            $res = $client->exec('cmspro.douyindown', 'browser.set_headers', [
                'browser_id' => $browserId,
                'headers' => self::BROWSER_HEADERS,
            ]);
            if (($res['code'] ?? -1) !== 0) {
                Log::warning('设置请求头失败（非致命）', ['message' => $res['message'] ?? '']);
            }
        } catch (\Throwable $e) {
            Log::warning('设置请求头异常（非致命）', ['error' => $e->getMessage()]);
        }
    }

    /**
     * 等待并读取二维码图片。
     *
     * 优先从页面 img 元素读取 base64 src（抖音二维码以 data:image/png;base64 内嵌），
     * 选择器按优先级：aria-label="二维码" → alt="二维码" → 登录面板内含 base64 的 img。
     * 若 JS 读取全部失败，降级为全页截图。
     */
    protected function extractQrcode(LocalServiceClient $client, string $browserId): ?string
    {
        // 读取二维码 img 的 src（base64）
        $js = <<<'JS'
(function() {
    // 选择器优先级：aria-label → alt → 登录面板内 img
    var img = document.querySelector('img[aria-label="二维码"]')
           || document.querySelector('img[alt="二维码"]')
           || document.querySelector('#douyin_login_comp_flat_panel img[src^="data:image"]')
           || document.querySelector('#animate_qrcode_container img[src^="data:image"]')
           || document.querySelector('img[src^="data:image/png;base64,"]');
    if (!img) {
        // 诊断：列出页面中所有 img 的简要信息
        var allImgs = document.querySelectorAll('img');
        var info = [];
        for (var i = 0; i < Math.min(allImgs.length, 10); i++) {
            var im = allImgs[i];
            info.push({
                alt: im.alt || '',
                ariaLabel: im.getAttribute('aria-label') || '',
                className: im.className || '',
                srcPrefix: (im.src || '').substring(0, 50)
            });
        }
        return JSON.stringify({found: false, imgs: info});
    }
    var src = img.src || img.getAttribute('src') || '';
    if (src.indexOf('data:image') === 0) {
        return JSON.stringify({found: true, src: src});
    }
    return JSON.stringify({found: false, srcPrefix: src.substring(0, 50)});
})()
JS;

        // 重试读取，最多等待 20 秒
        $maxAttempts = 10;
        for ($i = 0; $i < $maxAttempts; $i++) {
            try {
                $res = $client->exec('cmspro.douyindown', 'browser.execute', [
                    'browser_id' => $browserId,
                    'script' => $js,
                ]);
                if (($res['code'] ?? -1) === 0) {
                    $raw = (string) ($res['data']['result'] ?? '');
                    if (!empty($raw)) {
                        $parsed = json_decode($raw, true);
                        if ($parsed && !empty($parsed['found']) && !empty($parsed['src'])) {
                            return $parsed['src'];
                        }
                        // 诊断输出
                        if ($parsed && empty($parsed['found'])) {
                            Log::warning('二维码 img 诊断', [
                                'attempt' => $i + 1,
                                'imgs' => $parsed['imgs'] ?? [],
                                'srcPrefix' => $parsed['srcPrefix'] ?? '',
                            ]);
                        }
                    }
                }
            } catch (\Throwable $e) {
                Log::warning('读取二维码 img 异常', ['attempt' => $i + 1, 'error' => $e->getMessage()]);
            }
            sleep(2);
        }

        // 降级：全页截图
        Log::warning('二维码 img JS 读取全部失败，降级为全页截图');
        try {
            $res = $client->exec('cmspro.douyindown', 'browser.screenshot', [
                'browser_id' => $browserId,
            ]);
            if (($res['code'] ?? -1) === 0 && !empty($res['data']['image'])) {
                return 'data:image/png;base64,' . $res['data']['image'];
            }
        } catch (\Throwable $e) {
            Log::warning('全页截图也失败', ['error' => $e->getMessage()]);
        }

        return null;
    }

    /**
     * 检测是否已登录。
     *
     * 判断条件（满足任一即视为已登录）：
     * 1. 当前 URL 不在登录页（即未停留在 /user/self 或登录组件消失）
     * 2. 存在头像 img 元素且有 src 且 src 不为空
     * 3. 存在昵称元素且文本非空
     * 4. 登录面板 #douyin_login_comp_flat_panel 不再可见
     */
    public function isLoggedIn(LocalServiceClient $client, string $browserId): bool
    {
        $js = <<<'JS'
(function() {
    // 1. 检查登录面板是否仍然可见
    var loginPanel = document.querySelector('#douyin_login_comp_flat_panel');
    if (loginPanel) {
        var rect = loginPanel.getBoundingClientRect();
        // 登录面板仍可见且宽度大于 0，说明还在登录状态
        if (rect.width > 0 && rect.height > 0) {
            // 进一步检查面板内是否还有二维码或「需在手机上进行确认」字样
            var panelText = loginPanel.textContent || '';
            // 如果有「身份验证」字样，说明还在验证流程中，不算登录成功
            if (panelText.indexOf('身份验证') !== -1) return false;
            // 登录面板仍可见，不算登录成功
            return false;
        }
    }

    // 2. 检查是否有头像/昵称元素（登录后的标志）
    var avatarEl = document.querySelector('[class*="avatar"] img, .user-avatar img, .header-avatar img');
    if (avatarEl && avatarEl.src && avatarEl.src.length > 0) return true;
    var nicknameEl = document.querySelector('[class*="nickname"], .user-name, .header-nickname');
    if (nicknameEl && nicknameEl.textContent && nicknameEl.textContent.trim().length > 0) return true;

    // 3. 检查 URL 是否已离开登录页
    var url = window.location.href || '';
    if (url.indexOf('/user/self') === -1 && url.indexOf('login') === -1 && url.indexOf('passport') === -1) {
        return true;
    }

    return false;
})()
JS;

        $res = $client->exec('cmspro.douyindown', 'browser.execute', [
            'browser_id' => $browserId,
            'script' => $js,
        ]);

        if (($res['code'] ?? -1) !== 0) {
            return false;
        }

        return (bool) ($res['data']['result'] ?? false);
    }

    /**
     * 提取登录账号信息（昵称、头像）。
     */
    public function extractLoginInfo(LocalServiceClient $client, string $browserId): array
    {
        $js = <<<'JS'
(function() {
    var result = {};
    var avatarEl = document.querySelector('[class*="avatar"] img, .user-avatar img, .header-avatar img');
    result.avatar = avatarEl ? avatarEl.src : '';
    var nicknameEl = document.querySelector('[class*="nickname"], .user-name, .header-nickname');
    if (!nicknameEl || !nicknameEl.textContent || !nicknameEl.textContent.trim()) {
        nicknameEl = document.querySelector('title');
    }
    result.nickname = nicknameEl ? nicknameEl.textContent.trim() : '';
    return result;
})()
JS;

        $res = $client->exec('cmspro.douyindown', 'browser.execute', [
            'browser_id' => $browserId,
            'script' => $js,
        ]);

        if (($res['code'] ?? -1) !== 0) {
            return ['nickname' => '', 'avatar' => '', 'verified_at' => now()->format('Y-m-d H:i:s')];
        }

        $info = $res['data']['result'] ?? [];
        return [
            'nickname' => $info['nickname'] ?? '',
            'avatar' => $info['avatar'] ?? '',
            'verified_at' => now()->format('Y-m-d H:i:s'),
        ];
    }

    /**
     * 获取页面 Cookie 并过滤出 douyin 域。
     */
    protected function getPageCookies(LocalServiceClient $client, string $browserId): array
    {
        $res = $client->exec('cmspro.douyindown', 'browser.get_cookies', [
            'browser_id' => $browserId,
        ]);

        if (($res['code'] ?? -1) !== 0) {
            return [];
        }

        $cookies = $res['data']['cookies'] ?? [];
        return array_values(array_filter($cookies, function ($ck) {
            $domain = $ck['domain'] ?? '';
            return str_contains($domain, 'douyin.com') || str_contains($domain, 'douyin');
        }));
    }

    /**
     * 关闭浏览器实例（异常忽略，仅记录日志）。
     */
    protected function closeBrowser(LocalServiceClient $client, string $browserId): void
    {
        if ($browserId === '') {
            return;
        }
        try {
            $client->exec('cmspro.douyindown', 'browser.close', [
                'browser_id' => $browserId,
            ]);
        } catch (\Throwable $e) {
            Log::warning('关闭浏览器实例异常', ['browser_id' => $browserId, 'error' => $e->getMessage()]);
        }
    }

    // ============================================================
    //  Cookie 管理
    // ============================================================

    /**
     * 获取或创建配置组
     */
    protected function ensureConfigGroup(): ConfigGroup
    {
        return ConfigGroup::firstOrCreate(
            ['code' => self::CONFIG_GROUP_CODE],
            [
                'name' => self::CONFIG_GROUP_NAME,
                'app_id' => 'cmspro.douyindown',
                'sort' => 0,
                'status' => 1,
            ]
        );
    }

    /**
     * 保存 Cookie 数据
     */
    public function saveCookiesData(array $cookies, array $loginInfo = []): void
    {
        $data = json_encode([
            'cookies' => $cookies,
            'login_info' => $loginInfo,
            'saved_at' => now()->format('Y-m-d H:i:s'),
        ], JSON_UNESCAPED_UNICODE);

        $group = $this->ensureConfigGroup();

        DB::transaction(function () use ($group, $data) {
            $existing = ConfigItem::where('code', self::COOKIE_CODE)->first();
            if ($existing && empty($existing->group_id)) {
                $existing->delete();
            }

            ConfigItem::updateOrCreate(
                ['code' => self::COOKIE_CODE],
                [
                    'group_id' => $group->id,
                    'name' => '抖音登录会话',
                    'value' => Crypt::encryptString($data),
                    'type' => 'text',
                    'tips' => '抖音 Cookie，包含登录态信息，加密存储',
                    'status' => 1,
                ]
            );
        });
    }

    /**
     * 获取已保存的 Cookie 数据
     */
    public function getSavedCookiesData(): ?array
    {
        try {
            $item = ConfigItem::where('code', self::COOKIE_CODE)->first();
            if (!$item || empty($item->value)) {
                return null;
            }
            $decrypted = Crypt::decryptString($item->value);
            $data = json_decode($decrypted, true);
            return is_array($data) ? $data : null;
        } catch (\Throwable $e) {
            Log::warning('读取抖音 Cookie 失败', ['error' => $e->getMessage()]);
            return null;
        }
    }

    /**
     * 获取 Cookie 数组（用于注入浏览器）
     */
    public function getCookies(): array
    {
        $data = $this->getSavedCookiesData();
        return $data['cookies'] ?? [];
    }

    /**
     * 获取登录信息
     */
    public function getLoginInfo(): array
    {
        $data = $this->getSavedCookiesData();
        $info = $data['login_info'] ?? [];
        $savedAt = $data['saved_at'] ?? '';

        // 验证 Cookie 是否有效
        $valid = false;
        $errorMsg = '';
        if (!empty($data['cookies'])) {
            try {
                $valid = $this->validateCookiesInternal($data['cookies']);
            } catch (\Throwable $e) {
                $errorMsg = $e->getMessage();
            }
        }

        return [
            'logged_in' => !empty($data['cookies']),
            'valid' => $valid,
            'nickname' => $info['nickname'] ?? '',
            'avatar' => $info['avatar'] ?? '',
            'verified_at' => $info['verified_at'] ?? '',
            'saved_at' => $savedAt,
            'error_message' => $errorMsg,
            'cookie_count' => count($data['cookies'] ?? []),
        ];
    }

    /**
     * 验证 Cookie 有效性。
     * 通过注入 Cookie 后访问抖音首页，检查是否被重定向到登录页。
     */
    protected function validateCookiesInternal(array $cookies): bool
    {
        if (empty($cookies)) {
            return false;
        }

        $client = app(LocalServiceClient::class);

        // 1. 打开浏览器
        $res = $client->exec('cmspro.douyindown', 'browser.open', ['headless' => true]);
        if (($res['code'] ?? -1) !== 0 || empty($res['data']['browser_id'])) {
            return false;
        }
        $browserId = $res['data']['browser_id'];

        try {
            // 2. 注入 Cookie
            $client->exec('cmspro.douyindown', 'browser.set_cookies', [
                'browser_id' => $browserId,
                'cookies' => $cookies,
            ]);

            // 3. 访问抖音首页
            $res = $client->exec('cmspro.douyindown', 'browser.navigate', [
                'browser_id' => $browserId,
                'url' => 'https://www.douyin.com/',
                'wait_seconds' => 3,
            ], 30);
            if (($res['code'] ?? -1) !== 0) {
                return false;
            }

            // 4. 检查 URL 是否被重定向到登录页
            $res = $client->exec('cmspro.douyindown', 'browser.execute', [
                'browser_id' => $browserId,
                'script' => 'window.location.href',
            ]);
            if (($res['code'] ?? -1) !== 0) {
                return false;
            }
            $currentUrl = (string) ($res['data']['result'] ?? '');
            return !preg_match('#/(login|passport)#i', $currentUrl);
        } catch (\Throwable $e) {
            Log::warning('验证 Cookie 异常', ['error' => $e->getMessage()]);
            return false;
        } finally {
            $this->closeBrowser($client, $browserId);
        }
    }

    /**
     * 清除 Cookie
     */
    public function clearCookies(): void
    {
        ConfigItem::where('code', self::COOKIE_CODE)->delete();
    }

    /**
     * 手动设置 Cookie（从浏览器复制的 Cookie 字符串）
     *
     * @param string $cookieStr Cookie 字符串，格式如 "name1=value1; name2=value2; ..."
     * @return array 解析结果
     */
    public function setManualCookies(string $cookieStr): array
    {
        $cookieStr = trim($cookieStr);
        if (empty($cookieStr)) {
            return ['success' => false, 'message' => 'Cookie 不能为空'];
        }

        // 解析 Cookie 字符串
        $cookies = $this->parseCookieString($cookieStr);

        if (empty($cookies)) {
            return ['success' => false, 'message' => '未能解析出有效的 Cookie，请检查格式'];
        }

        // 设置默认 domain
        foreach ($cookies as &$ck) {
            if (!isset($ck['domain'])) {
                $ck['domain'] = '.douyin.com';
            }
            if (!isset($ck['path'])) {
                $ck['path'] = '/';
            }
        }
        unset($ck);

        $loginInfo = [
            'nickname' => '',
            'avatar' => '',
            'verified_at' => now()->format('Y-m-d H:i:s'),
        ];

        $this->saveCookiesData($cookies, $loginInfo);

        return ['success' => true, 'message' => 'Cookie 保存成功', 'cookie_count' => count($cookies)];
    }

    /**
     * 将 Cookie 字符串解析为数组
     */
    protected function parseCookieString(string $cookieStr): array
    {
        $cookies = [];
        // 支持多种分隔符：; 或 ;
        $parts = preg_split('/;\s*/', $cookieStr);

        foreach ($parts as $part) {
            $part = trim($part);
            if (empty($part)) {
                continue;
            }

            // 按第一个 = 分割
            $pos = strpos($part, '=');
            if ($pos === false) {
                continue;
            }

            $name = substr($part, 0, $pos);
            $value = substr($part, $pos + 1);

            $name = trim($name);
            $value = trim($value);

            if (empty($name)) {
                continue;
            }

            $cookies[] = [
                'name' => $name,
                'value' => $value,
                'domain' => '.douyin.com',
                'path' => '/',
                'secure' => false,
                'httpOnly' => false,
                'session' => true,
            ];
        }

        return $cookies;
    }

    // ============================================================
    //  Cookie 注入（供爬取服务使用）
    // ============================================================

    /**
     * 向指定浏览器实例注入已保存的 Cookie。
     *
     * @return bool 是否成功注入
     */
    public function injectCookies(LocalServiceClient $client, string $browserId): bool
    {
        $cookies = $this->getCookies();
        if (empty($cookies)) {
            return false;
        }

        try {
            $res = $client->exec('cmspro.douyindown', 'browser.set_cookies', [
                'browser_id' => $browserId,
                'cookies' => $cookies,
            ]);
            return ($res['code'] ?? -1) === 0;
        } catch (\Throwable $e) {
            Log::warning('注入 Cookie 异常', ['error' => $e->getMessage()]);
            return false;
        }
    }

    // ============================================================
    //  设置项配置
    // ============================================================

    /**
     * 获取所有设置项
     */
    public function getSettings(): array
    {
        $prefix = 'app_cmspro_douyindown_';
        $keys = [
            'crawl_max_videos' => 20,
            'direct_url_expire' => 6,
            'crawl_interval' => 30,
            'auto_resolve_on_crawl' => true,
            'download_path' => '',
        ];

        $settings = [];
        foreach ($keys as $key => $default) {
            $item = ConfigItem::where('code', $prefix . $key)->first();
            $value = $item ? $item->value : $default;
            // 布尔值处理
            if (is_bool($default)) {
                $value = in_array((string) $value, ['1', 'true', 'on'], true);
            } elseif (is_int($default)) {
                $value = (int) $value;
            }
            $settings[$key] = $value;
        }

        return $settings;
    }

    /**
     * 保存设置项
     */
    public function saveSettings(array $settings): void
    {
        $prefix = 'app_cmspro_douyindown_';
        $group = $this->ensureConfigGroup();

        foreach ($settings as $key => $value) {
            // 转换为字符串存储
            if (is_bool($value)) {
                $value = $value ? '1' : '0';
            }
            ConfigItem::updateOrCreate(
                ['code' => $prefix . $key],
                [
                    'group_id' => $group->id,
                    'name' => $this->getSettingName($key),
                    'value' => (string) $value,
                    'type' => 'text',
                    'status' => 1,
                ]
            );
        }
    }

    /**
     * 获取设置项中文名
     */
    protected function getSettingName(string $key): string
    {
        $names = [
            'crawl_max_videos' => '抓取最大视频数',
            'direct_url_expire' => '直链过期时间（小时）',
            'crawl_interval' => '抓取间隔（秒）',
            'auto_resolve_on_crawl' => '抓取后自动解析',
            'download_path' => '视频下载路径',
        ];
        return $names[$key] ?? $key;
    }
}
