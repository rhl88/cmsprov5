<?php

namespace App\Apps\CmsproAihub;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider as BaseServiceProvider;

class ServiceProvider extends BaseServiceProvider
{
    public function boot(): void
    {
        $this->registerRoutes();
    }

    protected function registerRoutes(): void
    {
        // 代理API路由（对外，无认证，纯转发）
        Route::prefix('api/aiproxy')
            ->middleware(['api'])
            ->group(base_path('app/Apps/CmsproAihub/Routes/proxy.php'));
    }
}
