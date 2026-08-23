<?php

namespace Tests\Unit\CmsproRabbitmath;

use App\Apps\CmsproRabbitmath\Models\GameUser;
use App\Apps\CmsproRabbitmath\Models\Unlock;
use App\Apps\CmsproRabbitmath\Services\RabbitService;

/**
 * 签到与里程碑奖励单元测试
 * 覆盖子系统A：显式签到 + 7/30/60/100天连续签到里程碑
 */
class CheckinServiceTest extends RabbitmathTestCase
{
    protected RabbitService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createDefaultConfigs();
        $this->service = new RabbitService();
    }

    // T-CHK-01: 首次签到成功，连续签到天数=1
    public function test_first_checkin_sets_consecutive_days_to_1(): void
    {
        $user = $this->createGameUser(['user_id' => 1, 'is_checked_today' => 0, 'consecutive_check_days' => 0]);

        $result = $this->service->checkin($user);

        $this->assertArrayNotHasKey('error', $result);
        $this->assertTrue($result['is_checked']);
        $this->assertEquals(1, $result['consecutive_check_days']);

        $user->refresh();
        $this->assertEquals(1, $user->is_checked_today);
        $this->assertEquals(1, $user->consecutive_check_days);
    }

    // T-CHK-02: 重复签到返回错误
    public function test_repeat_checkin_returns_error(): void
    {
        $user = $this->createGameUser(['user_id' => 1, 'is_checked_today' => 1, 'consecutive_check_days' => 5]);

        $result = $this->service->checkin($user);

        $this->assertArrayHasKey('error', $result);
        $this->assertEquals('今日已签到，明天再来吧！', $result['error']);
    }

    // T-CHK-03: 连续签到（昨天已签到）累加天数
    public function test_consecutive_checkin_increments_days(): void
    {
        $user = $this->createGameUser([
            'user_id' => 1,
            'is_checked_today' => 0,
            'consecutive_check_days' => 6,
            'last_active_date' => now()->subDay()->format('Y-m-d'),
        ]);

        $result = $this->service->checkin($user);

        $this->assertEquals(7, $result['consecutive_check_days']);
    }

    // T-CHK-04: 中断签到后重新开始（last_active_date 非昨天）
    public function test_broken_streak_resets_to_1(): void
    {
        $user = $this->createGameUser([
            'user_id' => 1,
            'is_checked_today' => 0,
            'consecutive_check_days' => 10,
            'last_active_date' => now()->subDays(3)->format('Y-m-d'),
        ]);

        $result = $this->service->checkin($user);

        $this->assertEquals(1, $result['consecutive_check_days'], '中断3天后签到应重置为1');
    }

    // T-CHK-05: 签到必发奖励（食物或碎片）
    public function test_checkin_always_awards_something(): void
    {
        // 设为100%概率掉食物
        $this->createConfigItem('checkin_food_drop_rate', '100');
        $user = $this->createGameUser(['user_id' => 1]);

        $result = $this->service->checkin($user);

        $this->assertTrue($result['is_food_reward'], '100%概率应掉落食物');
        $this->assertContains($result['base_reward_type'], ['carrot', 'milk']);
        $this->assertGreaterThan(0, $user->food_carrot + $user->food_milk);
    }

    // T-CHK-06: 签到掉碎片（0%概率掉食物）
    public function test_checkin_drops_fragment_when_food_rate_zero(): void
    {
        $this->createConfigItem('checkin_food_drop_rate', '0');
        $user = $this->createGameUser(['user_id' => 1, 'mood' => 100]);

        $result = $this->service->checkin($user);

        $this->assertFalse($result['is_food_reward']);
        $this->assertContains($result['base_reward_type'], ['carrot', 'milk']);
        $this->assertGreaterThan(0, $user->food_carrot_fragments + $user->food_milk_fragments);
    }

    // T-CHK-07: 连续7天签到触发里程碑奖励（5碎片+1食物）
    public function test_milestone_7_days_awards_bonus(): void
    {
        $user = $this->createGameUser([
            'user_id' => 1,
            'consecutive_check_days' => 6,
            'last_active_date' => now()->subDay()->format('Y-m-d'),
        ]);

        $result = $this->service->checkin($user);

        $this->assertNotNull($result['milestone'], '连续7天应触发里程碑');
        $this->assertEquals(7, $result['milestone']['days']);
        $this->assertEquals(5, $result['milestone']['fragments'], '7天里程碑应发5碎片');
        $this->assertEquals(1, $result['milestone']['food'], '7天里程碑应发1食物');

        // 验证解锁里程碑动画
        $unlock = Unlock::where('user_id', 1)
            ->where('unlock_key', 'checkin_milestone_7')
            ->first();
        $this->assertNotNull($unlock, '应解锁7天签到里程碑动画');
    }

    // T-CHK-08: 里程碑不重复发放
    public function test_milestone_does_not_repeat(): void
    {
        // 预先插入7天里程碑解锁记录
        Unlock::create([
            'user_id' => 1,
            'unlock_type' => 'action',
            'unlock_key' => 'checkin_milestone_7',
            'unlock_name' => '已发放',
        ]);
        $user = $this->createGameUser([
            'user_id' => 1,
            'consecutive_check_days' => 6,
            'last_active_date' => now()->subDay()->format('Y-m-d'),
        ]);

        $result = $this->service->checkin($user);

        // milestone 应为 null（已发放过不再重复）
        $this->assertNull($result['milestone']);
    }

    // T-CHK-09: 30天里程碑奖励（20碎片+3食物）
    public function test_milestone_30_days_awards(): void
    {
        $user = $this->createGameUser([
            'user_id' => 1,
            'consecutive_check_days' => 29,
            'last_active_date' => now()->subDay()->format('Y-m-d'),
        ]);

        $result = $this->service->checkin($user);

        $this->assertNotNull($result['milestone']);
        $this->assertEquals(30, $result['milestone']['days']);
        $this->assertEquals(20, $result['milestone']['fragments']);
        $this->assertEquals(3, $result['milestone']['food']);
    }

    // T-CHK-10: 60天里程碑奖励（50碎片+5食物）
    public function test_milestone_60_days_awards(): void
    {
        $user = $this->createGameUser([
            'user_id' => 1,
            'consecutive_check_days' => 59,
            'last_active_date' => now()->subDay()->format('Y-m-d'),
        ]);

        $result = $this->service->checkin($user);

        $this->assertNotNull($result['milestone']);
        $this->assertEquals(60, $result['milestone']['days']);
        $this->assertEquals(50, $result['milestone']['fragments']);
        $this->assertEquals(5, $result['milestone']['food']);
    }

    // T-CHK-11: 100天里程碑奖励（100碎片+10食物）
    public function test_milestone_100_days_awards(): void
    {
        $user = $this->createGameUser([
            'user_id' => 1,
            'consecutive_check_days' => 99,
            'last_active_date' => now()->subDay()->format('Y-m-d'),
        ]);

        $result = $this->service->checkin($user);

        $this->assertNotNull($result['milestone']);
        $this->assertEquals(100, $result['milestone']['days']);
        $this->assertEquals(100, $result['milestone']['fragments']);
        $this->assertEquals(10, $result['milestone']['food']);
    }

    // T-CHK-12: 非里程碑天数（如15天）不触发里程碑
    public function test_non_milestone_day_no_bonus(): void
    {
        $user = $this->createGameUser([
            'user_id' => 1,
            'consecutive_check_days' => 14,
            'last_active_date' => now()->subDay()->format('Y-m-d'),
        ]);

        $result = $this->service->checkin($user);

        $this->assertNull($result['milestone'], '15天不是里程碑日，不应触发');
    }

    // T-CHK-13: 签到时触发懒计算衰减
    public function test_checkin_triggers_decay(): void
    {
        $user = $this->createGameUser([
            'user_id' => 1,
            'hunger' => 80,
            'last_active_at' => now()->subHours(3),
        ]);

        $this->service->checkin($user);

        $user->refresh();
        // 3小时衰减 = 3 × 5 = 15
        $this->assertEquals(65, $user->hunger, '签到应触发3小时衰减（80-15=65）');
    }
}
