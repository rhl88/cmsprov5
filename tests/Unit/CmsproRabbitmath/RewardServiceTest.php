<?php

namespace Tests\Unit\CmsproRabbitmath;

use App\Apps\CmsproRabbitmath\Models\GameUser;
use App\Apps\CmsproRabbitmath\Models\Unlock;
use App\Apps\CmsproRabbitmath\Services\RewardService;
use Illuminate\Database\QueryException;

/**
 * RewardService 单元测试 —— 奖励与兑换
 */
class RewardServiceTest extends RabbitmathTestCase
{
    protected RewardService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createDefaultConfigs();
        $this->service = new RewardService();
    }

    // ========== exchangeFood ==========

    // T-REW-01: 食物足够时兑换成功（消耗30，胡萝卜优先）
    public function test_exchange_food_success(): void
    {
        $user = $this->createGameUser([
            'user_id' => 1,
            'food_carrot' => 20,
            'food_milk' => 20,
        ]);

        $result = $this->service->exchangeFood($user, 'clothing_hat');

        $this->assertArrayNotHasKey('error', $result);
        $this->assertArrayHasKey('item_name', $result);
        $this->assertEquals('小帽子服饰', $result['item_name']);

        $user->refresh();
        // 消耗30食物，胡萝卜20全用完+牛奶消耗10
        $this->assertEquals(0, $user->food_carrot, '胡萝卜应全部消耗');
        $this->assertEquals(10, $user->food_milk, '牛奶应剩余10');
    }

    // T-REW-02: 食物不足时兑换失败
    public function test_exchange_food_insufficient(): void
    {
        $user = $this->createGameUser([
            'user_id' => 1,
            'food_carrot' => 5,
            'food_milk' => 0,
        ]);

        $result = $this->service->exchangeFood($user, 'clothing_hat');

        $this->assertArrayHasKey('error', $result);
        $this->assertStringContainsString('食物', $result['error']);
    }

    // T-REW-03: 重复兑换触发数据库唯一约束异常
    public function test_exchange_food_duplicate_throws_exception(): void
    {
        $user = $this->createGameUser([
            'user_id' => 1,
            'food_carrot' => 50,
            'food_milk' => 50,
        ]);

        // 首次兑换成功
        $result = $this->service->exchangeFood($user, 'clothing_hat');
        $this->assertArrayNotHasKey('error', $result);
        $this->assertArrayHasKey('item_name', $result);

        $user->refresh();

        // 再次兑换同一物品，unlocks 表唯一约束应抛出 QueryException
        $this->expectException(QueryException::class);
        $this->service->exchangeFood($user, 'clothing_hat');
    }

    // T-REW-04: 胡萝卜不足时自动用牛奶补足
    public function test_exchange_food_priority_carrot(): void
    {
        $user = $this->createGameUser([
            'user_id' => 1,
            'food_carrot' => 10,
            'food_milk' => 30,
        ]);

        $result = $this->service->exchangeFood($user, 'clothing_hat'); // 需要30食物

        $this->assertArrayNotHasKey('error', $result);
        $user->refresh();
        $this->assertEquals(0, $user->food_carrot, '胡萝卜应优先用完');
        $this->assertEquals(10, $user->food_milk, '牛奶应消耗20份，剩余10');
    }

    // T-REW-05: 无效物品标识
    public function test_exchange_food_invalid_item(): void
    {
        $user = $this->createGameUser([
            'user_id' => 1,
            'food_carrot' => 100,
        ]);

        $result = $this->service->exchangeFood($user, 'invalid_item');

        $this->assertArrayHasKey('error', $result);
        $this->assertStringContainsString('不存在', $result['error']);
    }

    // ========== checkConsecutiveCheckReward ==========

    // T-REW-06: 连续打卡7天获得摇耳朵和转圈奖励
    public function test_consecutive_check_reward_at_7_days(): void
    {
        $user = $this->createGameUser([
            'user_id' => 1,
            'consecutive_check_days' => 7,
        ]);

        $result = $this->service->checkConsecutiveCheckReward($user);

        $this->assertNotNull($result);
        $this->assertArrayHasKey('unlocks', $result);
        $this->assertCount(2, $result['unlocks']);

        // 应已解锁 shake_ear
        $unlock = Unlock::where('user_id', 1)
            ->where('unlock_type', 'action')
            ->where('unlock_key', 'shake_ear')
            ->first();
        $this->assertNotNull($unlock, 'shake_ear 应已解锁');

        // 应已解锁 spin_around
        $unlock2 = Unlock::where('user_id', 1)
            ->where('unlock_type', 'action')
            ->where('unlock_key', 'spin_around')
            ->first();
        $this->assertNotNull($unlock2, 'spin_around 应已解锁');
    }

    // T-REW-07: 连续打卡不足7天不触发
    public function test_consecutive_check_no_reward_before_7(): void
    {
        $user = $this->createGameUser([
            'user_id' => 1,
            'consecutive_check_days' => 3,
        ]);

        $result = $this->service->checkConsecutiveCheckReward($user);

        $this->assertNull($result);

        // 验证未创建任何解锁记录
        $unlockCount = Unlock::where('user_id', 1)->count();
        $this->assertEquals(0, $unlockCount);
    }

    // T-REW-08: 已解锁后再次触发不重复创建
    public function test_consecutive_check_reward_no_duplicate(): void
    {
        $user = $this->createGameUser([
            'user_id' => 1,
            'consecutive_check_days' => 7,
        ]);

        // 首次触发
        $result1 = $this->service->checkConsecutiveCheckReward($user);
        $this->assertNotNull($result1);

        // 再次触发
        $result2 = $this->service->checkConsecutiveCheckReward($user);
        $this->assertNull($result2, '已解锁后应返回 null');

        // 验证只有一组解锁记录
        $unlockCount = Unlock::where('user_id', 1)->count();
        $this->assertEquals(2, $unlockCount);
    }
}
