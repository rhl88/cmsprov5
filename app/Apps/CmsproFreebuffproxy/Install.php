<?php

namespace App\Apps\CmsproFreebuffproxy;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class Install
{
    public function install(): void
    {
        $this->runMigrations();
        $this->seedDefaultConfigs();
    }

    public function uninstall(): void
    {
        $this->rollbackMigrations();
        Cache::flush();
    }

    public function upgrade(string $fromVersion, string $toVersion): void
    {
        $this->runMigrations();
        $this->seedDefaultConfigs();
    }

    /**
     * 执行迁移文件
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
                    Log::error('Freebuffproxy 应用迁移执行失败', [
                        'app' => 'cmspro.freebuffproxy',
                        'file' => basename($file),
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        }
    }

    /**
     * 回滚迁移文件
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
                    Log::error('Freebuffproxy 应用迁移回滚失败', [
                        'app' => 'cmspro.freebuffproxy',
                        'file' => basename($file),
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        }
    }

    /**
     * 写入默认配置项（仅在不存在时创建，保留用户已设值）
     */
    protected function seedDefaultConfigs(): void
    {
        if (!DB::getSchemaBuilder()->hasTable('app_cmspro_freebuffproxy_settings')) {
            return;
        }

        $defaults = [
            'proxy_prefix'        => ['value' => config('apps.cmspro.freebuffproxy.proxy_prefix', 'v1'), 'description' => 'API 版本号（固定前缀无需修改）'],
            'proxy_api_key'       => ['value' => config('apps.cmspro.freebuffproxy.proxy_api_key', ''), 'description' => '代理 API 密钥（留空则不鉴权）'],
            'api_base'            => ['value' => config('apps.cmspro.freebuffproxy.api_base', 'https://www.codebuff.com'), 'description' => 'Freebuff 云端 API 基础地址'],
            'default_model'       => ['value' => config('apps.cmspro.freebuffproxy.default_model', 'deepseek/deepseek-v4-flash'), 'description' => '默认模型（客户端未指定时使用）'],
            'default_agent_id'    => ['value' => config('apps.cmspro.freebuffproxy.default_agent_id', 'base-chat'), 'description' => '默认 agentId（对话 run 使用）'],
            'user_agent'          => ['value' => config('apps.cmspro.freebuffproxy.user_agent', 'ai-sdk/openai-compatible/1.0/codebuff'), 'description' => '请求 user-agent'],
            'request_timeout'     => ['value' => config('apps.cmspro.freebuffproxy.request_timeout', 0), 'description' => '请求总超时（秒，0=无超时）'],
            'read_timeout'        => ['value' => config('apps.cmspro.freebuffproxy.read_timeout', 600), 'description' => '单次读取超时（秒）'],
            'connect_timeout'     => ['value' => config('apps.cmspro.freebuffproxy.connect_timeout', 10), 'description' => '连接超时（秒）'],
            'slot_rotate_hours'   => ['value' => config('apps.cmspro.freebuffproxy.slot_rotate_hours', 1), 'description' => '槽位轮换间隔（小时）'],
            'max_account_retries' => ['value' => config('apps.cmspro.freebuffproxy.max_account_retries', 3), 'description' => '账号切换最大重试次数'],
            'log_enabled'         => ['value' => config('apps.cmspro.freebuffproxy.log_enabled', true) ? '1' : '0', 'description' => '启用调用日志'],
            'debug_enabled'       => ['value' => config('apps.cmspro.freebuffproxy.debug_enabled', false) ? '1' : '0', 'description' => '启用调试日志'],
        ];

        $settingService = new Services\SettingService();

        foreach ($defaults as $code => $item) {
            if (DB::table('app_cmspro_freebuffproxy_settings')->where('code', $code)->exists()) {
                continue;
            }
            $settingService->set($code, $item['value'], $item['description']);
        }
    }
}
