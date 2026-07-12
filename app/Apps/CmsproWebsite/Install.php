<?php

namespace App\Apps\CmsproWebsite;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class Install
{
    /**
     * 安装时执行
     */
    public function install(): void
    {
        $this->runMigrations();
        $this->seedDefaultData();
    }

    /**
     * 卸载时执行（仅清理非数据库资源）
     */
    public function uninstall(): void
    {
        $this->rollbackMigrations();
        Cache::flush();
    }

    /**
     * 升级时执行
     */
    public function upgrade(string $fromVersion, string $toVersion): void
    {
        $this->runMigrations();
    }

    /**
     * 执行迁移（兜底机制）
     */
    protected function runMigrations(): void
    {
        $migrationsPath = __DIR__ . '/Migrations';
        $migrationFiles = glob($migrationsPath . '/*.php');

        foreach ($migrationFiles as $file) {
            $migrationName = pathinfo($file, PATHINFO_FILENAME);

            if (DB::table('migrations')->where('migration', $migrationName)->exists()) {
                continue;
            }

            $migration = require $file;
            if (method_exists($migration, 'up')) {
                try {
                    $migration->up();

                    DB::table('migrations')->insert([
                        'migration' => $migrationName,
                        'batch' => DB::table('migrations')->max('batch') + 1,
                    ]);
                } catch (\Throwable $e) {
                    Log::error('企业官网应用迁移执行失败', [
                        'app' => 'cmspro.website',
                        'file' => basename($file),
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        }
    }

    /**
     * 回滚迁移（兜底机制）
     */
    protected function rollbackMigrations(): void
    {
        $migrationsPath = __DIR__ . '/Migrations';
        $migrationFiles = glob($migrationsPath . '/*.php');

        foreach (array_reverse($migrationFiles) as $file) {
            $migrationName = pathinfo($file, PATHINFO_FILENAME);

            if (!DB::table('migrations')->where('migration', $migrationName)->exists()) {
                continue;
            }

            $migration = require $file;
            if (method_exists($migration, 'down')) {
                try {
                    $migration->down();

                    DB::table('migrations')->where('migration', $migrationName)->delete();
                } catch (\Throwable $e) {
                    Log::error('企业官网应用迁移回滚失败', [
                        'app' => 'cmspro.website',
                        'file' => basename($file),
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        }
    }

    /**
     * 填充默认数据
     */
    protected function seedDefaultData(): void
    {
        // 默认网站设置
        $settings = [
            ['group' => 'company', 'key' => 'name', 'value' => '企业名称', 'type' => 'text'],
            ['group' => 'company', 'key' => 'slogan', 'value' => '专注品质，追求卓越', 'type' => 'text'],
            ['group' => 'company', 'key' => 'description', 'value' => '一家致力于为客户提供优质产品和服务的企业', 'type' => 'textarea'],
            ['group' => 'company', 'key' => 'logo', 'value' => '', 'type' => 'image'],
            ['group' => 'company', 'key' => 'founded_year', 'value' => '2010', 'type' => 'text'],
            ['group' => 'contact', 'key' => 'phone', 'value' => '400-000-0000', 'type' => 'text'],
            ['group' => 'contact', 'key' => 'email', 'value' => 'info@example.com', 'type' => 'text'],
            ['group' => 'contact', 'key' => 'address', 'value' => '北京市朝阳区xxx路xxx号', 'type' => 'text'],
            ['group' => 'contact', 'key' => 'work_time', 'value' => '周一至周五 9:00-18:00', 'type' => 'text'],
            ['group' => 'contact', 'key' => 'wechat', 'value' => '', 'type' => 'image'],
            ['group' => 'home', 'key' => 'hero_title', 'value' => '专业解决方案，助力企业数字化转型', 'type' => 'text'],
            ['group' => 'home', 'key' => 'hero_subtitle', 'value' => '我们提供全方位的技术服务与产品，帮助企业实现高效运营与持续增长', 'type' => 'textarea'],
            ['group' => 'home', 'key' => 'stats_years', 'value' => '10+', 'type' => 'text'],
            ['group' => 'home', 'key' => 'stats_clients', 'value' => '500+', 'type' => 'text'],
            ['group' => 'home', 'key' => 'stats_projects', 'value' => '1000+', 'type' => 'text'],
            ['group' => 'home', 'key' => 'stats_satisfaction', 'value' => '99%', 'type' => 'text'],
            ['group' => 'home', 'key' => 'product_category_parent_id', 'value' => '0', 'type' => 'text'],
            ['group' => 'home', 'key' => 'news_category_parent_id', 'value' => '0', 'type' => 'text'],
            ['group' => 'seo', 'key' => 'title', 'value' => '企业官网', 'type' => 'text'],
            ['group' => 'seo', 'key' => 'keywords', 'value' => '', 'type' => 'textarea'],
            ['group' => 'seo', 'key' => 'description', 'value' => '', 'type' => 'textarea'],
            ['group' => 'seo', 'key' => 'icp', 'value' => '', 'type' => 'text'],
            ['group' => 'seo', 'key' => 'copyright', 'value' => 'Copyright © 2010-2026 企业名称 版权所有', 'type' => 'text'],
            // 产品配置（默认空，由管理员在后台选择分类）
            ['group' => 'product', 'key' => 'category_ids', 'value' => '', 'type' => 'json'],
            // 新闻配置（默认空，由管理员在后台选择分类）
            ['group' => 'news', 'key' => 'category_ids', 'value' => '', 'type' => 'json'],
        ];

        foreach ($settings as $setting) {
            if (!DB::table('app_cmspro_website_settings')
                ->where('group', $setting['group'])
                ->where('key', $setting['key'])
                ->exists()) {
                DB::table('app_cmspro_website_settings')->insert(array_merge($setting, [
                    'create_time' => now(),
                    'update_time' => now(),
                ]));
            }
        }
    }
}
