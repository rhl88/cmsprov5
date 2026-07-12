<?php

namespace App\Apps\Payclient;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class Install
{
    public function install(): void
    {
        $this->runMigrations();
        $this->initDefaultConfig();
        $this->registerSourceChannels();
    }

    public function uninstall(): void
    {
        $this->removeSourceChannels();
        $this->rollbackMigrations();

        Cache::forget('payclient_config');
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
                        'app' => 'payclient',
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
                        'app' => 'payclient',
                        'file' => basename($file),
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        }
    }

    protected function initDefaultConfig(): void
    {
        $defaults = [
            ['config_key' => 'server_url', 'config_value' => config('apps.payclient.server_url', 'https://v5.cmspro.cn'), 'status' => 1],
            ['config_key' => 'app_id', 'config_value' => '', 'status' => 1],
            ['config_key' => 'app_secret', 'config_value' => '', 'status' => 1],
            ['config_key' => 'apply_key', 'config_value' => '', 'status' => 1],
            ['config_key' => 'apply_secret', 'config_value' => '', 'status' => 1],
        ];

        foreach ($defaults as $item) {
            if (!DB::table('app_payclient_config')->where('config_key', $item['config_key'])->exists()) {
                DB::table('app_payclient_config')->insert(array_merge($item, [
                    'create_time' => now(),
                    'update_time' => now(),
                ]));
            }
        }
    }

    /**
     * 注册聚合支付的财务来源渠道
     */
    protected function registerSourceChannels(): void
    {
        $channels = [
            ['code' => 'payclient.recharge', 'name' => '支付充值', 'app_id' => 'payclient', 'description' => '聚合支付充值到资金账户'],
        ];

        if (DB::getSchemaBuilder()->hasTable('app_finance_source_channels')) {
            foreach ($channels as $channel) {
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
     * 移除聚合支付注册的来源渠道
     */
    protected function removeSourceChannels(): void
    {
        $codes = ['payclient.recharge'];

        if (DB::getSchemaBuilder()->hasTable('app_finance_source_channels')) {
            DB::table('app_finance_source_channels')->whereIn('code', $codes)->delete();
        }
    }
}
