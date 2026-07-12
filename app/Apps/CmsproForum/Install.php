<?php

namespace App\Apps\CmsproForum;

use App\Apps\CmsproForum\Models\Badge;
use App\Apps\CmsproForum\Models\Category;
use App\Apps\Points\Models\PointsType;
use App\Apps\Points\Models\PointsRule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class Install
{
    public function install(): void
    {
        $this->runMigrations();
        $this->createDefaultCategories();
        $this->createDefaultBadges();
        $this->registerPointsRules();
        $this->registerSourceChannels();
    }

    public function uninstall(): void
    {
        $this->removePointsRules();
        $this->removeSourceChannels();
        $this->rollbackMigrations();
    }

    public function upgrade(string $fromVersion, string $toVersion): void
    {
        $this->runMigrations();
        $this->registerPointsRules();
        $this->registerSourceChannels();
    }

    protected function createDefaultCategories(): void
    {
        if (Category::count() > 0) {
            return;
        }

        $categories = [
            ['parent_id' => 0, 'name' => '综合讨论', 'slug' => 'general', 'description' => '综合话题讨论区', 'icon' => 'fa fa-comments', 'sort' => 1, 'status' => 1],
            ['parent_id' => 0, 'name' => '技术交流', 'slug' => 'tech', 'description' => '技术问题与经验分享', 'icon' => 'fa fa-code', 'sort' => 2, 'status' => 1],
            ['parent_id' => 0, 'name' => '意见反馈', 'slug' => 'feedback', 'description' => '产品建议与问题反馈', 'icon' => 'fa fa-bullhorn', 'sort' => 3, 'status' => 1],
            ['parent_id' => 0, 'name' => '灌水乐园', 'slug' => 'offtopic', 'description' => '轻松闲聊，分享生活', 'icon' => 'fa fa-coffee', 'sort' => 4, 'status' => 1],
        ];

        foreach ($categories as $cat) {
            Category::create($cat);
        }
    }

    protected function createDefaultBadges(): void
    {
        if (Badge::count() > 0) {
            return;
        }

        $badges = [
            ['name' => '新手上路', 'description' => '注册成功', 'icon' => 'fa fa-seedling', 'type' => 'auto', 'condition' => 'register'],
            ['name' => '活跃会员', 'description' => '发帖数 >= 10', 'icon' => 'fa fa-fire', 'type' => 'auto', 'condition' => 'topic_count_10'],
            ['name' => '热心助人', 'description' => '回复被采纳 >= 5', 'icon' => 'fa fa-hand-holding-heart', 'type' => 'auto', 'condition' => 'best_reply_5'],
            ['name' => '人气之星', 'description' => '帖子获赞 >= 50', 'icon' => 'fa fa-star', 'type' => 'auto', 'condition' => 'like_count_50'],
            ['name' => '版块达人', 'description' => '单版块发帖 >= 20', 'icon' => 'fa fa-crown', 'type' => 'auto', 'condition' => 'category_topic_20'],
            ['name' => '精华作者', 'description' => '精华帖 >= 3', 'icon' => 'fa fa-diamond', 'type' => 'auto', 'condition' => 'essence_count_3'],
            ['name' => '论坛元老', 'description' => '注册天数 >= 365', 'icon' => 'fa fa-shield', 'type' => 'auto', 'condition' => 'register_days_365'],
        ];

        foreach ($badges as $badge) {
            Badge::create($badge);
        }
    }

    /**
     * 注册论坛积分规则到积分应用
     * 仅在积分应用已安装时执行
     */
    protected function registerPointsRules(): void
    {
        // 检查积分应用是否已安装
        $pointsApp = DB::table('apps')->where('app_id', 'points')->where('status', 1)->exists();
        if (!$pointsApp) {
            return;
        }

        // 检查积分规则表是否存在
        if (!DB::getSchemaBuilder()->hasTable('app_points_rules')) {
            return;
        }

        // 迁移旧事件代码到新格式（topic.create → cmspro.forum.topic.create）
        $this->migrateOldEventCodes();

        // 获取默认积分类型
        $defaultType = PointsType::where('code', 'default')->where('status', 1)->first();
        if (!$defaultType) {
            return;
        }

        $rules = [
            ['name' => '发帖奖励', 'event' => 'cmspro.forum.topic.create', 'amount' => 5, 'daily_limit' => 10, 'description' => '发布帖子获得积分'],
            ['name' => '删帖扣分', 'event' => 'cmspro.forum.topic.delete', 'amount' => -10, 'daily_limit' => 0, 'description' => '删除帖子扣除积分'],
            ['name' => '回帖奖励', 'event' => 'cmspro.forum.reply.create', 'amount' => 2, 'daily_limit' => 20, 'description' => '回复帖子获得积分'],
            ['name' => '加精奖励', 'event' => 'cmspro.forum.topic.essence', 'amount' => 20, 'daily_limit' => 0, 'description' => '帖子被加精获得积分'],
        ];

        foreach ($rules as $rule) {
            if (PointsRule::where('event', $rule['event'])->exists()) {
                continue;
            }

            PointsRule::create([
                'name' => $rule['name'],
                'event' => $rule['event'],
                'points_type_id' => $defaultType->id,
                'amount' => $rule['amount'],
                'daily_limit' => $rule['daily_limit'],
                'interval_seconds' => 0,
                'description' => $rule['description'],
                'sort' => 0,
                'status' => 1,
            ]);
        }
    }

    /**
     * 迁移旧事件代码到新格式
     * 旧格式：topic.create → 新格式：cmspro.forum.topic.create
     * 同时更新积分流水中对应的 source 值
     */
    protected function migrateOldEventCodes(): void
    {
        $mapping = [
            'topic.create'     => 'cmspro.forum.topic.create',
            'topic.delete'     => 'cmspro.forum.topic.delete',
            'reply.create'     => 'cmspro.forum.reply.create',
            'topic.essence'    => 'cmspro.forum.topic.essence',
        ];

        foreach ($mapping as $oldEvent => $newEvent) {
            $rule = PointsRule::where('event', $oldEvent)->first();
            if (!$rule) {
                continue;
            }

            // 新事件代码已存在则直接删除旧规则
            if (PointsRule::where('event', $newEvent)->exists()) {
                $rule->delete();
                continue;
            }

            // 将旧事件代码更新为新格式
            $rule->update(['event' => $newEvent]);

            // 同步更新积分流水中对应的 source 值
            if (DB::getSchemaBuilder()->hasTable('app_points_transactions')) {
                // 旧格式：points_rule.topic.create → 新格式：cmspro.forum.topic.create
                DB::table('app_points_transactions')
                    ->where('source', 'points_rule.' . $oldEvent)
                    ->update(['source' => $newEvent]);
                // 兼容直接使用事件代码作为 source 的情况
                DB::table('app_points_transactions')
                    ->where('source', $oldEvent)
                    ->update(['source' => $newEvent]);
            }
        }
    }

    /**
     * 移除论坛注册的积分规则
     * 卸载时清理，避免残留无用规则
     */
    protected function removePointsRules(): void
    {
        if (!DB::getSchemaBuilder()->hasTable('app_points_rules')) {
            return;
        }

        $forumEvents = ['cmspro.forum.topic.create', 'cmspro.forum.topic.delete', 'cmspro.forum.reply.create', 'cmspro.forum.topic.essence'];
        PointsRule::whereIn('event', $forumEvents)->delete();
    }

    /**
     * 注册论坛的积分来源渠道
     */
    protected function registerSourceChannels(): void
    {
        $channels = [
            ['code' => 'cmspro.forum.topic.create', 'name' => '发帖奖励', 'app_id' => 'cmspro.forum', 'description' => '发布帖子获得积分'],
            ['code' => 'cmspro.forum.topic.delete', 'name' => '删帖扣分', 'app_id' => 'cmspro.forum', 'description' => '删除帖子扣除积分'],
            ['code' => 'cmspro.forum.reply.create', 'name' => '回帖奖励', 'app_id' => 'cmspro.forum', 'description' => '回复帖子获得积分'],
            ['code' => 'cmspro.forum.topic.essence', 'name' => '加精奖励', 'app_id' => 'cmspro.forum', 'description' => '帖子被加精获得积分'],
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
     * 移除论坛注册的来源渠道
     */
    protected function removeSourceChannels(): void
    {
        $codes = ['cmspro.forum.topic.create', 'cmspro.forum.topic.delete', 'cmspro.forum.reply.create', 'cmspro.forum.topic.essence'];

        if (DB::getSchemaBuilder()->hasTable('app_points_source_channels')) {
            DB::table('app_points_source_channels')->whereIn('code', $codes)->delete();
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
                    Log::error('论坛应用迁移执行失败', [
                        'app' => 'cmspro.forum',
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
                    Log::error('论坛应用迁移回滚失败', [
                        'app' => 'cmspro.forum',
                        'file' => basename($file),
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        }
    }
}
