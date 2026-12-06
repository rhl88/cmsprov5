<?php

namespace App\Providers;

use App\Enums\AppStatus;
use App\Enums\Status;
use App\Filesystem\Filesystem;
use App\Models\AppModel;
use App\Models\ConfigItem;
use App\Services\AppCircuitBreaker;
use App\Services\HookManager;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use ReflectionProperty;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton('files', function () {
            return new Filesystem;
        });

        $this->app->singleton(HookManager::class, function () {
            return new HookManager;
        });
    }

    public function boot(): void
    {
        $this->applySystemTimezone();
        $this->applySessionLifetime();
        $this->applyMailConfig();
        $this->applyHttpClientCompatibility();
        $this->registerEnabledApps();
        $this->registerDomainRoutesEarly();
        $this->registerNotificationCleanup();
    }

    /**
     * 兼容老版本 libcurl：CentOS 7 等虚拟主机的 libcurl < 7.34 未定义
     * CURL_SSLVERSION_TLSv1_2 常量，而 Laravel HTTP 客户端默认携带
     * crypto_method 选项，Guzzle 会读取该常量并抛出「Undefined constant」，
     * 导致所有外部 HTTPS 请求失败。此时移除该默认选项，TLS 版本交回 cURL 自行协商。
     */
    protected function applyHttpClientCompatibility(): void
    {
        if (defined('CURL_SSLVERSION_TLSv1_2')) {
            return;
        }

        Http::globalMiddleware(function (callable $handler) {
            return function ($request, array $options) use ($handler) {
                unset($options['crypto_method']);

                return $handler($request, $options);
            };
        });
    }

    protected function registerEnabledApps(): void
    {
        $apps = $this->enabledApps();

        if ($apps === null) {
            return;
        }

        // 开启启动阶段门控：只有此后的启动期异常才计入熔断。
        // 数据库不可用时不注册任何应用，也就无需门控（没有可归属的应用）。
        AppCircuitBreaker::beginBootPhase();

        // 延迟到框架完全启动后再注册各应用 ServiceProvider，理由有三：
        // 1. 确保 view/route 等核心别名已注册完毕，避免应用 boot() 触发 ReflectionException；
        // 2. 此时 Application::isBooted() 为 true，Laravel 的 register() 会紧接着自动调用
        //    bootProvider()，应用因此只被启动一次、只存在一个实例（原先 register 阶段
        //    由 array_walk 启动一次、booted 阶段再用新实例启动一次，属重复劳动）；
        // 3. register() 被下方 try-catch 包裹，应用 boot() 抛出的异常不再有机会经由
        //    无保护的 Application::bootProvider() 中断整个框架启动。
        // 复用首次查询到的 $apps，避免在 booted 回调中再查一次数据库。
        $this->app->booted(function () use ($apps) {
            try {
                $this->registerAppProviders($apps);
                $this->guardViewComposers();
            } finally {
                // 无论应用启动成功与否，走到 booted 阶段即视为启动结束。
                // 若不关闭门控，后续的运行时业务异常会被误判为「应用启动失败」，
                // 进而错杀整个应用。
                AppCircuitBreaker::endBootPhase();
            }
        });
    }

    /**
     * 读取已启用应用列表，数据库不可用时返回 null
     */
    protected function enabledApps(): ?Collection
    {
        try {
            return AppModel::enabled()->get();
        } catch (\Throwable $e) {
            $this->warnAppsUnavailable($e);

            return null;
        }
    }

    /**
     * 记录「数据库不可用导致本次请求不注册任何应用」告警
     *
     * 应用集体消失时前台页面与后台菜单会随之失效，若无日志，运维只能
     * 看到「应用全没了」却无从判断原因。日志写文件不依赖数据库，故在
     * 数据库故障时依然可用；写入自身再兜一层，避免磁盘写满时把本可降级
     * 的数据库故障升级成整个框架启动失败。
     */
    protected function warnAppsUnavailable(\Throwable $e): void
    {
        try {
            Log::warning('读取启用应用列表失败，本次请求不注册任何应用', [
                'exception' => get_class($e),
                'message' => $e->getMessage(),
            ]);
        } catch (\Throwable) {
            // 日志不可用时静默放弃，保持原有的降级行为
        }
    }

    /**
     * 注册并启动各应用的 ServiceProvider
     *
     * 本方法在 booted 回调中被调用，此时容器已启动完毕，
     * Application::register() 内部会自动执行 bootProvider()，故注册即启动。
     */
    protected function registerAppProviders(Collection $apps): void
    {
        // 记录注册前的启动回调数量，注册结束后清理应用新追加的重复条目
        $bootedCountBefore = $this->bootedCallbackCount();

        foreach ($apps as $app) {
            $manifest = $app->manifest ?? [];
            $providers = $manifest['providers'] ?? [];
            $dirName = app_id_to_class_name($app->app_id);

            // 登记「目录名 → app_id」映射，供熔断器从异常文件路径反查所属应用
            AppCircuitBreaker::mapAppDir($dirName, $app->app_id);

            // 已熔断的应用整体跳过：不注册、不启动，其 boot() 抛出的异常便再没有
            // 机会中断 Application::boot()（vendor 的 bootProvider() 无 try-catch），
            // 从而把故障范围收敛在该应用自身，其余应用与后台保持可用。
            if (AppCircuitBreaker::isOpen($app->app_id)) {
                continue;
            }

            foreach ($providers as $providerClass) {
                $fullClass = "App\\Apps\\{$dirName}\\{$providerClass}";

                if (class_exists($fullClass)) {
                    try {
                        // register() 会连带触发 boot()，二者异常一并在此兜底
                        $this->app->register($fullClass);
                    } catch (\Throwable $e) {
                        AppCircuitBreaker::recordFromThrowable($e);
                    }
                }
            }
        }

        $this->trimBootedCallbacks($bootedCountBefore);
    }

    /**
     * 读取框架启动回调队列长度
     */
    protected function bootedCallbackCount(): int
    {
        try {
            $prop = new ReflectionProperty($this->app, 'bootedCallbacks');
            $prop->setAccessible(true);

            return count($prop->getValue($this->app));
        } catch (\Throwable) {
            return 0;
        }
    }

    /**
     * 移除应用注册期间追加、且已被立即执行过的启动回调
     *
     * 应用 Provider 在框架启动完成之后注册，其 boot() 中的
     * $this->app->booted() 会因 Application::booted() 的「已启动则立即执行」
     * 语义先执行一次，但回调仍被追加进 bootedCallbacks；而 Application::boot()
     * 末尾的 fireAppCallbacks() 是按引用 while 循环，会把追加的回调再执行一遍，
     * 导致调度任务重复注册等副作用。此处移除这些已执行过的重复条目。
     */
    protected function trimBootedCallbacks(int $before): void
    {
        try {
            $prop = new ReflectionProperty($this->app, 'bootedCallbacks');
            $prop->setAccessible(true);

            $callbacks = $prop->getValue($this->app);

            if (count($callbacks) <= $before) {
                return;
            }

            $prop->setValue($this->app, array_slice($callbacks, 0, $before));
        } catch (\Throwable) {
            // 裁剪失败时保持原行为，最坏情况只是回调被重复执行
        }
    }

    /**
     * 为应用注册的 View composer/creator 回调补上异常隔离
     *
     * View::composer()/creator() 底层即 Event::listen()，注册条目落在
     * Dispatcher::$listeners 中、事件名带 composing:/creating: 前缀。框架
     * 派发视图事件时对监听器异常不做捕获，某个应用的 composer 抛异常
     * （如路由名缺失、静态资源缺失）会使当前页面整体 500；若该视图是
     * 后台主布局 layouts.admin，则后台所有页面瘫痪，管理员无法登录去
     * 禁用故障应用。
     *
     * 因此在全部应用注册完毕后，用反射把上述条目替换为「包了 try-catch
     * 的等价闭包」：回调抛异常时记录日志并跳过该注入，页面照常渲染
     * （最坏只是少了该应用的注入内容）。业务事件（订单支付等）监听器
     * 的异常传播语义不受影响，跨应用事务回滚行为与原先一致。
     */
    protected function guardViewComposers(): void
    {
        try {
            $dispatcher = $this->app->make('events');
            $prop = new ReflectionProperty($dispatcher, 'listeners');
            $all = $prop->getValue($dispatcher);

            foreach ($all as $event => $listeners) {
                if (! is_string($event)
                    || (! str_starts_with($event, 'composing:') && ! str_starts_with($event, 'creating:'))) {
                    continue;
                }

                foreach ($listeners as $index => $listener) {
                    // 应用侧 composer/creator 注册时均已转为闭包；字符串类名条目保持原样
                    if ($listener instanceof \Closure) {
                        $all[$event][$index] = $this->wrapComposerListener($event, $listener);
                    }
                }
            }

            $prop->setValue($dispatcher, $all);
        } catch (\Throwable) {
            // 加固自身失败时放弃本次包裹，保持原有行为，不影响框架启动
        }
    }

    /**
     * 包装单个视图事件监听器：回调抛异常时记日志并跳过，不再向上传播
     *
     * @param string   $event    视图事件名，如 composing: layouts.admin
     * @param \Closure $listener 原始 composer/creator 回调
     */
    protected function wrapComposerListener(string $event, \Closure $listener): \Closure
    {
        return function (...$args) use ($event, $listener) {
            try {
                return $listener(...$args);
            } catch (\Throwable $e) {
                $this->reportComposerFailure($event, $e);
            }
        };
    }

    /**
     * 记录视图 composer/creator 回调执行失败
     *
     * app_dir 从异常文件路径提取应用目录名，便于直接定位故障应用。
     */
    protected function reportComposerFailure(string $event, \Throwable $e): void
    {
        try {
            preg_match('/[\\\\\/]Apps[\\\\\/]([A-Za-z0-9_]+)/', $e->getFile(), $m);

            Log::error('视图 composer 回调执行失败，已跳过该回调并继续渲染页面', [
                'event' => $event,
                'app_dir' => $m[1] ?? null,
                'exception' => get_class($e),
                'message' => $e->getMessage(),
                'location' => $e->getFile() . ':' . $e->getLine(),
            ]);
        } catch (\Throwable) {
            // 日志不可用时静默放弃，优先保证页面渲染不中断
        }
    }

    protected function applySessionLifetime(): void
    {
        try {
            $value = DB::table('config_items')
                ->where('code', 'session_lifetime')
                ->where('status', 1)
                ->value('value');
        } catch (\Throwable) {
            return;
        }

        if ($value === null) {
            return;
        }

        $minutes = (int) $value;
        // 0 表示永不超时，设置为1年（525600分钟）
        if ($minutes === 0) {
            $minutes = 525600;
        }

        config(['session.lifetime' => $minutes]);
    }

    protected function applyMailConfig(): void
    {
        try {
            $items = DB::table('config_items')
                ->whereIn('code', [
                    'mail_mailer', 'mail_host', 'mail_port', 'mail_username',
                    'mail_password', 'mail_scheme', 'mail_from_address', 'mail_from_name',
                ])
                ->where('status', 1)
                ->pluck('value', 'code');
        } catch (\Throwable) {
            return;
        }

        if ($items->isEmpty()) {
            return;
        }

        if (! empty($items['mail_mailer'])) {
            config(['mail.default' => $items['mail_mailer']]);
        }
        if (! empty($items['mail_host'])) {
            config(['mail.mailers.smtp.host' => $items['mail_host']]);
        }
        if (isset($items['mail_port']) && $items['mail_port'] !== '') {
            config(['mail.mailers.smtp.port' => (int) $items['mail_port']]);
        }
        if (isset($items['mail_username']) && $items['mail_username'] !== '') {
            config(['mail.mailers.smtp.username' => $items['mail_username']]);
        }
        if (isset($items['mail_password']) && $items['mail_password'] !== '') {
            config(['mail.mailers.smtp.password' => $items['mail_password']]);
        }
        if (isset($items['mail_scheme']) && $items['mail_scheme'] !== '' && $items['mail_scheme'] !== 'null') {
            // 界面语义（ssl/tls）映射为 Symfony Mailer 支持的 scheme：ssl→smtps（隐式 TLS），tls→smtp（STARTTLS）
            $schemeMap = ['ssl' => 'smtps', 'tls' => 'smtp'];
            $scheme = $schemeMap[$items['mail_scheme']] ?? $items['mail_scheme'];
            config(['mail.mailers.smtp.scheme' => $scheme]);
        }
        if (! empty($items['mail_from_address'])) {
            config(['mail.from.address' => $items['mail_from_address']]);
        }
        if (! empty($items['mail_from_name'])) {
            config(['mail.from.name' => $items['mail_from_name']]);
        }
    }

    protected function applySystemTimezone(): void
    {
        $timezone = 'Asia/Shanghai';
        try {
            $row = DB::table('config_items')
                ->where('code', 'default_timezone')
                ->where('status', 1)
                ->value('value');
            if ($row && in_array($row, timezone_identifiers_list(), true)) {
                $timezone = $row;
            }
        } catch (\Throwable $e) {
        }

        date_default_timezone_set($timezone);
        config(['app.timezone' => $timezone]);
        Carbon::setTestNow(null);
    }

    /**
     * 提前注册域名绑定路由
     *
     * 在 boot 阶段（而非 booted 回调）注册域名路由，
     * 确保域名路由优先于 routes/web.php 中的兜底路由被匹配，
     * 使子域名模式下访问绑定域名直接进入应用首页。
     */

    /**
     * 注册绑定映射：绑定了子域名的应用域名列表。
     * 启动时由 registerDomainRoutesEarly() 填充。
     */
    protected static array $boundDomains = [];

    /**
     * 获取已绑定的子域名列表
     *
     * 供 main_url() 等辅助函数判断当前请求是否在绑定子域名上。
     */
    public static function getBoundDomains(): array
    {
        return static::$boundDomains;
    }

    protected function registerDomainRoutesEarly(): void
    {
        try {
            $domainConfigs = ConfigItem::where('code', 'like', '%_access_domain')
                ->where('value', '!=', '')
                ->whereNotNull('value')
                ->get();
        } catch (\Throwable) {
            return;
        }

        foreach ($domainConfigs as $config) {
            // 支持逗号分隔的多域名，如 "a.x.com,b.x.com"
            $domains = array_filter(array_map('trim', explode(',', $config->value)));
            if (empty($domains)) {
                continue;
            }

            // 从配置 code 中提取 app_id，如 app_cmspro_forum_access_domain → cmspro.forum
            $appId = null;
            if (preg_match('/^app_(.+)_access_domain$/', $config->code, $matches)) {
                $appId = str_replace('_', '.', $matches[1]);
            }
            if (!$appId) {
                continue;
            }

            // 检查应用是否已启用
            try {
                $appEnabled = AppModel::where('app_id', $appId)
                    ->where('status', AppStatus::ENABLED)
                    ->exists();
                if (!$appEnabled) {
                    continue;
                }
            } catch (\Throwable) {
                continue;
            }

            // 检查访问模式是否为域名绑定
            $accessModeCode = 'app_' . str_replace('.', '_', $appId) . '_access_mode';
            try {
                $accessMode = ConfigItem::where('code', $accessModeCode)
                    ->where('status', Status::ENABLED)
                    ->value('value');
                if ($accessMode !== 'domain') {
                    continue;
                }
            } catch (\Throwable) {
                continue;
            }

            static::$boundDomains = array_merge(static::$boundDomains, $domains);

            // 注册域名前端路由（提前注册，确保优先于 web.php 兜底路由）
            $className = app_id_to_class_name($appId);

            // 支持两种前端路由文件命名：home.php（如 CmsproForum）和 front.php（如 Boxcode）
            $routeCandidates = [
                ['file' => 'home.php', 'namespace' => 'Home'],
                ['file' => 'front.php', 'namespace' => 'Front'],
            ];

            foreach ($domains as $domain) {
                foreach ($routeCandidates as $candidate) {
                    $routesPath = base_path("app/Apps/{$className}/Routes/{$candidate['file']}");
                    if (file_exists($routesPath)) {
                        Route::domain($domain)
                            ->middleware(['web'])
                            ->namespace("App\\Apps\\{$className}\\Controllers\\{$candidate['namespace']}")
                            ->group($routesPath);
                        break;
                    }
                }

                // 注册子域名 catch-all 路由：拦截所有未匹配的请求，返回 404
                // 推迟到 booted 阶段注册，确保在应用 API 路由（应用 Provider boot 在 booted 回调中执行）之后
                // 使用 abort(404) 抛出 NotFoundHttpException，由 bootstrap/app.php 中的异常处理器统一渲染
                // errors/404.blade.php 视图（HTTP 200）。若直接 response()->view(..., 404) 返回 HTTP 404，
                // nginx 的 fastcgi_intercept_errors on 会拦截并显示 nginx 自带的 404 页，而非 Laravel 视图。
                $this->app->booted(function () use ($domain) {
                    Route::domain($domain)
                        ->middleware(['web'])
                        ->any('{any}', function () {
                            abort(404);
                        })
                        // 放行 api/ 前缀（通用规则，经用户确认 2026-09-03）：各应用的全局 API
                        // 均以 api/ 为前缀注册且不带 domain 约束（本就全域名可访问），但其路由
                        // 由应用 Provider 在 booted 阶段注册，时机上可能晚于本 catch-all。
                        // catch-all 的意图是隔离子域名下的页面类请求（/admin、/user 等），
                        // API 类请求交由路由表自然匹配；未匹配的 api/ 路径仍由框架返回 404。
                        ->where('any', '^(?!api/).*');
                });
            }

            // 标记域名路由已提前注册，避免应用 ServiceProvider 重复注册
            $this->app->instance("domain_routes_registered.{$appId}", true);
        }
    }

    /**
     * 应用卸载时清理该应用的推送型通知（admin_notifications.app_id）。
     */
    protected function registerNotificationCleanup(): void
    {
        try {
            $hooks = $this->app->make(HookManager::class);
            $notifications = $this->app->make(\App\Services\NotificationService::class);
            $hooks->registerAction('app.uninstalled', function ($appId) use ($notifications) {
                try {
                    $notifications->handleAppUninstalled((string) $appId);
                } catch (\Throwable $e) {
                    report($e);
                }
            });
        } catch (\Throwable) {
            // 表尚未创建等场景不阻断启动
        }
    }
}
