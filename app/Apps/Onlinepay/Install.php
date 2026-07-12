<?php

namespace App\Apps\Onlinepay;

use App\Models\ConfigItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class Install
{
    public function install(): void
    {
        $this->runMigrations();
        $this->fillDefaultUrls();
        $this->registerSourceChannels();
    }

    public function uninstall(): void
    {
        $this->removeSourceChannels();
        $this->rollbackMigrations();
    }

    public function upgrade(string $fromVersion, string $toVersion): void
    {
        $this->runMigrations();
        $this->fillDefaultUrls();
        $this->registerSourceChannels();
    }

    protected function runMigrations(): void
    {
        $migrationsPath = __DIR__.'/Migrations';
        $migrationFiles = glob($migrationsPath.'/*.php');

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
                    Log::error('Onlinepay迁移执行失败', [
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
                    Log::error('Onlinepay迁移回滚失败', [
                        'file' => basename($file),
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        }
    }

    protected function fillDefaultUrls(): void
    {
        $domain = config('app.url');
        if (! $domain) {
            return;
        }

        $domain = rtrim($domain, '/');

        $urlDefaults = [
            'app_onlinepay_wechat_notify_url' => $domain.'/api/onlinepay/v1/notify/wechat',
            'app_onlinepay_alipay_notify_url' => $domain.'/api/onlinepay/v1/notify/alipay',
            'app_onlinepay_alipay_return_url' => $domain.'/user/onlinepay/orders',
            'app_onlinepay_qqpay_notify_url' => $domain.'/api/onlinepay/v1/notify/qqpay',
            'app_onlinepay_unionpay_notify_url' => $domain.'/api/onlinepay/v1/notify/unionpay',
            'app_onlinepay_unionpay_front_url' => $domain.'/user/onlinepay/orders',
        ];

        foreach ($urlDefaults as $code => $url) {
            ConfigItem::where('code', $code)->where('value', '')->update(['value' => $url]);
        }
    }

    /**
     * 注册在线支付的财务来源渠道
     */
    protected function registerSourceChannels(): void
    {
        $channels = [
            ['code' => 'onlinepay.recharge', 'name' => '在线充值', 'app_id' => 'onlinepay', 'description' => '在线支付充值到资金账户'],
            ['code' => 'onlinepay.refund', 'name' => '在线退款', 'app_id' => 'onlinepay', 'description' => '在线支付退款扣减资金'],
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
     * 移除在线支付注册的来源渠道
     */
    protected function removeSourceChannels(): void
    {
        $codes = ['onlinepay.recharge', 'onlinepay.refund'];

        if (DB::getSchemaBuilder()->hasTable('app_finance_source_channels')) {
            DB::table('app_finance_source_channels')->whereIn('code', $codes)->delete();
        }
    }
}
