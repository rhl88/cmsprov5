<?php

namespace App\Apps\CmsproFlow;

use App\Apps\CmsproFlow\Services\AgentLoopEngine;
use App\Apps\CmsproFlow\Services\AgentTriggerService;
use App\Apps\CmsproFlow\Services\FlowModelService;
use App\Apps\CmsproFlow\Services\MemoryService;
use App\Apps\CmsproFlow\Services\NodeHandlerRegistry;
use App\Apps\CmsproFlow\Services\TextToFlowService;
use App\Apps\CmsproFlow\Services\ToolRegistry;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider as BaseServiceProvider;

class ServiceProvider extends BaseServiceProvider
{
    public function boot(): void
    {
        $this->registerRoutes();
        $this->loadViews();
        $this->registerCommands();
        $this->registerEventTriggers();
    }

    /**
     * 注册容器绑定
     */
    public function register(): void
    {
        // 合并应用配置到 config('cmspro.flow.*')，修复此前 config 取不到默认值的问题
        $this->mergeConfigFrom(
            base_path('app/Apps/CmsproFlow/Config/deflow.php'),
            'cmspro.flow'
        );

        $this->app->singleton(NodeHandlerRegistry::class, function () {
            return new NodeHandlerRegistry();
        });

        $this->app->singleton(ToolRegistry::class, function () {
            return new ToolRegistry();
        });

        $this->app->singleton(FlowModelService::class, function () {
            return new FlowModelService();
        });

        $this->app->singleton(TextToFlowService::class, function ($app) {
            return new TextToFlowService(
                $app->make(NodeHandlerRegistry::class),
                $app->make(FlowModelService::class)
            );
        });

        $this->app->singleton(MemoryService::class, function () {
            return new MemoryService();
        });

        $this->app->singleton(AgentLoopEngine::class, function ($app) {
            return new AgentLoopEngine(
                $app->make(ToolRegistry::class),
                $app->make(MemoryService::class)
            );
        });

        $this->app->singleton(AgentTriggerService::class, function ($app) {
            return new AgentTriggerService(
                $app->make(AgentLoopEngine::class)
            );
        });
    }

    /**
     * 注册后台与用户端路由
     */
    protected function registerRoutes(): void
    {
        // 后台路由
        Route::prefix('admin/cmspro/flow')
            ->namespace('App\Apps\CmsproFlow\Controllers\Admin')
            ->middleware(['web', 'auth:admin'])
            ->group(base_path('app/Apps/CmsproFlow/Routes/admin.php'));

        // 用户端视图路由
        Route::prefix('user/cmspro/flow')
            ->namespace('App\Apps\CmsproFlow\Controllers\User')
            ->middleware(['web', 'auth:web'])
            ->group(base_path('app/Apps/CmsproFlow/Routes/user.php'));

        // 用户端 API 路由
        Route::prefix('user/api/cmspro/flow')
            ->namespace('App\Apps\CmsproFlow\Controllers\User')
            ->middleware(['web', 'auth:web'])
            ->group(base_path('app/Apps/CmsproFlow/Routes/user_api.php'));

        // Webhook 免登录入口（无状态、无 CSRF，供外部系统回调触发 Agent）
        Route::prefix('webhook/cmspro/flow')
            ->namespace('App\Apps\CmsproFlow\Controllers\Webhook')
            ->middleware('api')
            ->group(base_path('app/Apps/CmsproFlow/Routes/webhook.php'));
    }

    /**
     * 加载视图
     */
    protected function loadViews(): void
    {
        $this->loadViewsFrom(
            base_path('app/Apps/CmsproFlow/Views'),
            'cmspro.flow'
        );
    }

    /**
     * 注册 Artisan 命令
     */
    protected function registerCommands(): void
    {
        $this->commands([
            Console\RunFlowCommand::class,
            Console\WebSocketServerCommand::class,
            Console\RunAgentTriggerCommand::class,
        ]);
    }

    /**
     * 注册 event 类型触发器的事件监听（P1-7 真实调度）
     *
     * 遍历启用的 event 触发器动态挂钩 Event::listen；
     * 表未迁移或查询异常时静默跳过，避免影响应用启动。
     */
    protected function registerEventTriggers(): void
    {
        try {
            if (!\Illuminate\Support\Facades\Schema::hasTable('app_cmspro_flow_agent_triggers')) {
                return;
            }
            $this->app->make(AgentTriggerService::class)->registerEventListeners();
        } catch (\Throwable $e) {
            // 启动阶段静默：记录后跳过，不阻断应用引导
            \Illuminate\Support\Facades\Log::warning('[CmsproFlow] event 触发器注册跳过：' . $e->getMessage());
        }
    }
}
