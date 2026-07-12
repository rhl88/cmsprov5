<?php

namespace App\Apps\CmsproWebsite;

use App\Models\AdminMenu;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider as BaseServiceProvider;

class ServiceProvider extends BaseServiceProvider
{
    /**
     * 注册应用配置
     */
    public function register(): void
    {
        $this->mergeConfigFrom(
            base_path('app/Apps/CmsproWebsite/Config/website.php'),
            'apps.cmspro.website'
        );
    }

    /**
     * 启动应用服务
     */
    public function boot(): void
    {
        $this->registerRoutes();
        $this->loadViews();
        $this->registerViewComposer();
    }

    /**
     * 注册路由
     */
    protected function registerRoutes(): void
    {
        // 前台页面路由（无需认证）
        Route::middleware(['web'])
            ->group(base_path('app/Apps/CmsproWebsite/Routes/home.php'));

        // 前台API路由
        Route::prefix('api/website')
            ->middleware(['throttle:60,1'])
            ->group(base_path('app/Apps/CmsproWebsite/Routes/api.php'));

        // 后台管理路由
        Route::prefix('admin/cmspro/website')
            ->middleware(['web', 'auth:admin'])
            ->group(base_path('app/Apps/CmsproWebsite/Routes/admin.php'));
    }

    /**
     * 加载视图
     */
    protected function loadViews(): void
    {
        $this->loadViewsFrom(
            base_path('app/Apps/CmsproWebsite/Views'),
            'cmsprowebsite'
        );
    }

    /**
     * 注册视图合成器，为前台布局注入导航菜单和公司/联系信息
     */
    protected function registerViewComposer(): void
    {
        View::composer('cmsprowebsite::layouts.home', function ($view) {
            $menus = AdminMenu::where('status', 1)
                ->where('visible', 1)
                ->where('terminal_type', 'home')
                ->where('app_id', 'cmspro.website')
                ->orderBy('sort', 'asc')
                ->get();

            $companyInfo = [];
            $contactInfo = [];
            try {
                $companyInfo = \App\Apps\CmsproWebsite\Models\Setting::getGroupSettings('company');
                $contactInfo = \App\Apps\CmsproWebsite\Models\Setting::getGroupSettings('contact');
            } catch (\Exception $e) {
                // 应用未安装时降级
            }

            $view->with('homeMenus', $menus)
                 ->with('companyInfo', $companyInfo)
                 ->with('contactInfo', $contactInfo);
        });
    }
}
