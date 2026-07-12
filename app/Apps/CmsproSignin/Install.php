<?php

namespace App\Apps\CmsproSignin;

use App\Apps\Points\Models\PointsType;
use App\Apps\Points\Services\RuleService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class Install
{
    public function install(): void
    {
        $this->runMigrations();
        $this->seedDefaultRewards();
        $this->seedDefaultExtensions();
        $this->seedSlotMachineExtension();
        $this->seedDefaultSlots();
        $this->seedDefaultTreasures();
        $this->registerPointsRules();
        $this->updatePointsTypeIds();
        $this->registerSourceChannels();
    }

    public function uninstall(): void
    {
        $this->removePointsRules();
        $this->removeSourceChannels();
        $this->rollbackMigrations();
        Cache::flush();
    }

    public function upgrade(string $fromVersion, string $toVersion): void
    {
        $this->runMigrations();
        $this->seedSlotMachineExtension();
        $this->seedDefaultSlots();
        $this->registerPointsRules();
        $this->updatePointsTypeIds();
        $this->registerSourceChannels();
    }

    /**
     * 种子默认阶梯奖励（7天循环）
     */
    protected function seedDefaultRewards(): void
    {
        $rewards = [
            ['day' => 1, 'points' => 5, 'sort' => 1],
            ['day' => 2, 'points' => 5, 'sort' => 2],
            ['day' => 3, 'points' => 10, 'sort' => 3],
            ['day' => 4, 'points' => 5, 'sort' => 4],
            ['day' => 5, 'points' => 5, 'sort' => 5],
            ['day' => 6, 'points' => 10, 'sort' => 6],
            ['day' => 7, 'points' => 20, 'sort' => 7],
        ];

        foreach ($rewards as $reward) {
            if (DB::table('app_cmspro_signin_rewards')->where('day', $reward['day'])->exists()) {
                continue;
            }

            DB::table('app_cmspro_signin_rewards')->insert([
                'day' => $reward['day'],
                'points' => $reward['points'],
                'points_type_id' => 0,
                'sort' => $reward['sort'],
                'status' => 1,
                'create_time' => now(),
                'update_time' => now(),
            ]);
        }
    }

    /**
     * 种子默认拓展（随机宝箱）
     */
    protected function seedDefaultExtensions(): void
    {
        if (DB::table('app_cmspro_signin_extensions')->where('code', 'treasure_box')->exists()) {
            return;
        }

        DB::table('app_cmspro_signin_extensions')->insert([
            'code' => 'treasure_box',
            'name' => '随机宝箱',
            'description' => '签到后概率触发宝箱，获得随机积分奖励',
            'type' => 'builtin',
            'config' => json_encode(['trigger_probability' => 30]),
            'sort' => 1,
            'status' => 1,
            'create_time' => now(),
            'update_time' => now(),
        ]);
    }

    /**
     * 种子老虎机拓展
     */
    protected function seedSlotMachineExtension(): void
    {
        if (DB::table('app_cmspro_signin_extensions')->where('code', 'slot_machine')->exists()) {
            return;
        }

        DB::table('app_cmspro_signin_extensions')->insert([
            'code' => 'slot_machine',
            'name' => '幸运老虎机',
            'description' => '签到后概率触发老虎机，点击拉杆抽奖获得积分',
            'type' => 'builtin',
            'config' => json_encode(['trigger_probability' => 20]),
            'sort' => 2,
            'status' => 1,
            'create_time' => now(),
            'update_time' => now(),
        ]);
    }

    /**
     * 种子默认宝箱类型
     */
    protected function seedDefaultTreasures(): void
    {
        $treasures = [
            ['name' => '铜宝箱', 'min_points' => 1, 'max_points' => 5, 'probability' => 60.00, 'sort' => 1],
            ['name' => '银宝箱', 'min_points' => 6, 'max_points' => 15, 'probability' => 28.00, 'sort' => 2],
            ['name' => '金宝箱', 'min_points' => 16, 'max_points' => 50, 'probability' => 10.00, 'sort' => 3],
            ['name' => '钻石宝箱', 'min_points' => 51, 'max_points' => 100, 'probability' => 2.00, 'sort' => 4],
        ];

        foreach ($treasures as $treasure) {
            if (DB::table('app_cmspro_signin_treasures')->where('name', $treasure['name'])->exists()) {
                continue;
            }

            DB::table('app_cmspro_signin_treasures')->insert([
                'name' => $treasure['name'],
                'min_points' => $treasure['min_points'],
                'max_points' => $treasure['max_points'],
                'probability' => $treasure['probability'],
                'points_type_id' => 0,
                'sort' => $treasure['sort'],
                'status' => 1,
                'create_time' => now(),
                'update_time' => now(),
            ]);
        }
    }

    /**
     * 种子默认老虎机图案
     */
    protected function seedDefaultSlots(): void
    {
        $slots = [
            ['symbol' => 'cherry', 'name' => '樱桃', 'icon' => '🍒', 'three_match_min' => 5, 'three_match_max' => 10, 'two_match_points' => 2, 'weight' => 30, 'sort' => 1],
            ['symbol' => 'lemon', 'name' => '柠檬', 'icon' => '🍋', 'three_match_min' => 10, 'three_match_max' => 20, 'two_match_points' => 3, 'weight' => 25, 'sort' => 2],
            ['symbol' => 'orange', 'name' => '橙子', 'icon' => '🍊', 'three_match_min' => 20, 'three_match_max' => 40, 'two_match_points' => 5, 'weight' => 20, 'sort' => 3],
            ['symbol' => 'bell', 'name' => '铃铛', 'icon' => '🔔', 'three_match_min' => 40, 'three_match_max' => 80, 'two_match_points' => 8, 'weight' => 13, 'sort' => 4],
            ['symbol' => 'diamond', 'name' => '钻石', 'icon' => '💎', 'three_match_min' => 80, 'three_match_max' => 200, 'two_match_points' => 15, 'weight' => 8, 'sort' => 5],
            ['symbol' => 'seven', 'name' => '幸运7', 'icon' => '7️⃣', 'three_match_min' => 200, 'three_match_max' => 500, 'two_match_points' => 30, 'weight' => 4, 'sort' => 6],
        ];

        foreach ($slots as $slot) {
            if (DB::table('app_cmspro_signin_slots')->where('symbol', $slot['symbol'])->exists()) {
                continue;
            }

            DB::table('app_cmspro_signin_slots')->insert([
                'symbol' => $slot['symbol'],
                'name' => $slot['name'],
                'icon' => $slot['icon'],
                'three_match_min' => $slot['three_match_min'],
                'three_match_max' => $slot['three_match_max'],
                'two_match_points' => $slot['two_match_points'],
                'weight' => $slot['weight'],
                'points_type_id' => 0,
                'sort' => $slot['sort'],
                'status' => 1,
                'create_time' => now(),
                'update_time' => now(),
            ]);
        }
    }

    /**
     * 注册积分规则（当积分应用已安装时）
     */
    protected function registerPointsRules(): void
    {
        // 检查积分应用是否已安装并启用
        $pointsApp = DB::table('apps')->where('app_id', 'points')->where('status', 1)->exists();
        if (!$pointsApp) {
            return;
        }

        if (!class_exists(RuleService::class)) {
            return;
        }

        // 获取默认积分类型
        $defaultType = null;
        if (class_exists(PointsType::class)) {
            $defaultType = PointsType::where('code', 'default')->where('status', 1)->first();
        }

        if (!$defaultType) {
            return;
        }

        try {
            $ruleService = app(RuleService::class);
            $ruleService->registerRule(
                'cmspro.signin',
                '每日签到',
                $defaultType->id,
                0,
                [
                    'daily_limit' => 1,
                    'description' => '每日签到基础奖励（实际积分由阶梯奖励配置决定）',
                    'sort' => 100,
                ]
            );
        } catch (\Throwable $e) {
            Log::warning('签到插件注册积分规则失败', ['error' => $e->getMessage()]);
        }
    }

    /**
     * 移除签到应用注册的积分规则
     * 卸载时清理，避免残留无用规则
     */
    protected function removePointsRules(): void
    {
        if (!DB::getSchemaBuilder()->hasTable('app_points_rules')) {
            return;
        }

        try {
            DB::table('app_points_rules')->where('event', 'cmspro.signin')->delete();
        } catch (\Throwable $e) {
            Log::warning('签到插件移除积分规则失败', ['error' => $e->getMessage()]);
        }
    }

    /**
     * 注册签到应用的积分来源渠道
     */
    protected function registerSourceChannels(): void
    {
        $channels = [
            ['code' => 'cmspro.signin', 'name' => '每日签到', 'app_id' => 'cmspro.signin', 'description' => '每日签到基础积分'],
            ['code' => 'cmspro.signin.treasure', 'name' => '签到宝箱', 'app_id' => 'cmspro.signin', 'description' => '签到宝箱随机积分奖励'],
            ['code' => 'cmspro.signin.slot_machine', 'name' => '签到老虎机', 'app_id' => 'cmspro.signin', 'description' => '签到老虎机抽奖积分奖励'],
        ];

        if (DB::getSchemaBuilder()->hasTable('app_points_source_channels')) {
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
    }

    /**
     * 移除签到应用注册的来源渠道
     */
    protected function removeSourceChannels(): void
    {
        $codes = ['cmspro.signin', 'cmspro.signin.treasure', 'cmspro.signin.slot_machine'];

        if (DB::getSchemaBuilder()->hasTable('app_points_source_channels')) {
            DB::table('app_points_source_channels')->whereIn('code', $codes)->delete();
        }
    }

    /**
     * 更新奖励和宝箱的积分类型ID（当积分应用已安装时）
     * 种子数据默认 points_type_id=0，安装后需关联实际积分类型
     */
    protected function updatePointsTypeIds(): void
    {
        // 检查积分应用是否已安装并启用
        $pointsApp = DB::table('apps')->where('app_id', 'points')->where('status', 1)->exists();
        if (!$pointsApp) {
            return;
        }

        if (!class_exists(PointsType::class)) {
            return;
        }

        // 获取默认积分类型
        $defaultType = PointsType::where('code', 'default')->where('status', 1)->first();
        if (!$defaultType) {
            return;
        }

        $typeId = $defaultType->id;

        try {
            // 更新奖励配置中 points_type_id=0 的记录
            DB::table('app_cmspro_signin_rewards')
                ->where('points_type_id', 0)
                ->update(['points_type_id' => $typeId, 'update_time' => now()]);

            // 更新宝箱配置中 points_type_id=0 的记录
            DB::table('app_cmspro_signin_treasures')
                ->where('points_type_id', 0)
                ->update(['points_type_id' => $typeId, 'update_time' => now()]);

            // 更新老虎机图案配置中 points_type_id=0 的记录
            DB::table('app_cmspro_signin_slots')
                ->where('points_type_id', 0)
                ->update(['points_type_id' => $typeId, 'update_time' => now()]);
        } catch (\Throwable $e) {
            Log::warning('签到插件更新积分类型ID失败', ['error' => $e->getMessage()]);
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
                        'app' => 'cmspro.signin',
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
                        'app' => 'cmspro.signin',
                        'file' => basename($file),
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        }
    }
}
