<?php

namespace App\Apps\CmsproDeepseek2api;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class Install
{
    /**
     * 应用唯一 ID，用于清理残留配置
     */
    protected const APP_ID = 'cmspro.deepseek2api';

    /**
     * 应用配置项 code 前缀（含历史旧前缀）
     *
     * 历史版本框架生成的 code 不带 app_ 前缀，
     * 卸载时无法通过 app_id 匹配清理，会残留导致重装冲突。
     */
    protected const LEGACY_CONFIG_CODE_PATTERNS = [
        'app_cmspro_deepseek2api_%',
        'cmspro_deepseek2api%',
    ];

    /**
     * 历史遗留的 config_groups.code 候选
     *
     * 旧版框架未写入 app_id，且 code 命名不规范，
     * 卸载时 ConfigGroup::where('app_id', ...) 无法匹配。
     */
    protected const LEGACY_CONFIG_GROUP_CODES = [
        'cmspro_deepseek2api',
        'app_cmspro_deepseek2api_deepseek_settings',
    ];

    public function install(): void
    {
        // 防御性清理：移除旧版本残留的配置项/配置组，避免 code 唯一键冲突
        $this->purgeLegacyConfigs();

        $this->runMigrations();
    }

    public function uninstall(): void
    {
        // 应用层兜底清理：框架按 app_id 删除，但旧版数据 app_id 为 NULL 会漏删
        $this->purgeLegacyConfigs();

        $this->rollbackMigrations();
        Cache::flush();
    }

    public function upgrade(string $fromVersion, string $toVersion): void
    {
        $this->runMigrations();
    }

    /**
     * 清理本应用历史残留的 config_items 和 config_groups
     *
     * 触发场景：
     *  - 旧版框架生成的 config_groups.app_id 为 NULL，框架卸载逻辑无法匹配
     *  - 旧版 code 命名不规范（如 cmspro_deepseek2api），与新规范不兼容
     *
     * 实现：按 code 前缀和已知 code 列表清理，避免影响其他应用。
     */
    protected function purgeLegacyConfigs(): void
    {
        if (!Schema::hasTable('config_groups') || !Schema::hasTable('config_items')) {
            return;
        }

        try {
            // 通过已知 code 列表 + code 前缀 + app_id 三路匹配，收集所有 group id
            $groupIds = DB::table('config_groups')
                ->where(function ($q) {
                    foreach (self::LEGACY_CONFIG_GROUP_CODES as $code) {
                        $q->orWhere('code', $code);
                    }
                    foreach (self::LEGACY_CONFIG_CODE_PATTERNS as $pattern) {
                        $q->orWhere('code', 'like', $pattern);
                    }
                    $q->orWhere('app_id', self::APP_ID);
                })
                ->pluck('id');

            if ($groupIds->isNotEmpty()) {
                DB::table('config_items')->whereIn('group_id', $groupIds)->delete();
                DB::table('config_groups')->whereIn('id', $groupIds)->delete();
            }

            // 兜底：直接按 code 前缀清理 config_items（覆盖 group_id 链路断裂的情况）
            DB::table('config_items')
                ->where(function ($q) {
                    foreach (self::LEGACY_CONFIG_CODE_PATTERNS as $pattern) {
                        $q->orWhere('code', 'like', $pattern);
                    }
                })
                ->delete();
        } catch (\Throwable $e) {
            Log::warning('DeepSeek2API 历史配置清理失败', ['error' => $e->getMessage()]);
        }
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
                        'app' => 'deepseek2api',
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
                        'app' => 'deepseek2api',
                        'file' => basename($file),
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        }
    }
}
