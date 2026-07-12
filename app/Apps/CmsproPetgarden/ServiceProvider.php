<?php

namespace App\Apps\CmsproPetgarden;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider as BaseServiceProvider;

class ServiceProvider extends BaseServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(
            base_path('app/Apps/CmsproPetgarden/Config/petgarden.php'),
            'apps.cmspro.petgarden'
        );
    }

    public function boot(): void
    {
        $this->registerRoutes();
        $this->loadViews();
    }

    protected function registerRoutes(): void
    {
        // 后台管理路由
        Route::prefix('admin/cmspro/petgarden')
            ->namespace('App\Apps\CmsproPetgarden\Controllers\Admin')
            ->middleware(['web', 'auth:admin'])
            ->group(base_path('app/Apps/CmsproPetgarden/Routes/admin.php'));

        // 后台API路由
        Route::prefix('admin/cmspro/petgarden/api')
            ->namespace('App\Apps\CmsproPetgarden\Controllers\Admin')
            ->middleware(['web', 'auth:admin'])
            ->group(base_path('app/Apps/CmsproPetgarden/Routes/admin_api.php'));

        // 用户端首页路由
        Route::prefix('pet')
            ->namespace('App\Apps\CmsproPetgarden\Controllers\Home')
            ->middleware(['web'])
            ->group(base_path('app/Apps/CmsproPetgarden/Routes/home.php'));

        // 老师端路由
        Route::prefix('pet/teacher')
            ->namespace('App\Apps\CmsproPetgarden\Controllers\Teacher')
            ->middleware(['web', 'auth:web'])
            ->group(base_path('app/Apps/CmsproPetgarden/Routes/teacher.php'));

        // 老师端API路由
        Route::prefix('api/pet/teacher')
            ->namespace('App\Apps\CmsproPetgarden\Controllers\Teacher')
            ->middleware(['web', 'auth:web'])
            ->group(base_path('app/Apps/CmsproPetgarden/Routes/teacher_api.php'));

        // 家长端路由
        Route::prefix('pet/parent')
            ->namespace('App\Apps\CmsproPetgarden\Controllers\ParentUser')
            ->middleware(['web', 'auth:web'])
            ->group(base_path('app/Apps/CmsproPetgarden/Routes/parent.php'));

        // 家长端API路由
        Route::prefix('api/pet/parent')
            ->namespace('App\Apps\CmsproPetgarden\Controllers\ParentUser')
            ->middleware(['web', 'auth:web'])
            ->group(base_path('app/Apps/CmsproPetgarden/Routes/parent_api.php'));

        // 学生端路由
        Route::prefix('pet/student')
            ->namespace('App\Apps\CmsproPetgarden\Controllers\Student')
            ->middleware(['web', 'auth:web'])
            ->group(base_path('app/Apps/CmsproPetgarden/Routes/student.php'));

        // 学生端API路由
        Route::prefix('api/pet/student')
            ->namespace('App\Apps\CmsproPetgarden\Controllers\Student')
            ->middleware(['web', 'auth:web'])
            ->group(base_path('app/Apps/CmsproPetgarden/Routes/student_api.php'));
    }

    protected function loadViews(): void
    {
        $this->loadViewsFrom(
            base_path('app/Apps/CmsproPetgarden/Views'),
            'petgarden'
        );
    }
}
