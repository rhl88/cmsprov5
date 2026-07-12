<?php

namespace App\Apps\Cmsprohome;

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
        // Cmsprohome 为未绑定子域名的应用，注册为无域名路由。
        // 子域名隔离由 AppServiceProvider::registerDomainRoutesEarly() 在绑定子域名（如 bbs.cmspro.com）
        // 上注册的 {any} catch-all 路由实现：子域名下非本应用路由会被拦截返回 404。
        // 此处无需再对 Cmsprohome 路由做域名限制，否则会误伤非 www 主域名（如 cmspro.com）的访问。
        Route::middleware(['web'])
            ->group(base_path('app/Apps/Cmsprohome/Routes/web.php'));

        Route::prefix('api/home')
            ->middleware(['web', 'throttle:60,1'])
            ->group(base_path('app/Apps/Cmsprohome/Routes/api.php'));

        // 后台路由（需要管理员认证）
        Route::middleware(['web', 'auth:admin'])
            ->prefix('admin/cmsprohome')
            ->group(base_path('app/Apps/Cmsprohome/Routes/admin.php'));
    }

    protected function loadViews(): void
    {
        $this->loadViewsFrom(
            base_path('app/Apps/Cmsprohome/Views'),
            'cmsprohome'
        );
    }

    protected function registerViewComposers(): void
    {
        View::composer('cmsprohome::layouts.home', function ($view) {
            try {
                $menus = AdminMenu::where('status', 1)
                    ->where('visible', 1)
                    ->where('terminal_type', 'home')
                    ->orderBy('sort', 'asc')
                    ->get(['id', 'parent_id', 'name', 'path', 'icon', 'sort', 'visible', 'app_id', 'terminal_type']);

                $view->with('homeMenus', $menus);
            } catch (\Throwable) {
                $view->with('homeMenus', collect());
            }
        });
    }
}
