<?php

namespace App\Apps\CmsproDiandian;

use App\Apps\CmsproDiandian\Models\GameConfig;
use App\Apps\CmsproDiandian\Models\LevelConfig;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class Install
{
    public function install(): void
    {
        $this->runMigrations();
        $this->seedLevels();
        $this->seedConfigs();
        $this->seedAnnouncement();
    }

    public function uninstall(): void
    {
        $this->rollbackMigrations();
    }

    public function upgrade(string $fromVersion, string $toVersion): void
    {
        $this->runMigrations();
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
                    Log::error('点点星球应用迁移执行失败', [
                        'app' => 'cmspro.diandian',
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
                    Log::error('点点星球应用迁移回滚失败', [
                        'app' => 'cmspro.diandian',
                        'file' => basename($file),
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        }
    }

    protected function seedLevels(): void
    {
        if (LevelConfig::count() > 0) {
            return;
        }

        $levels = [
            ['level_id' => 1, 'name' => '尘埃', 'scale' => 0.6, 'score' => 1, 'output' => 1, 'jump_prob' => 0, 'color' => '#999999'],
            ['level_id' => 2, 'name' => '碎石', 'scale' => 0.7, 'score' => 2, 'output' => 2, 'jump_prob' => 0, 'color' => '#8B7355'],
            ['level_id' => 3, 'name' => '陨石', 'scale' => 0.8, 'score' => 4, 'output' => 4, 'jump_prob' => 0.05, 'color' => '#A0522D'],
            ['level_id' => 4, 'name' => '小行星', 'scale' => 0.9, 'score' => 8, 'output' => 8, 'jump_prob' => 0.05, 'color' => '#CD853F'],
            ['level_id' => 5, 'name' => '岩石星', 'scale' => 1.0, 'score' => 16, 'output' => 16, 'jump_prob' => 0.08, 'color' => '#D2691E'],
            ['level_id' => 6, 'name' => '冰晶星', 'scale' => 1.1, 'score' => 32, 'output' => 32, 'jump_prob' => 0.08, 'color' => '#87CEEB'],
            ['level_id' => 7, 'name' => '铁星', 'scale' => 1.2, 'score' => 64, 'output' => 64, 'jump_prob' => 0.1, 'color' => '#808080'],
            ['level_id' => 8, 'name' => '铜星', 'scale' => 1.3, 'score' => 128, 'output' => 128, 'jump_prob' => 0.1, 'color' => '#B87333'],
            ['level_id' => 9, 'name' => '银星', 'scale' => 1.4, 'score' => 256, 'output' => 256, 'jump_prob' => 0.12, 'color' => '#C0C0C0'],
            ['level_id' => 10, 'name' => '金星', 'scale' => 1.5, 'score' => 512, 'output' => 512, 'jump_prob' => 0.12, 'color' => '#FFD700'],
            ['level_id' => 11, 'name' => '红矮星', 'scale' => 1.6, 'score' => 1024, 'output' => 1024, 'jump_prob' => 0.15, 'color' => '#FF6347'],
            ['level_id' => 12, 'name' => '橙矮星', 'scale' => 1.7, 'score' => 2048, 'output' => 2048, 'jump_prob' => 0.15, 'color' => '#FFA500'],
            ['level_id' => 13, 'name' => '黄矮星', 'scale' => 1.8, 'score' => 4096, 'output' => 4096, 'jump_prob' => 0.18, 'color' => '#FFD700'],
            ['level_id' => 14, 'name' => '白矮星', 'scale' => 1.9, 'score' => 8192, 'output' => 8192, 'jump_prob' => 0.18, 'color' => '#F5F5F5'],
            ['level_id' => 15, 'name' => '红巨星', 'scale' => 2.0, 'score' => 16384, 'output' => 16384, 'jump_prob' => 0.2, 'color' => '#FF4500'],
            ['level_id' => 16, 'name' => '蓝巨星', 'scale' => 2.1, 'score' => 32768, 'output' => 32768, 'jump_prob' => 0.2, 'color' => '#4169E1'],
            ['level_id' => 17, 'name' => '超巨星', 'scale' => 2.2, 'score' => 65536, 'output' => 65536, 'jump_prob' => 0.22, 'color' => '#9400D3'],
            ['level_id' => 18, 'name' => '脉冲星', 'scale' => 2.3, 'score' => 131072, 'output' => 131072, 'jump_prob' => 0.22, 'color' => '#00CED1'],
            ['level_id' => 19, 'name' => '中子星', 'scale' => 2.4, 'score' => 262144, 'output' => 262144, 'jump_prob' => 0.25, 'color' => '#DC143C'],
            ['level_id' => 20, 'name' => '磁星', 'scale' => 2.5, 'score' => 524288, 'output' => 524288, 'jump_prob' => 0.25, 'color' => '#FF1493'],
            ['level_id' => 21, 'name' => '类星体', 'scale' => 2.6, 'score' => 1048576, 'output' => 1048576, 'jump_prob' => 0.28, 'color' => '#7B68EE'],
            ['level_id' => 22, 'name' => '星云', 'scale' => 2.7, 'score' => 2097152, 'output' => 2097152, 'jump_prob' => 0.28, 'color' => '#BA55D3'],
            ['level_id' => 23, 'name' => '暗星云', 'scale' => 2.8, 'score' => 4194304, 'output' => 4194304, 'jump_prob' => 0.3, 'color' => '#4B0082'],
            ['level_id' => 24, 'name' => '星团', 'scale' => 2.9, 'score' => 8388608, 'output' => 8388608, 'jump_prob' => 0.3, 'color' => '#FF69B4'],
            ['level_id' => 25, 'name' => '星系', 'scale' => 3.0, 'score' => 16777216, 'output' => 16777216, 'jump_prob' => 0.33, 'color' => '#1E90FF'],
            ['level_id' => 26, 'name' => '星系团', 'scale' => 3.1, 'score' => 33554432, 'output' => 33554432, 'jump_prob' => 0.33, 'color' => '#32CD32'],
            ['level_id' => 27, 'name' => '超星系团', 'scale' => 3.2, 'score' => 67108864, 'output' => 67108864, 'jump_prob' => 0.35, 'color' => '#FF8C00'],
            ['level_id' => 28, 'name' => '宇宙网', 'scale' => 3.3, 'score' => 134217728, 'output' => 134217728, 'jump_prob' => 0.35, 'color' => '#8A2BE2'],
            ['level_id' => 29, 'name' => '多重宇宙', 'scale' => 3.4, 'score' => 268435456, 'output' => 268435456, 'jump_prob' => 0.38, 'color' => '#FF00FF'],
            ['level_id' => 30, 'name' => '创世神星', 'scale' => 3.5, 'score' => 536870912, 'output' => 536870912, 'jump_prob' => 0.4, 'color' => '#FFD700'],
        ];

        foreach ($levels as $level) {
            LevelConfig::create($level);
        }
    }

    protected function seedConfigs(): void
    {
        $configs = [
            'star_dust' => [
                'recovery_speed' => 1,
                'recovery_interval' => 500,
                'max_star_dust' => 9999,
            ],
            'auto_star' => [
                'interval' => 1000,
                'min_star_dust' => 10,
            ],
            'random_mechanism' => [
                'flash_star_prob' => 5,
                'luck_time_enabled' => true,
                'luck_time_start' => '20:00',
                'luck_time_end' => '22:00',
                'luck_time_multiplier' => 2,
            ],
            'sync_interval' => [
                'seconds' => 60,
            ],
            'share_settings' => [
                'share_star_amount' => 10,
                'daily_share_limit' => 5,
                'invitee_star_amount' => 20,
                'sharer_reward_amount' => 15,
            ],
            'stars_expire_days' => [
                'days' => 30,
            ],
            'exchange_config' => [
                'enabled' => false,
                'exchange_rate' => 100,
                'ad_id_h5' => '',
                'ad_id_wechat' => '',
                'ad_id_app' => '',
            ],
            'get_star_config' => [
                'enabled' => false,
                'star_amount' => 50,
                'ad_id_h5' => '',
                'ad_id_wechat' => '',
                'ad_id_app' => '',
            ],
        ];

        foreach ($configs as $key => $value) {
            if (GameConfig::findByKey($key)) {
                continue;
            }
            GameConfig::setValue($key, $value);
        }
    }

    protected function seedAnnouncement(): void
    {
        if (GameConfig::findByKey('announcement')) {
            return;
        }

        GameConfig::setValue('announcement', [
            'content' => '欢迎来到点点星球！收集星尘，升级你的星球，探索宇宙的奥秘！',
        ]);
    }
}
