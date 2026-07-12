<?php

namespace App\Apps\CmsproForum;

use App\Models\AdminMenu;
use App\Models\ConfigItem;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider as BaseServiceProvider;

class ServiceProvider extends BaseServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(
            base_path('app/Apps/CmsproForum/Config/forum.php'),
            'apps.cmspro.forum'
        );

        // 加载应用级辅助函数
        require_once base_path('app/Apps/CmsproForum/helpers.php');

        // 显式注册 TopicService 和 ReplyService，确保 RuleService 可选依赖被正确注入
        // Laravel 容器解析可选参数（?Class $param = null）时，若类未显式绑定则使用默认值 null
        $this->app->when(\App\Apps\CmsproForum\Services\TopicService::class)
            ->needs(\App\Apps\Points\Services\RuleService::class)
            ->give(function () {
                try {
                    return $this->app->make(\App\Apps\Points\Services\RuleService::class);
                } catch (\Throwable $e) {
                    return null;
                }
            });

        $this->app->when(\App\Apps\CmsproForum\Services\ReplyService::class)
            ->needs(\App\Apps\Points\Services\RuleService::class)
            ->give(function () {
                try {
                    return $this->app->make(\App\Apps\Points\Services\RuleService::class);
                } catch (\Throwable $e) {
                    return null;
                }
            });
    }

    public function boot(): void
    {
        $this->registerRoutes();
        $this->loadViews();
        $this->registerViewComposers();

        // 注册每日统计定时任务
        $this->app->booted(function () {
            $schedule = $this->app->make(\Illuminate\Console\Scheduling\Schedule::class);
            $schedule->call(function () {
                app(\App\Apps\CmsproForum\Services\ForumStatService::class)->recordDailyStat();
            })->dailyAt('00:05')->name('cmspro.forum.daily-stat');
        });
    }

    protected function registerRoutes(): void
    {
        // 后台管理路由（页面 + API，路由文件内用 prefix('api') 子组分离）
        Route::prefix('admin/cmspro/forum')
            ->middleware(['web', 'auth:admin'])
            ->group(base_path('app/Apps/CmsproForum/Routes/admin.php'));

        // 用户端路由（页面 + API，路由文件内用 prefix('api') 子组分离）
        Route::prefix('user/cmspro/forum')
            ->middleware(['web', 'auth:web'])
            ->group(base_path('app/Apps/CmsproForum/Routes/user.php'));

        // 前端路由（根据配置动态注册）
        $this->registerHomeRoutes();
    }

    protected function registerHomeRoutes(): void
    {
        $accessMode = $this->getConfigValue('access_mode', 'path');

        if ($accessMode === 'domain') {
            $domainConfig = $this->getConfigValue('access_domain', '');
            if (empty($domainConfig)) {
                return;
            }

            // 支持逗号分隔的多域名，如 "forum.example.com,bbs.example.com"
            $domains = array_map('trim', explode(',', $domainConfig));
            $domains = array_filter($domains);

            foreach ($domains as $domain) {
                // 域名前端路由可能已由 AppServiceProvider 提前注册（确保优先于兜底路由）
                // 此处仅在前端路由未提前注册时才注册，API 路由始终在此注册
                if (!$this->app->bound('domain_routes_registered.cmspro.forum')) {
                    Route::domain($domain)
                        ->middleware(['web'])
                        ->namespace('App\Apps\CmsproForum\Controllers\Home')
                        ->group(base_path('app/Apps/CmsproForum/Routes/home.php'));
                }

                Route::domain($domain)
                    ->prefix('api/forum')
                    ->middleware(['web', 'throttle:60,1'])
                    ->namespace('App\Apps\CmsproForum\Controllers\HomeApi')
                    ->group(base_path('app/Apps/CmsproForum/Routes/home-api.php'));
            }
        } else {
            // 路径前缀模式
            $path = $this->getConfigValue('access_path', 'forum');
            Route::prefix($path)
                ->middleware(['web'])
                ->namespace('App\Apps\CmsproForum\Controllers\Home')
                ->group(base_path('app/Apps/CmsproForum/Routes/home.php'));

            Route::prefix('api/forum')
                ->middleware(['web', 'throttle:60,1'])
                ->namespace('App\Apps\CmsproForum\Controllers\HomeApi')
                ->group(base_path('app/Apps/CmsproForum/Routes/home-api.php'));
        }
    }

    protected function loadViews(): void
    {
        $this->loadViewsFrom(
            base_path('app/Apps/CmsproForum/Views'),
            'cmspro.forum'
        );
    }

    protected function registerViewComposers(): void
    {
        // 为前端布局注入导航菜单、版块列表、论坛统计
        View::composer('cmspro.forum::layouts.home', function ($view) {
            try {
                $menus = AdminMenu::where('status', 1)
                    ->where('visible', 1)
                    ->where('terminal_type', 'home')
                    ->where('app_id', 'cmspro.forum')
                    ->orderBy('sort', 'asc')
                    ->get(['id', 'parent_id', 'name', 'path', 'icon', 'sort']);

                $homeMenus = AdminMenu::where('status', 1)
                    ->where('visible', 1)
                    ->where('terminal_type', 'home')
                    ->orderBy('sort', 'asc')
                    ->get(['id', 'parent_id', 'name', 'path', 'icon', 'sort', 'visible', 'app_id', 'terminal_type']);

                $categories = \App\Apps\CmsproForum\Models\Category::where('status', 1)
                    ->where('parent_id', 0)
                    ->orderBy('sort', 'asc')
                    ->get();

                $forumTitle = ConfigItem::where('code', 'app_cmspro_forum_forum_title')->value('value') ?? '社区论坛';
                $forumDescription = ConfigItem::where('code', 'app_cmspro_forum_forum_description')->value('value') ?? '';
                $forumKeywords = ConfigItem::where('code', 'app_cmspro_forum_forum_keywords')->value('value') ?? '';

                // 签到应用是否启用（缓存 1 小时，避免每次渲染都查 DB）
                $signinAppEnabled = \Illuminate\Support\Facades\Cache::remember(
                    'forum:signin_app_enabled',
                    3600,
                    fn () => \Illuminate\Support\Facades\DB::table('apps')
                        ->where('app_id', 'cmspro.signin')
                        ->where('status', 1)
                        ->exists()
                );

                // 服务端查询签到状态，避免子域名模式下跨域 AJAX
                // 子域名上 /api/user/cmspro/signin/status 会被 catch-all 拦截，
                // 且跨域请求因 SameSite=Lax 不会携带 session cookie
                $signinStatus = null;
                if ($signinAppEnabled && \Illuminate\Support\Facades\Auth::guard('web')->check()) {
                    $signinServiceClass = \App\Apps\CmsproSignin\Services\SignInService::class;
                    if (class_exists($signinServiceClass)) {
                        try {
                            $signinService = app($signinServiceClass);
                            $signinStatus = $signinService->getUserStatus(
                                \Illuminate\Support\Facades\Auth::guard('web')->id()
                            );
                        } catch (\Throwable $e) {
                            // 签到服务异常时静默处理，前端降级显示默认值
                        }
                    }
                }
            } catch (\Throwable $e) {
                $menus = collect();
                $homeMenus = collect();
                $categories = collect();
                $forumTitle = '社区论坛';
                $forumDescription = '';
                $forumKeywords = '';
                $signinAppEnabled = false;
                $signinStatus = null;
            }

            $view->with('forumMenus', $menus)
                 ->with('homeMenus', $homeMenus)
                 ->with('forumCategories', $categories)
                 ->with('forumTitle', $forumTitle)
                 ->with('forumDescription', $forumDescription)
                 ->with('forumKeywords', $forumKeywords)
                 ->with('signinAppEnabled', $signinAppEnabled)
                 ->with('signinStatus', $signinStatus);
        });
    }

    /**
     * 从数据库读取配置值
     */
    protected function getConfigValue(string $name, string $default = ''): string
    {
        try {
            $value = ConfigItem::where('code', 'app_cmspro_forum_' . $name)->value('value');
            return $value ?? $default;
        } catch (\Throwable $e) {
            return $default;
        }
    }
}
