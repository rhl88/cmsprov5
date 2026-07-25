<?php

namespace Tests\Unit\CmsproRabbitmath;

use App\Apps\CmsproRabbitmath\Models\GameUser;
use App\Apps\CmsproRabbitmath\Models\FeedingRecord;
use App\Apps\CmsproRabbitmath\Models\StageRecord;
use App\Apps\CmsproRabbitmath\Models\Unlock;
use App\Apps\CmsproRabbitmath\Services\RabbitService;

/**
 * RabbitService 单元测试 —— 兔子成长与喂食
 */
class RabbitServiceTest extends RabbitmathTestCase
{
    protected RabbitService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createDefaultConfigs();
        $this->service = new RabbitService();
    }

    // ========== feed ==========

    // T-RAB-01: 喂食胡萝卜成功增重
    public function test_feed_carrot_increases_weight(): void
    {
        $user = $this->createGameUser([
            'user_id' => 1,
            'food_carrot' => 5,
            'current_stage' => 1,
            'current_weight' => 200,
        ]);

        $result = $this->service->feed($user, 'carrot');

        $this->assertArrayNotHasKey('error', $result);
        $this->assertEquals(200, $result['weight_before']);
        $this->assertEquals(202, $result['weight_after']);
        $this->assertEquals('carrot', $result['food_type']);

        $user->refresh();
        $this->assertEquals(202, $user->current_weight);
        $this->assertEquals(4, $user->food_carrot);
    }

    // T-RAB-02: 喂食牛奶成功增重
    public function test_feed_milk_increases_weight(): void
    {
        $user = $this->createGameUser([
            'user_id' => 1,
            'food_milk' => 3,
            'current_stage' => 1,
            'current_weight' => 200,
        ]);

        $result = $this->service->feed($user, 'milk');

        $this->assertArrayNotHasKey('error', $result);
        $this->assertEquals(202, $result['weight_after']);
        $this->assertEquals(2, $user->food_milk);
    }

    // T-RAB-03: 食物不足时无法喂食
    public function test_feed_insufficient_food(): void
    {
        $user = $this->createGameUser([
            'user_id' => 1,
            'food_carrot' => 0,
            'current_weight' => 200,
        ]);

        $result = $this->service->feed($user, 'carrot');

        $this->assertArrayHasKey('error', $result);
        $this->assertEquals('没有胡萝卜了，先去闯关获取吧！', $result['error']);
    }

    // T-RAB-04: 青年期每份食物+1g
    public function test_feed_teen_stage_plus_1g(): void
    {
        $user = $this->createGameUser([
            'user_id' => 1,
            'food_carrot' => 5,
            'current_stage' => 7,
            'current_weight' => 1400,
        ]);

        $result = $this->service->feed($user, 'carrot');

        $this->assertEquals(1401, $result['weight_after'], '青年期每份食物应+1g');
    }

    // T-RAB-05: 成年期每2份食物+1g（偶数次喂食增重）
    public function test_feed_adult_stage_even_feed(): void
    {
        $user = $this->createGameUser([
            'user_id' => 1,
            'food_carrot' => 10,
            'current_stage' => 13,
            'current_weight' => 2000,
        ]);

        $result = $this->service->feed($user, 'carrot');

        $this->assertEquals(2000, $result['weight_after'], '成年期奇数次喂食应+0g');
        // 服务不返回 adult_no_gain 键，通过 weight_gain=0 判断
        $this->assertEquals(0, $result['weight_gain'], '奇数次喂食增重应为0');

        // 再喂一次（偶数次），应+1g
        $user2 = $this->createGameUser([
            'user_id' => 2,
            'food_carrot' => 10,
            'current_stage' => 13,
            'current_weight' => 2000,
        ]);
        // 先喂1次消耗食物但不增重
        $this->service->feed($user2, 'carrot');

        $result2 = $this->service->feed($user2, 'carrot');
        $this->assertEquals(2001, $result2['weight_after'], '成年期偶数次喂食应+1g');
    }

    // T-RAB-06: 体重达到上限后不再增重
    public function test_feed_max_weight_stops_growth(): void
    {
        $user = $this->createGameUser([
            'user_id' => 1,
            'food_carrot' => 10,
            'current_stage' => 18,
            'current_weight' => 2300,
        ]);

        $result = $this->service->feed($user, 'carrot');

        // 服务不返回 is_max_weight 键，通过 weight_after==weight_before 判断
        $this->assertEquals(2300, $result['weight_before']);
        $this->assertEquals(2300, $result['weight_after'], '达到上限后体重不再增加');
        $this->assertEquals(0, $result['weight_gain']);
        $user->refresh();
        $this->assertEquals(2300, $user->current_weight);
    }

    // T-RAB-07: 喂食记录创建成功
    public function test_feed_creates_feeding_record(): void
    {
        $user = $this->createGameUser([
            'user_id' => 1,
            'food_carrot' => 5,
            'current_stage' => 1,
            'current_weight' => 200,
        ]);

        $this->service->feed($user, 'carrot');

        $this->assertEquals(1, FeedingRecord::count());
        $record = FeedingRecord::first();
        $this->assertEquals(200, $record->weight_before);
        $this->assertEquals(202, $record->weight_after);
        $this->assertEquals('carrot', $record->food_type);
        $this->assertEquals(1, $record->stage);
    }

    // ========== 阶段升级 ==========

    // T-RAB-08: 体重达到阶段目标后自动升级
    public function test_weight_reaches_stage_target_auto_upgrade(): void
    {
        // 阶段1目标体重400g，当前398g，喂1份+2g = 400g，达到目标
        // 阶段升级需同时满足：体重达标 AND stage_pass_rounds >= 100
        $user = $this->createGameUser([
            'user_id' => 1,
            'food_carrot' => 100,
            'current_stage' => 1,
            'current_weight' => 398,
            'stage_pass_rounds' => 100,
        ]);

        $result = $this->service->feed($user, 'carrot');

        $this->assertArrayHasKey('stage_completed', $result);
        // stage_completed 是数组（升级详情），非布尔值
        $this->assertNotNull($result['stage_completed'], '应触发阶段升级');
        $this->assertIsArray($result['stage_completed']);
        $this->assertEquals(1, $result['stage_completed']['completed_stage']);
        $this->assertEquals(2, $result['stage_completed']['new_stage']);
        $this->assertEquals(400, $result['weight_after']);

        $user->refresh();
        $this->assertEquals(2, $user->current_stage, '阶段1完成后应进入阶段2');
    }

    // T-RAB-09: 阶段升级后解锁形象和装饰
    public function test_stage_upgrade_unlocks_rewards(): void
    {
        $user = $this->createGameUser([
            'user_id' => 1,
            'food_carrot' => 100,
            'current_stage' => 1,
            'current_weight' => 398,
            'stage_pass_rounds' => 100,
        ]);

        $this->service->feed($user, 'carrot');

        // 应解锁兔子形象和装饰
        $skin = Unlock::where('user_id', 1)
            ->where('unlock_type', 'rabbit_skin')
            ->where('unlock_key', 'stage_1')
            ->first();
        $this->assertNotNull($skin, '阶段1完成应解锁兔子形象');

        $deco = Unlock::where('user_id', 1)
            ->where('unlock_type', 'decoration')
            ->where('unlock_key', 'decoration_stage_1')
            ->first();
        $this->assertNotNull($deco, '阶段1完成应解锁装饰');
    }

    // T-RAB-10: 阶段记录完成状态更新
    public function test_stage_upgrade_completes_stage_record(): void
    {
        $user = $this->createGameUser([
            'user_id' => 1,
            'food_carrot' => 100,
            'current_stage' => 1,
            'current_weight' => 398,
            'stage_pass_rounds' => 100,
        ]);
        StageRecord::create([
            'user_id' => 1,
            'stage' => 1,
            'start_weight' => 200,
            'pass_rounds' => 0,
            'is_completed' => 0,
        ]);

        $this->service->feed($user, 'carrot');

        $stageRecord = StageRecord::where('user_id', 1)->where('stage', 1)->first();
        $this->assertEquals(1, $stageRecord->is_completed);
        $this->assertEquals(400, $stageRecord->end_weight);

        // 新阶段记录应已创建
        $newStage = StageRecord::where('user_id', 1)->where('stage', 2)->first();
        $this->assertNotNull($newStage);
        $this->assertEquals(0, $newStage->is_completed);
        $this->assertEquals(400, $newStage->start_weight);
    }

    // ========== getRabbitInfo ==========

    // T-RAB-11: getRabbitInfo 返回完整结构
    public function test_get_rabbit_info_returns_valid_structure(): void
    {
        $user = $this->createGameUser([
            'user_id' => 1,
            'current_stage' => 1,
            'current_weight' => 200,
        ]);

        $info = $this->service->getRabbitInfo($user);

        $this->assertArrayHasKey('stage', $info);
        $this->assertArrayHasKey('stage_name', $info);
        $this->assertArrayHasKey('weight', $info);
        $this->assertArrayHasKey('stage_target_weight', $info, '键名应为 stage_target_weight');
        $this->assertArrayHasKey('stage_progress', $info);
        $this->assertArrayHasKey('image_url', $info);
        $this->assertEquals(1, $info['stage']);
        $this->assertEquals('绒球奶兔', $info['stage_name']);
        $this->assertEquals(200, $info['weight']);
        $this->assertEquals(400, $info['stage_target_weight']);
        $this->assertEquals('/apps/cmspro.rabbitmath/rabbit/stage1.png', $info['image_url']);
    }

    // T-RAB-12: 阶段进度百分比计算正确
    public function test_get_rabbit_info_progress_percentage(): void
    {
        // stage_progress = min(weight_progress, rounds_progress)
        // 体重300g时 weight_progress = 50%，需 stage_pass_rounds >= 50 才能让 rounds_progress >= 50%
        $user = $this->createGameUser([
            'user_id' => 1,
            'current_stage' => 1,
            'current_weight' => 300,
            'stage_pass_rounds' => 50,
        ]);

        $info = $this->service->getRabbitInfo($user);

        // 阶段1: 200g → 400g, 当前300g, (300-200)/(400-200)*100 = 50%
        $this->assertEquals(50, $info['stage_progress']);
        $this->assertEquals(50, $info['weight_progress']);
        $this->assertEquals(50, $info['rounds_progress']);
    }

    // T-RAB-13: 第6阶段完成触发里程碑奖励
    public function test_stage_6_completion_triggers_milestone(): void
    {
        // 阶段6目标体重1400g
        $user = $this->createGameUser([
            'user_id' => 1,
            'food_carrot' => 100,
            'current_stage' => 6,
            'current_weight' => 1398, // 差2g达到目标
            'stage_pass_rounds' => 100,
        ]);

        $this->service->feed($user, 'carrot');

        $card = Unlock::where('user_id', 1)
            ->where('unlock_type', 'card')
            ->where('unlock_key', 'growth_card_1')
            ->first();
        $this->assertNotNull($card, '阶段6完成应解锁成长纪念卡片 (growth_card_1)');
    }

    // ========== 每日喂食目标机制（v2.2.1 新增）==========

    // T-FTG-01: 喂食不受答题数限制（无门槛）
    public function test_feed_no_questions_limit_barrier(): void
    {
        // 不创建 daily_feed_questions_limit 配置，且无任何答题记录
        $user = $this->createGameUser([
            'user_id' => 1,
            'food_carrot' => 5,
            'current_stage' => 1,
            'current_weight' => 200,
        ]);

        $result = $this->service->feed($user, 'carrot');

        $this->assertArrayNotHasKey('error', $result, '无答题门槛时应可直接喂食');
        $this->assertEquals(202, $result['weight_after']);
    }

    // T-FTG-02: 达成喂食目标后标记 target_achieved=1
    public function test_reach_feeding_target_marks_achieved(): void
    {
        $this->createConfigItem('daily_feeding_target', '2'); // 目标2次便于测试
        $user = $this->createGameUser([
            'user_id' => 1,
            'food_carrot' => 10,
            'current_stage' => 1,
            'current_weight' => 200,
        ]);

        // 第1次喂食（未达成）
        $this->service->feed($user, 'carrot');
        $this->assertFalse($this->service->isDailyTargetAchieved(1), '1次未达成');

        // 第2次喂食（达成）
        $this->service->feed($user, 'carrot');
        $this->assertTrue($this->service->isDailyTargetAchieved(1), '2次应达成目标');

        // 验证 daily_stats 记录（注意：stat_date 被 cast 为 date，存储为 'Y-m-d H:i:s'，故用 whereDate）
        $stat = \App\Apps\CmsproRabbitmath\Models\DailyStat::where('user_id', 1)
            ->whereDate('stat_date', today())
            ->first();
        $this->assertEquals(1, $stat->target_achieved);
        $this->assertNotNull($stat->target_achieved_at);
    }

    // T-FTG-03: 未达成目标时 fragment_multiplier=1
    public function test_fragment_multiplier_1_when_not_achieved(): void
    {
        $user = $this->createGameUser(['user_id' => 1]);
        $info = $this->service->getRabbitInfo($user);

        $this->assertFalse($info['target_achieved']);
        $this->assertEquals(1, $info['fragment_multiplier'], '未达成时倍数应为1');
    }

    // T-FTG-04: 达成目标后 fragment_multiplier=配置值（默认2）
    public function test_fragment_multiplier_2_when_achieved(): void
    {
        $this->createConfigItem('daily_feeding_target', '1'); // 目标1次
        $user = $this->createGameUser([
            'user_id' => 1,
            'food_carrot' => 5,
            'current_stage' => 1,
            'current_weight' => 200,
        ]);

        $this->service->feed($user, 'carrot'); // 喂1次达成

        $info = $this->service->getRabbitInfo($user);
        $this->assertTrue($info['target_achieved']);
        $this->assertEquals(2, $info['fragment_multiplier'], '默认倍数应为2');
    }

    // T-FTG-05: 达成目标后继续喂食仍可喂（软目标）
    public function test_can_still_feed_after_achieved(): void
    {
        $this->createConfigItem('daily_feeding_target', '1');
        $user = $this->createGameUser([
            'user_id' => 1,
            'food_carrot' => 5,
            'current_stage' => 1,
            'current_weight' => 200,
        ]);

        $this->service->feed($user, 'carrot'); // 达成
        $result = $this->service->feed($user, 'carrot'); // 第2次

        $this->assertArrayNotHasKey('error', $result, '软目标机制下达成后仍可喂食');
    }

    // T-FTG-06: 跨日重置 target_achieved
    public function test_target_achieved_resets_next_day(): void
    {
        $this->createConfigItem('daily_feeding_target', '1');
        $user = $this->createGameUser([
            'user_id' => 1,
            'food_carrot' => 5,
            'current_stage' => 1,
            'current_weight' => 200,
        ]);

        // 昨天的 daily_stats 已达成
        \App\Apps\CmsproRabbitmath\Models\DailyStat::create([
            'user_id' => 1,
            'stat_date' => today()->subDay()->format('Y-m-d'),
            'target_achieved' => 1,
            'target_achieved_at' => now()->subDay()->format('Y-m-d H:i:s'),
        ]);

        // 今天应该未达成
        $this->assertFalse($this->service->isDailyTargetAchieved(1), '跨日应重置为未达成');
    }
}
