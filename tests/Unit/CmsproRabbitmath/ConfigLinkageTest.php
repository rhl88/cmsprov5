<?php

namespace Tests\Unit\CmsproRabbitmath;

use App\Apps\CmsproRabbitmath\Models\GameUser;
use App\Apps\CmsproRabbitmath\Services\RabbitService;
use App\Models\ConfigItem;

/**
 * 配置联动与边界条件单元测试
 * 覆盖：每日标准轮次联动、初始体重联动、自定义配置生效、心情惩罚机制
 */
class ConfigLinkageTest extends RabbitmathTestCase
{
    protected RabbitService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createDefaultConfigs();
        $this->service = new RabbitService();
    }

    // ========== 配置项读取与默认值 ==========

    // T-CFG-01: 默认 daily_feeding_target=10
    public function test_default_feeding_target_is_10(): void
    {
        $user = $this->createGameUser(['user_id' => 1]);
        $info = $this->service->getRabbitInfo($user);

        $this->assertEquals(10, $info['daily_feeding_target']);
    }

    // T-CFG-02: 默认 fragments_per_food=5
    public function test_default_fragments_per_food_is_5(): void
    {
        $user = $this->createGameUser(['user_id' => 1]);
        $info = $this->service->getRabbitInfo($user);

        $this->assertEquals(5, $info['fragments_per_food']);
    }

    // T-CFG-03: 默认 standard_rounds=50（10×5）
    public function test_default_standard_rounds_is_50(): void
    {
        $user = $this->createGameUser(['user_id' => 1]);
        $info = $this->service->getRabbitInfo($user);

        $this->assertEquals(50, $info['standard_rounds'], '默认应为10×5=50');
    }

    // ========== 配置项联动 ==========

    // T-CFG-04: 修改 daily_feeding_target 后 standard_rounds 联动
    public function test_standard_rounds_linkage_with_feeding_target(): void
    {
        $this->createConfigItem('daily_feeding_target', '20');
        $user = $this->createGameUser(['user_id' => 1]);
        $info = $this->service->getRabbitInfo($user);

        $this->assertEquals(20, $info['daily_feeding_target']);
        $this->assertEquals(100, $info['standard_rounds'], '20×5=100');
    }

    // T-CFG-05: 修改 fragments_per_food 后 standard_rounds 联动
    public function test_standard_rounds_linkage_with_fragments_per_food(): void
    {
        $this->createConfigItem('fragments_per_food', '10');
        $user = $this->createGameUser(['user_id' => 1]);
        $info = $this->service->getRabbitInfo($user);

        $this->assertEquals(10, $info['fragments_per_food']);
        $this->assertEquals(100, $info['standard_rounds'], '10×10=100');
    }

    // T-CFG-06: 同时修改两个参数后联动
    public function test_standard_rounds_linkage_both_params(): void
    {
        $this->createConfigItem('daily_feeding_target', '15');
        $this->createConfigItem('fragments_per_food', '4');
        $user = $this->createGameUser(['user_id' => 1]);
        $info = $this->service->getRabbitInfo($user);

        $this->assertEquals(60, $info['standard_rounds'], '15×4=60');
    }

    // ========== 初始体重联动 ==========

    // T-CFG-07: 修改 initial_weight 后 max_weight 联动
    public function test_max_weight_linkage_with_initial_weight(): void
    {
        $this->createConfigItem('initial_weight', '300');
        $user = $this->createGameUser(['user_id' => 1, 'current_weight' => 300]);
        $info = $this->service->getRabbitInfo($user);

        // max_weight = initial_weight + 2100 = 300 + 2100 = 2400
        $this->assertEquals(2400, $info['max_weight']);
    }

    // T-CFG-08: 默认 initial_weight=200, max_weight=2300
    public function test_default_weights(): void
    {
        $user = $this->createGameUser(['user_id' => 1]);
        $info = $this->service->getRabbitInfo($user);

        $this->assertEquals(200, $info['weight']);
        $this->assertEquals(2300, $info['max_weight']);
    }

    // ========== 阶段体重目标动态计算 ==========

    // T-CFG-09: 阶段1目标体重 = initial_weight + 200
    public function test_stage_1_target_dynamic_with_initial_weight(): void
    {
        $this->createConfigItem('initial_weight', '300');
        $user = $this->createGameUser(['user_id' => 1, 'current_stage' => 1, 'current_weight' => 300]);
        $info = $this->service->getRabbitInfo($user);

        $this->assertEquals(500, $info['stage_target_weight'], '300+200=500');
    }

    // T-CFG-10: 阶段6目标体重 = initial_weight + 1200
    public function test_stage_6_target_dynamic_with_initial_weight(): void
    {
        $this->createConfigItem('initial_weight', '100');
        $user = $this->createGameUser(['user_id' => 1, 'current_stage' => 6, 'current_weight' => 100]);
        $info = $this->service->getRabbitInfo($user);

        $this->assertEquals(1300, $info['stage_target_weight'], '100+1200=1300');
    }

    // T-CFG-11: 阶段18目标体重 = initial_weight + 2100 = max_weight
    public function test_stage_18_target_equals_max_weight(): void
    {
        $user = $this->createGameUser(['user_id' => 1, 'current_stage' => 18, 'current_weight' => 200]);
        $info = $this->service->getRabbitInfo($user);

        $this->assertEquals($info['max_weight'], $info['stage_target_weight'], '阶段18目标体重应等于体重上限');
    }

    // ========== 心情低落碎片惩罚 ==========

    // T-PEN-01: 心情低于阈值时签到碎片产出概率降低
    public function test_low_mood_reduces_fragment_output(): void
    {
        // 心情=20（低于阈值30），penalty=0.5（50%概率不发碎片）
        $this->createConfigItem('checkin_food_drop_rate', '0');
        $this->createConfigItem('mood_sad_threshold', '30');
        $this->createConfigItem('mood_low_fragment_penalty', '0.5');

        $noFragmentCount = 0;
        $totalRuns = 50;
        for ($i = 0; $i < $totalRuns; $i++) {
            // 每次新建用户（避免重复签到错误）
            $userId = 1000 + $i;
            $user = $this->createGameUser([
                'user_id' => $userId,
                'mood' => 20,
            ]);
            $result = $this->service->checkin($user);

            if ($result['base_reward_type'] === 'none') {
                $noFragmentCount++;
            }
        }

        // 50次中应有约25次（50%）不发碎片，允许较大浮动
        $this->assertGreaterThan(5, $noFragmentCount, '低心情时应有约50%概率不发碎片');
        $this->assertLessThan(45, $noFragmentCount, '不发碎片次数不应超过90%');
    }

    // T-PEN-02: 心情正常时签到必发碎片（penalty 不生效）
    public function test_normal_mood_always_awards_fragment(): void
    {
        $this->createConfigItem('checkin_food_drop_rate', '0');

        $noFragmentCount = 0;
        for ($i = 0; $i < 20; $i++) {
            $userId = 2000 + $i;
            $user = $this->createGameUser([
                'user_id' => $userId,
                'mood' => 80, // 正常心情
            ]);
            $result = $this->service->checkin($user);

            if ($result['base_reward_type'] === 'none') {
                $noFragmentCount++;
            }
        }

        $this->assertEquals(0, $noFragmentCount, '正常心情必发碎片');
    }

    // ========== 自定义互动参数 ==========

    // T-CFG-12: 自定义摸头恢复值生效
    public function test_custom_pet_mood_gain_takes_effect(): void
    {
        $this->createConfigItem('interact_pet_mood_gain', '30');
        $user = $this->createGameUser(['user_id' => 1, 'mood' => 50]);

        $result = $this->service->pet($user);

        $this->assertEquals(30, $result['mood_gain'], '自定义摸头恢复值应生效');
        $this->assertEquals(80, $result['mood']);
    }

    // T-CFG-13: 自定义洗澡恢复值生效
    public function test_custom_bath_clean_gain_takes_effect(): void
    {
        $this->createConfigItem('interact_bath_clean_gain', '80');
        $user = $this->createGameUser(['user_id' => 1, 'cleanliness' => 20]);

        $result = $this->service->bath($user);

        $this->assertEquals(100, $result['cleanliness'], '20+80=100');
    }

    // T-CFG-14: 自定义衰减速率生效
    public function test_custom_decay_rate_takes_effect(): void
    {
        $this->createConfigItem('decay_rate_hunger', '10');
        $user = $this->createGameUser([
            'user_id' => 1,
            'hunger' => 80,
            'last_active_at' => now()->subHours(2),
        ]);

        $this->service->applyDecay($user);

        $user->refresh();
        // 自定义速率10，2小时衰减 = 2×10=20, 80-20=60
        $this->assertEquals(60, $user->hunger);
    }

    // T-CFG-15: 自定义阈值（清洁度dirty阈值）生效
    public function test_custom_dirty_threshold_takes_effect(): void
    {
        $this->createConfigItem('cleanliness_dirty_threshold', '50');
        $user = $this->createGameUser([
            'user_id' => 1,
            'mood' => 80,
            'cleanliness' => 40, // 低于自定义阈值50
            'last_active_at' => now()->subHours(2),
        ]);

        $this->service->applyDecay($user);

        $user->refresh();
        // mood 2×3×2=12, 80-12=68
        $this->assertEquals(68, $user->mood, '清洁度低于自定义阈值应触发心情×2衰减');
    }

    // ========== getRabbitInfo 返回完整结构 ==========

    // T-CFG-16: getRabbitInfo 返回所有新增字段
    public function test_get_rabbit_info_includes_all_new_fields(): void
    {
        $user = $this->createGameUser(['user_id' => 1]);
        $info = $this->service->getRabbitInfo($user);

        // 子系统A：签到与碎片
        $this->assertArrayHasKey('food_carrot_fragments', $info);
        $this->assertArrayHasKey('food_milk_fragments', $info);
        $this->assertArrayHasKey('fragments_per_food', $info);
        $this->assertArrayHasKey('daily_feeding_target', $info);
        $this->assertArrayHasKey('standard_rounds', $info);
        $this->assertArrayHasKey('today_feeds_done', $info);
        $this->assertArrayHasKey('is_checked_today', $info);
        $this->assertArrayHasKey('consecutive_check_days', $info);

        // 子系统B：4状态
        $this->assertArrayHasKey('hunger', $info);
        $this->assertArrayHasKey('mood', $info);
        $this->assertArrayHasKey('cleanliness', $info);
        $this->assertArrayHasKey('fatigue', $info);
        $this->assertArrayHasKey('mood_sad_threshold', $info);
        $this->assertArrayHasKey('cleanliness_dirty_threshold', $info);
        $this->assertArrayHasKey('fatigue_block_threshold', $info);
    }

    // ========== v2.2.1 新增：碎片翻倍倍数配置 ==========

    // T-CFG-17: 默认 target_bonus_fragment_multiplier=2（达成后）
    public function test_default_fragment_multiplier_is_2_when_achieved(): void
    {
        $this->createConfigItem('daily_feeding_target', '1'); // 目标1次便于测试
        $user = $this->createGameUser([
            'user_id' => 1,
            'food_carrot' => 5,
            'current_stage' => 1,
            'current_weight' => 200,
        ]);

        // 喂1次达成目标
        $this->service->feed($user, 'carrot');

        $info = $this->service->getRabbitInfo($user);
        $this->assertTrue($info['target_achieved'], '应已达成目标');
        $this->assertEquals(2, $info['fragment_multiplier'], '默认倍数应为2');
    }

    // T-CFG-18: 自定义 target_bonus_fragment_multiplier=3 生效
    public function test_custom_fragment_multiplier_takes_effect(): void
    {
        $this->createConfigItem('daily_feeding_target', '1');
        $this->createConfigItem('target_bonus_fragment_multiplier', '3');
        $user = $this->createGameUser([
            'user_id' => 1,
            'food_carrot' => 5,
            'current_stage' => 1,
            'current_weight' => 200,
        ]);

        $this->service->feed($user, 'carrot'); // 达成

        $info = $this->service->getRabbitInfo($user);
        $this->assertEquals(3, $info['fragment_multiplier'], '自定义倍数3应生效');
    }
}
