<?php

namespace App\Apps\CmsproPetgarden;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class Install
{
    public function install(): void
    {
        $this->runMigrations();
        $this->seedInitialData();
    }

    public function uninstall(): void
    {
        $this->rollbackMigrations();
        Cache::flush();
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
                    Log::error('应用迁移执行失败', [
                        'app' => 'petgarden',
                        'file' => basename($file),
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        }
    }

    protected function seedInitialData(): void
    {
        $now = now()->format('Y-m-d H:i:s');

        // 初始化年级（1-6年级）
        if (DB::table('app_cmspro_petgarden_grades')->count() === 0) {
            $grades = [];
            foreach (['一年级', '二年级', '三年级', '四年级', '五年级', '六年级'] as $i => $name) {
                $grades[] = [
                    'name' => $name,
                    'sort' => $i,
                    'status' => 1,
                    'create_time' => $now,
                    'update_time' => $now,
                ];
            }
            DB::table('app_cmspro_petgarden_grades')->insert($grades);
        }

        // 初始化宠物类型（来源于旧版数据）
        if (DB::table('app_cmspro_petgarden_pet_types')->count() === 0) {
            $petTypes = [
                ['name' => '小鸡', 'default_image' => '/apps/cmspro.petgarden/pets/chick/default.png', 'default_level' => 1, 'default_experience' => 0, 'default_hunger' => 80, 'default_happiness' => 80],
                ['name' => '田园犬', 'default_image' => '/apps/cmspro.petgarden/pets/dog/default.png', 'default_level' => 1, 'default_experience' => 0, 'default_hunger' => 80, 'default_happiness' => 80],
                ['name' => '小猫', 'default_image' => '/apps/cmspro.petgarden/pets/cat/default.png', 'default_level' => 1, 'default_experience' => 0, 'default_hunger' => 80, 'default_happiness' => 80],
                ['name' => '小兔', 'default_image' => '/apps/cmspro.petgarden/pets/rabbit/default.png', 'default_level' => 1, 'default_experience' => 0, 'default_hunger' => 80, 'default_happiness' => 80],
                ['name' => '仓鼠', 'default_image' => '/apps/cmspro.petgarden/pets/hamster/default.png', 'default_level' => 1, 'default_experience' => 0, 'default_hunger' => 80, 'default_happiness' => 80],
                ['name' => '小粉猪', 'default_image' => '/apps/cmspro.petgarden/pets/pig/default.png', 'default_level' => 1, 'default_experience' => 0, 'default_hunger' => 80, 'default_happiness' => 80],
                ['name' => '小金鱼', 'default_image' => '/apps/cmspro.petgarden/pets/fish/default.png', 'default_level' => 1, 'default_experience' => 0, 'default_hunger' => 80, 'default_happiness' => 80],
                ['name' => '鹦鹉', 'default_image' => '/apps/cmspro.petgarden/pets/parrot/default.png', 'default_level' => 1, 'default_experience' => 0, 'default_hunger' => 80, 'default_happiness' => 80],
            ];
            foreach ($petTypes as &$type) {
                $type['status'] = 1;
                $type['create_time'] = $now;
                $type['update_time'] = $now;
            }
            unset($type);
            DB::table('app_cmspro_petgarden_pet_types')->insert($petTypes);
        }

        // 初始化宠物等级配置（1-10级，每级10经验值）
        if (DB::table('app_cmspro_petgarden_pet_levels')->count() === 0) {
            $levels = [];
            for ($level = 1; $level <= 10; $level++) {
                $levels[] = [
                    'level' => $level,
                    'min_exp' => ($level - 1) * 10 + ($level === 1 ? 0 : 1),
                    'max_exp' => $level * 10,
                    'create_time' => $now,
                    'update_time' => $now,
                ];
            }
            DB::table('app_cmspro_petgarden_pet_levels')->insert($levels);
        }

        // 初始化积分规则（来源于旧版数据，分为学校和家庭两个范围）
        if (DB::table('app_cmspro_petgarden_points_rules')->count() === 0) {
            $rules = [
                // 学校范围 - 增加积分
                ['name' => '上课积极发言', 'type' => 'add', 'points' => 5, 'experience' => 1, 'happiness' => 1, 'description' => '上课时积极参与发言。', 'scope' => 'school'],
                ['name' => '完成作业', 'type' => 'add', 'points' => 10, 'experience' => 2, 'happiness' => 2, 'description' => '完成每日作业！', 'scope' => 'school'],
                ['name' => '帮助同学', 'type' => 'add', 'points' => 10, 'experience' => 2, 'happiness' => 2, 'description' => '帮助同学。', 'scope' => 'school'],
                ['name' => '考试优秀', 'type' => 'add', 'points' => 20, 'experience' => 10, 'happiness' => 10, 'description' => '考试得到优秀成绩！', 'scope' => 'school'],
                ['name' => '课桌清洁', 'type' => 'add', 'points' => 2, 'experience' => 0, 'happiness' => 2, 'description' => '保持课桌整齐清洁！', 'scope' => 'school'],
                // 学校范围 - 扣除积分
                ['name' => '迟到/早退', 'type' => 'reduce', 'points' => 5, 'experience' => 1, 'happiness' => 1, 'description' => '上课迟到或者早退！', 'scope' => 'school'],
                ['name' => '未完成作业', 'type' => 'reduce', 'points' => 10, 'experience' => 2, 'happiness' => 10, 'description' => '布置的作业没有完成！', 'scope' => 'school'],
                ['name' => '违反纪律', 'type' => 'reduce', 'points' => 10, 'experience' => 2, 'happiness' => 2, 'description' => '违反课堂纪律！', 'scope' => 'school'],
                ['name' => '损坏公物', 'type' => 'reduce', 'points' => 10, 'experience' => 2, 'happiness' => 10, 'description' => '损坏公共财物！', 'scope' => 'school'],
                ['name' => '乱扔垃圾', 'type' => 'reduce', 'points' => 2, 'experience' => 2, 'happiness' => 2, 'description' => '乱扔垃圾', 'scope' => 'school'],
                // 家庭范围
                ['name' => '每日打卡', 'type' => 'add', 'points' => 1, 'experience' => 1, 'happiness' => 10, 'description' => '每日点名打卡', 'scope' => 'family'],
            ];
            foreach ($rules as &$rule) {
                $rule['creator_id'] = null;
                $rule['status'] = 1;
                $rule['create_time'] = $now;
                $rule['update_time'] = $now;
            }
            unset($rule);
            DB::table('app_cmspro_petgarden_points_rules')->insert($rules);
        }

        // 初始化宠物设置（来源于旧版数据）
        if (DB::table('app_cmspro_petgarden_pet_settings')->count() === 0) {
            $settings = [
                [
                    'setting_type' => 'hunger',
                    'setting_value' => json_encode([
                        'play' => ['max' => 2, 'min' => 1, 'probability' => 8],
                        'states' => ['full' => 90, 'normal' => 10, 'satisfied' => 70],
                        'daily_consumption' => 10,
                        'hunger_consumption_per_hour' => 1,
                    ]),
                    'create_time' => $now,
                    'update_time' => $now,
                ],
                [
                    'setting_type' => 'mood',
                    'setting_value' => json_encode([
                        'play' => ['max' => 2, 'min' => 1, 'probability' => 35],
                        'states' => ['happy' => 70, 'normal' => 10],
                        'mood_consumption_per_hour' => 1,
                    ]),
                    'create_time' => $now,
                    'update_time' => $now,
                ],
                [
                    'setting_type' => 'rest',
                    'setting_value' => json_encode([
                        'time_periods' => [
                            ['start_time' => '20:00', 'end_time' => '06:00'],
                            ['start_time' => '12:00', 'end_time' => '14:00'],
                        ],
                    ]),
                    'create_time' => $now,
                    'update_time' => $now,
                ],
            ];
            DB::table('app_cmspro_petgarden_pet_settings')->insert($settings);
        }

        // 初始化宠物状态图片（8种宠物类型 × 10个等级 × 10种状态）
        if (DB::table('app_cmspro_petgarden_pet_status_images')->count() === 0) {
            $petTypeDirs = [
                1 => 'chick',
                2 => 'dog',
                3 => 'cat',
                4 => 'rabbit',
                5 => 'hamster',
                6 => 'pig',
                7 => 'fish',
                8 => 'parrot',
            ];
            $statusMap = [
                'normal' => '正常',
                'hungry' => '饥饿',
                'full' => '吃撑',
                'happy' => '开心',
                'sad' => '沮丧',
                'playing' => '玩耍',
                'dazed' => '发呆',
                'studying' => '学习',
                'working' => '劳动',
                'sleeping' => '睡觉',
            ];
            $images = [];
            foreach ($petTypeDirs as $typeId => $dir) {
                for ($level = 1; $level <= 10; $level++) {
                    foreach ($statusMap as $statusKey => $statusName) {
                        $images[] = [
                            'pet_type_id' => $typeId,
                            'status' => $statusKey,
                            'level' => $level,
                            'image_url' => "/apps/cmspro.petgarden/pets/{$dir}/status/{$level}/{$statusName}.png",
                            'create_time' => $now,
                            'update_time' => $now,
                        ];
                    }
                }
            }
            // 分批插入，避免单次数据量过大
            foreach (array_chunk($images, 200) as $chunk) {
                DB::table('app_cmspro_petgarden_pet_status_images')->insert($chunk);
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
                        'app' => 'petgarden',
                        'file' => basename($file),
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        }
    }
}
