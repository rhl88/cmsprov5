<?php

namespace Tests\Unit\CmsproRabbitmath;

use App\Apps\CmsproRabbitmath\Models\GameUser;
use App\Models\ConfigItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * 小兔口算成长记 - 测试基类
 * 手动创建应用表结构，兼容 SQLite 内存数据库
 * 覆盖 v2.2.0 全部表结构与配置项（含签到/碎片/4状态电子宠物）
 */
abstract class RabbitmathTestCase extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->createAllTables();
        // 加载应用辅助函数（rabbitmath_config / rabbitmath_url 等）
        $helpersPath = base_path('app/Apps/CmsproRabbitmath/helpers.php');
        if (file_exists($helpersPath) && !function_exists('rabbitmath_config')) {
            require_once $helpersPath;
        }
    }

    protected function tearDown(): void
    {
        $this->cleanRabbitmathData();
        parent::tearDown();
    }

    /**
     * 创建所有需要的表
     */
    protected function createAllTables(): void
    {
        $this->createSystemTables();
        $this->createRabbitmathTables();
    }

    /**
     * 创建系统核心表（config_groups, config_items）
     */
    protected function createSystemTables(): void
    {
        if (!Schema::hasTable('config_groups')) {
            Schema::create('config_groups', function ($table) {
                $table->unsignedBigInteger('id', true);
                $table->string('name', 50);
                $table->string('code', 50)->unique();
                $table->string('app_id', 50)->nullable();
                $table->unsignedInteger('sort')->default(0);
                $table->unsignedTinyInteger('status')->default(1);
                $table->timestamp('create_time')->nullable();
                $table->timestamp('update_time')->nullable();
            });
        }

        if (!Schema::hasTable('config_items')) {
            Schema::create('config_items', function ($table) {
                $table->unsignedBigInteger('id', true);
                $table->unsignedBigInteger('group_id');
                $table->string('name', 100);
                $table->string('code', 100);
                $table->text('value')->nullable();
                $table->string('type', 20)->default('text');
                $table->text('options')->nullable();
                $table->string('tips', 255)->nullable();
                $table->unsignedInteger('sort')->default(0);
                $table->unsignedTinyInteger('status')->default(1);
                $table->timestamp('create_time')->nullable();
                $table->timestamp('update_time')->nullable();
                $table->unique(['group_id', 'code']);
            });
        }
    }

    /**
     * 创建小兔口算应用表（v2.2.0 完整结构）
     */
    protected function createRabbitmathTables(): void
    {
        // 游戏用户进度主表（含 v2.2.0 全部新字段）
        if (!Schema::hasTable('app_cmspro_rabbitmath_users')) {
            Schema::create('app_cmspro_rabbitmath_users', function ($table) {
                $table->unsignedBigInteger('id', true);
                $table->unsignedBigInteger('user_id');
                $table->unsignedBigInteger('pet_id')->nullable();
                $table->string('rabbit_name', 30)->nullable();
                $table->unsignedTinyInteger('current_stage')->default(1);
                $table->unsignedInteger('current_weight')->default(200);
                $table->unsignedTinyInteger('current_bank_level')->default(1);
                $table->unsignedTinyInteger('max_bank_level')->default(1);
                $table->unsignedTinyInteger('current_mul_level')->default(1);
                $table->unsignedTinyInteger('max_mul_level')->default(1);
                $table->json('bank_level_records')->nullable();
                $table->unsignedTinyInteger('current_time_limit')->default(10);
                $table->unsignedTinyInteger('mul_time_limit')->default(10);
                $table->unsignedInteger('consecutive_pass_rounds')->default(0);
                $table->unsignedInteger('mul_consecutive_pass_rounds')->default(0);
                $table->unsignedInteger('stage_pass_rounds')->default(0);
                $table->unsignedInteger('food_carrot')->default(0);
                $table->unsignedInteger('food_carrot_fragments')->default(0);
                $table->unsignedInteger('food_milk')->default(0);
                $table->unsignedInteger('food_milk_fragments')->default(0);
                $table->unsignedTinyInteger('today_remedy_count')->default(0);
                $table->unsignedInteger('stuck_days')->default(0);
                $table->unsignedInteger('mul_stuck_days')->default(0);
                $table->unsignedTinyInteger('is_checked_today')->default(0);
                $table->unsignedInteger('consecutive_check_days')->default(0);
                $table->date('last_active_date')->nullable();
                $table->timestamp('stage_started_at')->nullable();
                $table->unsignedTinyInteger('status')->default(1);
                // 子系统B：4状态电子宠物
                $table->unsignedTinyInteger('hunger')->default(100);
                $table->unsignedTinyInteger('mood')->default(100);
                $table->unsignedTinyInteger('cleanliness')->default(100);
                $table->unsignedTinyInteger('fatigue')->default(0);
                $table->timestamp('last_active_at')->nullable();
                $table->timestamp('create_time')->nullable();
                $table->timestamp('update_time')->nullable();
                $table->unique('user_id', 'uk_rabbitmath_users_user_id');
                $table->index('status', 'idx_rabbitmath_users_status');
            });
        }

        // 闯关记录表
        if (!Schema::hasTable('app_cmspro_rabbitmath_game_records')) {
            Schema::create('app_cmspro_rabbitmath_game_records', function ($table) {
                $table->unsignedBigInteger('id', true);
                $table->unsignedBigInteger('user_id');
                $table->string('round_type', 20)->default('normal');
                $table->unsignedTinyInteger('bank_level');
                $table->unsignedTinyInteger('time_limit');
                $table->json('questions_json')->nullable();
                $table->json('answers_json')->nullable();
                $table->unsignedTinyInteger('is_passed')->default(0);
                $table->unsignedInteger('duration')->default(0);
                $table->timestamp('started_at')->nullable();
                $table->timestamp('create_time')->nullable();
                $table->index('user_id', 'idx_rabbitmath_game_records_user_id');
                $table->index('create_time', 'idx_rabbitmath_game_records_create_time');
            });
        }

        // 错题本表
        if (!Schema::hasTable('app_cmspro_rabbitmath_wrong_questions')) {
            Schema::create('app_cmspro_rabbitmath_wrong_questions', function ($table) {
                $table->unsignedBigInteger('id', true);
                $table->unsignedBigInteger('user_id');
                $table->string('question_text', 50);
                $table->smallInteger('correct_answer');
                $table->smallInteger('user_answer');
                $table->unsignedTinyInteger('bank_level');
                $table->unsignedInteger('occurrence_count')->default(1);
                $table->timestamp('last_occurrence_time')->nullable();
                $table->unsignedTinyInteger('is_mastered')->default(0);
                $table->timestamp('create_time')->nullable();
                $table->timestamp('update_time')->nullable();
                $table->index('user_id', 'idx_rabbitmath_wrong_questions_user_id');
                $table->index('is_mastered', 'idx_rabbitmath_wrong_questions_is_mastered');
                $table->unique(['user_id', 'question_text'], 'uk_rabbitmath_wrong_questions_user_question');
            });
        }

        // 阶段完成记录表
        if (!Schema::hasTable('app_cmspro_rabbitmath_stage_records')) {
            Schema::create('app_cmspro_rabbitmath_stage_records', function ($table) {
                $table->unsignedBigInteger('id', true);
                $table->unsignedBigInteger('user_id');
                $table->unsignedTinyInteger('stage');
                $table->unsignedInteger('start_weight');
                $table->unsignedInteger('end_weight')->nullable();
                $table->unsignedInteger('pass_rounds')->default(0);
                $table->unsignedTinyInteger('is_completed')->default(0);
                $table->timestamp('completed_at')->nullable();
                $table->timestamp('create_time')->nullable();
                $table->index('user_id', 'idx_rabbitmath_stage_records_user_id');
                $table->unique(['user_id', 'stage'], 'uk_rabbitmath_stage_records_user_stage');
            });
        }

        // 每日学习统计表（含 bonus_claimed + v2.2.1 target_achieved 字段）
        if (!Schema::hasTable('app_cmspro_rabbitmath_daily_stats')) {
            Schema::create('app_cmspro_rabbitmath_daily_stats', function ($table) {
                $table->unsignedBigInteger('id', true);
                $table->unsignedBigInteger('user_id');
                $table->date('stat_date');
                $table->unsignedInteger('rounds_played')->default(0);
                $table->unsignedInteger('rounds_passed')->default(0);
                $table->unsignedInteger('correct_count')->default(0);
                $table->unsignedInteger('total_count')->default(0);
                $table->decimal('avg_duration', 5, 2)->default(0);
                $table->unsignedTinyInteger('bonus_claimed')->default(0);
                $table->unsignedTinyInteger('target_achieved')->default(0)->comment('今日喂食目标是否达成 0未达成 1已达成');
                $table->timestamp('target_achieved_at')->nullable()->comment('目标达成时间');
                $table->timestamp('create_time')->nullable();
                $table->timestamp('update_time')->nullable();
                $table->unique(['user_id', 'stat_date'], 'uk_rabbitmath_daily_stats_user_date');
            });
        }

        // 已解锁内容表
        if (!Schema::hasTable('app_cmspro_rabbitmath_unlocks')) {
            Schema::create('app_cmspro_rabbitmath_unlocks', function ($table) {
                $table->unsignedBigInteger('id', true);
                $table->unsignedBigInteger('user_id');
                $table->string('unlock_type', 30);
                $table->string('unlock_key', 50);
                $table->string('unlock_name', 100);
                $table->timestamp('create_time')->nullable();
                $table->index('user_id', 'idx_rabbitmath_unlocks_user_id');
                $table->unique(['user_id', 'unlock_type', 'unlock_key'], 'uk_rabbitmath_unlocks_user_type_key');
            });
        }

        // 喂食记录表
        if (!Schema::hasTable('app_cmspro_rabbitmath_feeding_records')) {
            Schema::create('app_cmspro_rabbitmath_feeding_records', function ($table) {
                $table->unsignedBigInteger('id', true);
                $table->unsignedBigInteger('user_id');
                $table->string('food_type', 10);
                $table->unsignedInteger('weight_before');
                $table->unsignedInteger('weight_after');
                $table->unsignedTinyInteger('stage');
                $table->timestamp('create_time')->nullable();
                $table->index('user_id', 'idx_rabbitmath_feeding_records_user_id');
                $table->index('create_time', 'idx_rabbitmath_feeding_records_create_time');
            });
        }

        // 宠物表（v2.2.0 新增）
        if (!Schema::hasTable('app_cmspro_rabbitmath_pets')) {
            Schema::create('app_cmspro_rabbitmath_pets', function ($table) {
                $table->unsignedBigInteger('id', true);
                $table->string('name', 50);
                $table->string('code', 50)->unique();
                $table->string('description', 255)->nullable();
                $table->json('images_config')->nullable();
                $table->json('animations_config')->nullable();
                $table->unsignedTinyInteger('status')->default(1);
                $table->unsignedInteger('sort')->default(0);
                $table->timestamp('create_time')->nullable();
                $table->timestamp('update_time')->nullable();
            });
        }

        // 收集物品表
        if (!Schema::hasTable('app_cmspro_rabbitmath_collection_items')) {
            Schema::create('app_cmspro_rabbitmath_collection_items', function ($table) {
                $table->unsignedBigInteger('id', true);
                $table->string('name', 50);
                $table->string('code', 50)->unique();
                $table->string('description', 255)->nullable();
                $table->unsignedInteger('cost')->default(0);
                $table->string('type', 30)->default('decoration');
                $table->unsignedTinyInteger('status')->default(1);
                $table->unsignedInteger('sort')->default(0);
                $table->timestamp('create_time')->nullable();
                $table->timestamp('update_time')->nullable();
            });
        }

        // 月度挑战表
        if (!Schema::hasTable('app_cmspro_rabbitmath_monthly_challenges')) {
            Schema::create('app_cmspro_rabbitmath_monthly_challenges', function ($table) {
                $table->unsignedBigInteger('id', true);
                $table->unsignedBigInteger('user_id');
                $table->string('challenge_month', 7);
                $table->unsignedInteger('total_rounds')->default(0);
                $table->unsignedInteger('total_correct')->default(0);
                $table->unsignedInteger('perfect_rounds')->default(0);
                $table->unsignedInteger('reward_claimed')->default(0);
                $table->timestamp('create_time')->nullable();
                $table->timestamp('update_time')->nullable();
                $table->unique(['user_id', 'challenge_month'], 'uk_rabbitmath_monthly_user_month');
            });
        }
    }

    /**
     * 清理小兔口算相关表数据
     */
    protected function cleanRabbitmathData(): void
    {
        $tables = [
            'app_cmspro_rabbitmath_feeding_records',
            'app_cmspro_rabbitmath_unlocks',
            'app_cmspro_rabbitmath_monthly_challenges',
            'app_cmspro_rabbitmath_collection_items',
            'app_cmspro_rabbitmath_daily_stats',
            'app_cmspro_rabbitmath_stage_records',
            'app_cmspro_rabbitmath_wrong_questions',
            'app_cmspro_rabbitmath_game_records',
            'app_cmspro_rabbitmath_pets',
            'app_cmspro_rabbitmath_users',
            'config_items',
            'config_groups',
        ];

        foreach ($tables as $table) {
            if (Schema::hasTable($table)) {
                DB::table($table)->truncate();
            }
        }
    }

    // ========== 辅助方法：创建游戏配置 ==========

    protected function createConfigItem(string $name, string $value, int $groupId = 0): ConfigItem
    {
        // 使用 updateOrCreate 避免 UNIQUE (group_id, code) 约束冲突
        return ConfigItem::updateOrCreate(
            ['group_id' => $groupId, 'code' => 'app_cmspro_rabbitmath_' . $name],
            [
                'name' => $name,
                'value' => $value,
                'type' => 'text',
                'sort' => 0,
                'status' => 1,
            ]
        );
    }

    /**
     * 创建默认游戏配置（v2.2.0 完整配置项，与 manifest.json 同步）
     */
    protected function createDefaultConfigs(): void
    {
        // game_settings 组
        $this->createConfigItem('daily_feeding_target', '10');
        $this->createConfigItem('daily_standard_rounds', '50');
        $this->createConfigItem('fragments_per_food', '5');
        $this->createConfigItem('questions_per_round', '6');
        $this->createConfigItem('remedy_limit_per_day', '2');
        $this->createConfigItem('consecutive_for_upgrade', '10');
        $this->createConfigItem('stuck_days_threshold', '15');
        $this->createConfigItem('initial_time_limit', '10');
        $this->createConfigItem('min_time_limit', '3');
        $this->createConfigItem('fatigue_per_round', '25');
        $this->createConfigItem('daily_rounds_limit', '30');
        $this->createConfigItem('min_seconds_per_question', '0.5');

        // rabbit_settings 组
        $this->createConfigItem('initial_weight', '200');
        $this->createConfigItem('max_weight', '2300');
        $this->createConfigItem('daily_feed_questions_limit', '200');

        // checkin_settings 组
        $this->createConfigItem('checkin_food_drop_rate', '5');
        $this->createConfigItem('ck7d_frag', '5');
        $this->createConfigItem('ck7d_food', '1');
        $this->createConfigItem('ck30d_frag', '20');
        $this->createConfigItem('ck30d_food', '3');
        $this->createConfigItem('ck60d_frag', '50');
        $this->createConfigItem('ck60d_food', '5');
        $this->createConfigItem('ck100d_frag', '100');
        $this->createConfigItem('ck100d_food', '10');

        // pet_status_settings 组
        $this->createConfigItem('decay_rate_hunger', '5');
        $this->createConfigItem('decay_rate_mood', '3');
        $this->createConfigItem('decay_rate_cleanliness', '2');
        $this->createConfigItem('decay_rate_fatigue', '10');
        $this->createConfigItem('feed_hunger_gain', '30');
        $this->createConfigItem('interact_pet_mood_gain', '15');
        $this->createConfigItem('interact_pet_cooldown', '5');
        $this->createConfigItem('interact_hug_mood_gain', '20');
        $this->createConfigItem('interact_hug_fatigue_reduce', '10');
        $this->createConfigItem('interact_hug_cooldown', '10');
        $this->createConfigItem('interact_bath_clean_gain', '50');
        $this->createConfigItem('interact_bath_cooldown', '30');
        $this->createConfigItem('interact_kiss_mood_gain', '25');
        $this->createConfigItem('interact_kiss_cooldown', '15');
        $this->createConfigItem('interact_stroke_mood_gain', '5');
        $this->createConfigItem('interact_lift_mood_gain', '30');
        $this->createConfigItem('interact_lift_fatigue_reduce', '15');
        $this->createConfigItem('interact_lift_cooldown', '60');
        $this->createConfigItem('mood_sad_threshold', '30');
        $this->createConfigItem('cleanliness_dirty_threshold', '30');
        $this->createConfigItem('fatigue_block_threshold', '100');
        $this->createConfigItem('mood_low_fragment_penalty', '0.5');
    }

    // ========== 辅助方法：创建测试用户 ==========

    protected function createGameUser(array $overrides = []): GameUser
    {
        return GameUser::create(array_merge([
            'user_id' => 1,
            'pet_id' => null,
            'rabbit_name' => '小兔',
            'current_stage' => 1,
            'current_weight' => 200,
            'current_bank_level' => 1,
            'max_bank_level' => 1,
            'current_mul_level' => 1,
            'max_mul_level' => 1,
            'bank_level_records' => null,
            'current_time_limit' => 10,
            'mul_time_limit' => 10,
            'consecutive_pass_rounds' => 0,
            'mul_consecutive_pass_rounds' => 0,
            'stage_pass_rounds' => 0,
            'food_carrot' => 0,
            'food_carrot_fragments' => 0,
            'food_milk' => 0,
            'food_milk_fragments' => 0,
            'today_remedy_count' => 0,
            'stuck_days' => 0,
            'mul_stuck_days' => 0,
            'is_checked_today' => 0,
            'consecutive_check_days' => 0,
            'last_active_date' => null,
            'stage_started_at' => now()->format('Y-m-d H:i:s'),
            'status' => 1,
            // 子系统B：4状态默认满值
            'hunger' => 100,
            'mood' => 100,
            'cleanliness' => 100,
            'fatigue' => 0,
            'last_active_at' => null,
        ], $overrides));
    }

    /**
     * 创建一个指定阶段的闯关记录
     */
    protected function createGameRecord(int $userId, array $overrides = []): \App\Apps\CmsproRabbitmath\Models\GameRecord
    {
        return \App\Apps\CmsproRabbitmath\Models\GameRecord::create(array_merge([
            'user_id' => $userId,
            'round_type' => 'normal',
            'bank_level' => 1,
            'time_limit' => 10,
            'questions_json' => [['expression' => '1 + 1', 'answer' => 2]],
            'answers_json' => ['0'],
            'is_passed' => 1,
            'duration' => 5,
        ], $overrides));
    }
}
