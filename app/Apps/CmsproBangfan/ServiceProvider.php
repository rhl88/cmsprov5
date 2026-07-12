<?php

namespace App\Apps\CmsproBangfan;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider as BaseServiceProvider;
use App\Models\AdminMenu;

class ServiceProvider extends BaseServiceProvider
{
    public function register(): void
    {
    }

    public function boot(): void
    {
        $this->registerRoutes();
        $this->loadViews();
        $this->registerViewComposers();
    }

    protected function registerRoutes(): void
    {
        // 前端路由（根路径，公开访问）
        Route::middleware(['web'])
            ->namespace('App\Apps\CmsproBangfan\Controllers\Home')
            ->group(base_path('app/Apps/CmsproBangfan/Routes/home.php'));

        // 前端API路由
        Route::prefix('api/bangfan')
            ->middleware(['throttle:60,1'])
            ->namespace('App\Apps\CmsproBangfan\Controllers\HomeApi')
            ->group(base_path('app/Apps/CmsproBangfan/Routes/home_api.php'));

        // 后台路由
        Route::prefix('admin/cmspro/bangfan')
            ->middleware(['web', 'auth:admin'])
            ->namespace('App\Apps\CmsproBangfan\Controllers\Admin')
            ->group(base_path('app/Apps/CmsproBangfan/Routes/admin.php'));

        // 后台API路由
        Route::prefix('api/admin/bangfan')
            ->middleware(['web', 'auth:admin'])
            ->namespace('App\Apps\CmsproBangfan\Controllers\AdminApi')
            ->group(base_path('app/Apps/CmsproBangfan/Routes/admin_api.php'));
    }

    protected function loadViews(): void
    {
        $this->loadViewsFrom(
            base_path('app/Apps/CmsproBangfan/Views'),
            'bangfan'
        );
    }

    protected function registerViewComposers(): void
    {
        View::composer('bangfan::layouts.home', function ($view) {
            try {
                $menus = AdminMenu::where('status', 1)
                    ->where('visible', 1)
                    ->where('terminal_type', 'home')
                    ->where('app_id', 'cmspro.bangfan')
                    ->orderBy('sort', 'asc')
                    ->get(['id', 'parent_id', 'name', 'path', 'icon', 'sort', 'visible', 'app_id', 'terminal_type']);

                $view->with('homeMenus', $menus);
            } catch (\Throwable) {
                $view->with('homeMenus', collect());
            }
        });
    }
}
