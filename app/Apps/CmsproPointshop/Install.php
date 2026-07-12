<?php

namespace App\Apps\CmsproPointshop;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class Install
{
    public function install(): void
    {
        $this->runMigrations();
        $this->seedDefaultData();
        $this->registerSourceChannels();
    }

    public function uninstall(): void
    {
        $this->removeSourceChannels();
        $this->rollbackMigrations();
        Cache::flush();
    }

    public function upgrade(string $fromVersion, string $toVersion): void
    {
        $this->runMigrations();
        $this->registerSourceChannels();
    }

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
                    Log::error('应用迁移执行失败', [
                        'app' => 'cmspro.pointshop',
                        'file' => basename($file),
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        }
    }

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
                    Log::error('应用迁移回滚失败', [
                        'app' => 'cmspro.pointshop',
                        'file' => basename($file),
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        }
    }

    /**
     * 填充默认分类数据
     */
    protected function seedDefaultData(): void
    {
        $table = 'app_cmspro_pointshop_categories';

        // 已有数据则跳过
        if (DB::table($table)->count() > 0) {
            return;
        }

        $now = now()->format('Y-m-d H:i:s');
        $categories = [
            ['name' => '数码周边', 'icon' => 'fa fa-laptop', 'sort' => 0, 'status' => 1, 'create_time' => $now, 'update_time' => $now],
            ['name' => '生活用品', 'icon' => 'fa fa-coffee', 'sort' => 1, 'status' => 1, 'create_time' => $now, 'update_time' => $now],
            ['name' => '虚拟服务', 'icon' => 'fa fa-cloud', 'sort' => 2, 'status' => 1, 'create_time' => $now, 'update_time' => $now],
            ['name' => '会员权益', 'icon' => 'fa fa-diamond', 'sort' => 3, 'status' => 1, 'create_time' => $now, 'update_time' => $now],
        ];

        DB::table($table)->insert($categories);
    }

    /**
     * 注册积分商城的来源渠道（积分+财务）
     */
    protected function registerSourceChannels(): void
    {
        // 积分来源渠道
        $pointsChannels = [
            ['code' => 'cmspro.pointshop.exchange', 'name' => '积分商城兑换', 'app_id' => 'cmspro.pointshop', 'description' => '积分兑换商品扣减积分'],
            ['code' => 'cmspro.pointshop.refund', 'name' => '积分商城退回', 'app_id' => 'cmspro.pointshop', 'description' => '订单取消退回积分'],
        ];

        if (DB::getSchemaBuilder()->hasTable('app_points_source_channels')) {
            foreach ($pointsChannels as $channel) {
                if (!DB::table('app_points_source_channels')->where('code', $channel['code'])->exists()) {
                    DB::table('app_points_source_channels')->insert(array_merge($channel, [
                        'status' => 1,
                        'create_time' => now(),
                        'update_time' => now(),
                    ]));
                }
            }
        }

        // 资金来源渠道
        $financeChannels = [
            ['code' => 'cmspro.pointshop.purchase', 'name' => '积分商城购买', 'app_id' => 'cmspro.pointshop', 'description' => '积分商城购买扣减现金'],
            ['code' => 'cmspro.pointshop.refund', 'name' => '积分商城退回', 'app_id' => 'cmspro.pointshop', 'description' => '订单取消退回现金'],
        ];

        if (DB::getSchemaBuilder()->hasTable('app_finance_source_channels')) {
            foreach ($financeChannels as $channel) {
                if (!DB::table('app_finance_source_channels')->where('code', $channel['code'])->exists()) {
                    DB::table('app_finance_source_channels')->insert(array_merge($channel, [
                        'status' => 1,
                        'create_time' => now(),
                        'update_time' => now(),
                    ]));
                }
            }
        }
    }

    /**
     * 移除积分商城注册的来源渠道
     */
    protected function removeSourceChannels(): void
    {
        $pointsCodes = ['cmspro.pointshop.exchange', 'cmspro.pointshop.refund'];
        $financeCodes = ['cmspro.pointshop.purchase', 'cmspro.pointshop.refund'];

        if (DB::getSchemaBuilder()->hasTable('app_points_source_channels')) {
            DB::table('app_points_source_channels')->whereIn('code', $pointsCodes)->delete();
        }

        if (DB::getSchemaBuilder()->hasTable('app_finance_source_channels')) {
            DB::table('app_finance_source_channels')->whereIn('code', $financeCodes)->delete();
        }
    }
}
