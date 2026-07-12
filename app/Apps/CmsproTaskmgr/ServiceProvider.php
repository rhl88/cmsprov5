<?php

namespace App\Apps\CmsproTaskmgr;

use App\Apps\CmsproTaskmgr\Models\Task;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider as BaseServiceProvider;

class ServiceProvider extends BaseServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(
            base_path('app/Apps/CmsproTaskmgr/Config/taskmgr.php'),
            'apps.cmspro.taskmgr'
        );
    }

    public function boot(): void
    {
        $this->registerRoutes();
        $this->loadViews();
        $this->registerSchedule();
    }

    protected function registerRoutes(): void
    {
        Route::prefix('admin/cmspro/taskmgr')
            ->namespace('App\Apps\CmsproTaskmgr\Controllers')
            ->middleware(['web', 'auth:admin'])
            ->group(base_path('app/Apps/CmsproTaskmgr/Routes/web.php'));
    }

    protected function loadViews(): void
    {
        $this->loadViewsFrom(
            base_path('app/Apps/CmsproTaskmgr/Views'),
            'cmspro.taskmgr'
        );
    }

    /**
     * 从数据库读取启用的任务，动态注册到 Laravel Scheduler
     */
    protected function registerSchedule(): void
    {
        $this->app->booted(function () {
            try {
                $schedule = $this->app->make(Schedule::class);
                $tasks = Task::where('status', 1)->get();

                foreach ($tasks as $task) {
                    $event = $schedule->call(function () use ($task) {
                        app(Services\TaskService::class)->executeTask($task->fresh() ?? $task);
                    })
                    ->cron($task->cron_expression)
                    ->name('taskmgr:' . $task->id)
                    ->when(function () use ($task) {
                        return $task->fresh()?->status === 1;
                    });

                    if ($task->without_overlapping) {
                        $event->withoutOverlapping($task->timeout + 60);
                    }
                }
            } catch (\Throwable $e) {
                // 应用未安装或数据库不可用时静默处理
            }
        });
    }
}
