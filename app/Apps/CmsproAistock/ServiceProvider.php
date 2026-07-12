<?php

namespace App\Apps\CmsproAistock;

use App\Apps\CmsproAistock\Console\AnalyzeHotCommand;
use App\Apps\CmsproAistock\Console\CleanupCommand;
use App\Apps\CmsproAistock\Console\CrawlDataCommand;
use App\Apps\CmsproAistock\Console\DailySummaryCommand;
use App\Apps\CmsproAistock\Console\MonitorAlertCommand;
use App\Apps\CmsproAistock\Console\SeedTestDataCommand;
use App\Apps\CmsproAistock\Console\UpdatePoolCommand;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider as BaseServiceProvider;

/**
 * AI智能选股应用服务提供者
 */
class ServiceProvider extends BaseServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(
            base_path('app/Apps/CmsproAistock/Config/aistock.php'),
            'apps.cmspro.aistock'
        );
    }

    public function boot(): void
    {
        $this->registerRoutes();
        $this->loadViews();
        $this->registerCommands();
        $this->registerSchedules();
    }

    /**
     * 注册路由：后台、用户端、前端三终端
     */
    protected function registerRoutes(): void
    {
        // 后台管理路由
        Route::prefix('admin/cmspro/aistock')
            ->namespace('App\Apps\CmsproAistock\Controllers\Admin')
            ->middleware(['web', 'auth:admin'])
            ->group(base_path('app/Apps/CmsproAistock/Routes/admin.php'));

        // 后台API路由
        Route::prefix('api/admin/cmspro/aistock')
            ->namespace('App\Apps\CmsproAistock\Controllers\Admin')
            ->middleware(['web', 'auth:admin'])
            ->group(base_path('app/Apps/CmsproAistock/Routes/admin_api.php'));

        // 用户端视图路由
        Route::prefix('user/cmspro/aistock')
            ->namespace('App\Apps\CmsproAistock\Controllers\User')
            ->middleware(['web', 'auth:web'])
            ->group(base_path('app/Apps/CmsproAistock/Routes/user.php'));

        // 用户端API路由
        Route::prefix('api/user/cmspro/aistock')
            ->namespace('App\Apps\CmsproAistock\Controllers\User')
            ->middleware(['web', 'auth:web'])
            ->group(base_path('app/Apps/CmsproAistock/Routes/user_api.php'));

        // 前端公开路由（无需认证）
        Route::prefix('aistock')
            ->namespace('App\Apps\CmsproAistock\Controllers\Home')
            ->middleware(['web'])
            ->group(base_path('app/Apps/CmsproAistock/Routes/home.php'));

        // 前端公开API路由
        Route::prefix('api/aistock')
            ->namespace('App\Apps\CmsproAistock\Controllers\Home')
            ->middleware(['throttle:60,1'])
            ->group(base_path('app/Apps/CmsproAistock/Routes/home_api.php'));
    }

    /**
     * 加载视图命名空间
     */
    protected function loadViews(): void
    {
        $this->loadViewsFrom(
            base_path('app/Apps/CmsproAistock/Views'),
            'aistock'
        );
    }

    /**
     * 注册Console命令
     */
    protected function registerCommands(): void
    {
        $this->commands([
            CrawlDataCommand::class,
            AnalyzeHotCommand::class,
            UpdatePoolCommand::class,
            MonitorAlertCommand::class,
            DailySummaryCommand::class,
            CleanupCommand::class,
            SeedTestDataCommand::class,
        ]);
    }

    /**
     * 注册定时任务调度
     */
    protected function registerSchedules(): void
    {
        $this->app->booted(function () {
            $schedule = $this->app->make(\Illuminate\Console\Scheduling\Schedule::class);

            // 数据采集：每5分钟检查一次，内部按平台频率判断是否执行
            $schedule->command('aistock:crawl')->everyFiveMinutes()->withoutOverlapping();

            // 热点分析：每2小时执行一次
            $schedule->command('aistock:analyze-hot')->everyTwoHours()->withoutOverlapping();

            // 个股池更新：每日8:00执行
            $schedule->command('aistock:update-pool')->dailyAt('08:00')->withoutOverlapping();

            // 异动监控：交易时间每5分钟执行
            $schedule->command('aistock:monitor-alert')
                ->weekdays()
                ->between('9:25', '11:35')
                ->between('12:55', '15:05')
                ->everyFiveMinutes()
                ->withoutOverlapping();

            // 午盘总结：每日11:30生成
            $schedule->command('aistock:daily-summary')->weekdays()->dailyAt('11:30')->withoutOverlapping();

            // 数据清理：每日凌晨3:00执行
            $schedule->command('aistock:cleanup')->dailyAt('03:00');
        });
    }
}
