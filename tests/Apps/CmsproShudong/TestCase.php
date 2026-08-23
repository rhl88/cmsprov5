<?php

namespace Tests\Apps\CmsproShudong;

use App\Apps\CmsproShudong\ServiceProvider as ShudongServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase as BaseTestCase;

/**
 * 初爱树洞应用测试基类
 *
 * 使用 RefreshDatabase 自动运行 database/migrations 下的系统核心表迁移，
 * 再通过 runShudongMigrations() 加载应用专属迁移文件创建 13 张树洞表。
 *
 * 注意：seedDefaultCategories() 使用 DB::table 而非 Category 模型，
 * 避免依赖任务 3 才创建的模型类，确保任务 2 的迁移测试可独立运行。
 */
abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->app['config']->set(
            'apps.cmspro.shudong',
            require __DIR__ . '/../../../app/Apps/CmsproShudong/Config/shudong.php'
        );

        // 测试环境 apps 表为空，AppServiceProvider 不会动态注册树洞 ServiceProvider，
        // 需手动注册以加载 helpers.php 辅助函数并注册 VisitorService 单例。
        // register 幂等：mergeConfigFrom / require_once / singleton 均可重复执行。
        if (!$this->app->providerIsLoaded(ShudongServiceProvider::class)) {
            $this->app->register(ShudongServiceProvider::class);
        }

        $this->runShudongMigrations();
        $this->seedDefaultCategories();
    }

    /**
     * 加载应用专属迁移文件并执行 up()
     * 直接 require 匿名类迁移文件并调用 up()，不依赖 migrations 表记录
     * 每个 up() 内部有 Schema::hasTable 幂等检查
     */
    protected function runShudongMigrations(): void
    {
        $migrationsPath = __DIR__ . '/../../../app/Apps/CmsproShudong/Migrations';

        if (!is_dir($migrationsPath)) {
            return;
        }

        foreach (glob($migrationsPath . '/*.php') as $file) {
            $migration = require $file;
            if (method_exists($migration, 'up')) {
                $migration->up();
            }
        }
    }

    /**
     * 种子默认主题分类
     * 使用 DB::table 直接写入，避免依赖 Category 模型（任务 3 创建）
     */
    protected function seedDefaultCategories(): void
    {
        $table = 'app_cmspro_shudong_categories';

        if (!DB::getSchemaBuilder()->hasTable($table)) {
            return;
        }

        if (DB::table($table)->count() > 0) {
            return;
        }

        $now = now();

        DB::table($table)->insert([
            [
                'name' => '暗恋',
                'slug' => 'secret-love',
                'icon' => 'fa fa-heart-o',
                'description' => '藏在心底的喜欢',
                'sort' => 1,
                'status' => 1,
                'create_time' => $now,
                'update_time' => $now,
            ],
            [
                'name' => '初恋',
                'slug' => 'first-love',
                'icon' => 'fa fa-heart',
                'description' => '第一次心动',
                'sort' => 2,
                'status' => 1,
                'create_time' => $now,
                'update_time' => $now,
            ],
            [
                'name' => '其他',
                'slug' => 'other',
                'icon' => 'fa fa-ellipsis-h',
                'description' => '其他情感',
                'sort' => 99,
                'status' => 1,
                'create_time' => $now,
                'update_time' => $now,
            ],
        ]);
    }
}
