<?php

namespace App\Apps\Points;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class Install
{
    public function install(): void
    {
        $this->runMigrations();
        $this->seedDefaultPointsType();
        $this->registerDefaultSourceChannels();
    }

    public function uninstall(): void
    {
        $this->rollbackMigrations();
        Cache::flush();
    }

    public function upgrade(string $fromVersion, string $toVersion): void
    {
        $this->runMigrations();
        $this->registerDefaultSourceChannels();
    }

    protected function seedDefaultPointsType(): void
    {
        $exists = DB::table('app_points_types')->where('code', 'default')->exists();
        if (!$exists) {
            DB::table('app_points_types')->insert([
                'name' => '默认积分',
                'code' => 'default',
                'unit' => '分',
                'sort' => 0,
                'status' => 1,
                'create_time' => now(),
                'update_time' => now(),
            ]);
        }
    }

    /**
     * 注册积分应用自身的默认来源渠道
     */
    protected function registerDefaultSourceChannels(): void
    {
        if (!DB::getSchemaBuilder()->hasTable('app_points_source_channels')) {
            return;
        }

        $channels = [
            ['code' => 'admin', 'name' => '后台操作', 'app_id' => 'points', 'description' => '后台管理员手动调整积分'],
            ['code' => 'system', 'name' => '系统操作', 'app_id' => 'points', 'description' => '系统自动操作'],
        ];

        foreach ($channels as $channel) {
            if (!DB::table('app_points_source_channels')->where('code', $channel['code'])->exists()) {
                DB::table('app_points_source_channels')->insert(array_merge($channel, [
                    'status' => 1,
                    'create_time' => now(),
                    'update_time' => now(),
                ]));
            }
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
                        'app' => 'points',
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
                        'app' => 'points',
                        'file' => basename($file),
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        }
    }
}
