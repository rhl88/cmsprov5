<?php

namespace Tests\Unit\CmsproRabbitmath;

use App\Apps\CmsproRabbitmath\Models\GameUser;
use App\Apps\CmsproRabbitmath\Services\RabbitService;

/**
 * 4状态电子宠物单元测试
 * 覆盖子系统B：状态衰减懒计算 + 全手势互动（摸头/抱抱/洗澡/亲吻/抚摸/举高高）
 */
class PetInteractionTest extends RabbitmathTestCase
{
    protected RabbitService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createDefaultConfigs();
        $this->service = new RabbitService();
    }

    // ========== 状态衰减懒计算 ==========

    // T-DEC-01: 首次访问初始化 last_active_at，不衰减
    public function test_first_access_initializes_last_active_at(): void
    {
        $user = $this->createGameUser([
            'user_id' => 1,
            'hunger' => 80,
            'last_active_at' => null,
        ]);

        $this->service->applyDecay($user);

        $user->refresh();
        $this->assertNotNull($user->last_active_at, '首次访问应初始化时间');
        $this->assertEquals(80, $user->hunger, '首次访问不应衰减');
    }

    // T-DEC-02: 不足1小时不衰减
    public function test_under_one_hour_no_decay(): void
    {
        $user = $this->createGameUser([
            'user_id' => 1,
            'hunger' => 80,
            'mood' => 80,
            'cleanliness' => 80,
            'fatigue' => 50,
            'last_active_at' => now()->subMinutes(30),
        ]);

        $this->service->applyDecay($user);

        $user->refresh();
        $this->assertEquals(80, $user->hunger, '30分钟不应衰减');
        $this->assertEquals(80, $user->mood);
        $this->assertEquals(80, $user->cleanliness);
        $this->assertEquals(50, $user->fatigue);
    }

    // T-DEC-03: 3小时衰减正确（hunger 80-15=65）
    public function test_three_hours_decay_hunger(): void
    {
        $user = $this->createGameUser([
            'user_id' => 1,
            'hunger' => 80,
            'mood' => 80,
            'cleanliness' => 80,
            'fatigue' => 50,
            'last_active_at' => now()->subHours(3),
        ]);

        $this->service->applyDecay($user);

        $user->refresh();
        // hunger 3×5=15, 80-15=65
        $this->assertEquals(65, $user->hunger);
        // mood 3×3=9, 80-9=71
        $this->assertEquals(71, $user->mood);
        // cleanliness 3×2=6, 80-6=74
        $this->assertEquals(74, $user->cleanliness);
        // fatigue 3×10=30, 50-30=20（疲劳度恢复）
        $this->assertEquals(20, $user->fatigue);
    }

    // T-DEC-04: 衰减不会低于0
    public function test_decay_does_not_go_below_zero(): void
    {
        $user = $this->createGameUser([
            'user_id' => 1,
            'hunger' => 5,
            'mood' => 3,
            'cleanliness' => 2,
            'fatigue' => 5,
            'last_active_at' => now()->subHours(10),
        ]);

        $this->service->applyDecay($user);

        $user->refresh();
        $this->assertEquals(0, $user->hunger, '饱腹度最低为0');
        $this->assertEquals(0, $user->mood, '心情值最低为0');
        $this->assertEquals(0, $user->cleanliness, '清洁度最低为0');
        $this->assertEquals(0, $user->fatigue, '疲劳度最低为0');
    }

    // T-DEC-05: 清洁度低于阈值时心情衰减×2
    public function test_low_cleanliness_doubles_mood_decay(): void
    {
        // cleanliness_dirty_threshold = 30
        $user = $this->createGameUser([
            'user_id' => 1,
            'mood' => 80,
            'cleanliness' => 20, // 低于阈值30
            'last_active_at' => now()->subHours(2),
        ]);

        $this->service->applyDecay($user);

        $user->refresh();
        // mood 2×3×2=12（速率×2）, 80-12=68
        $this->assertEquals(68, $user->mood, '清洁度低于阈值时心情衰减应×2');
    }

    // ========== 摸头互动 ==========

    // T-INT-01: 摸头恢复心情值15
    public function test_pet_increases_mood(): void
    {
        $user = $this->createGameUser(['user_id' => 1, 'mood' => 50]);

        $result = $this->service->pet($user);

        $this->assertEquals('pet', $result['action']);
        $this->assertEquals(15, $result['mood_gain']);
        $this->assertEquals(65, $result['mood']);
        $this->assertEquals(5, $result['cooldown']);
        $user->refresh();
        $this->assertEquals(65, $user->mood);
    }

    // T-INT-02: 摸头心情值不超过100
    public function test_pet_mood_caps_at_100(): void
    {
        $user = $this->createGameUser(['user_id' => 1, 'mood' => 95]);

        $result = $this->service->pet($user);

        $this->assertEquals(100, $result['mood'], '心情值上限100');
        $user->refresh();
        $this->assertEquals(100, $user->mood);
    }

    // ========== 抱抱互动 ==========

    // T-INT-03: 抱抱恢复心情+降低疲劳
    public function test_hug_increases_mood_and_reduces_fatigue(): void
    {
        $user = $this->createGameUser(['user_id' => 1, 'mood' => 50, 'fatigue' => 40]);

        $result = $this->service->hug($user);

        $this->assertEquals('hug', $result['action']);
        $this->assertEquals(20, $result['mood_gain']);
        $this->assertEquals(10, $result['fatigue_reduce']);
        $this->assertEquals(70, $result['mood']);
        $this->assertEquals(30, $result['fatigue']);
    }

    // T-INT-04: 抱抱疲劳度不低于0
    public function test_hug_fatigue_floor_zero(): void
    {
        $user = $this->createGameUser(['user_id' => 1, 'fatigue' => 5]);

        $result = $this->service->hug($user);

        $this->assertEquals(0, $result['fatigue'], '疲劳度下限0');
    }

    // ========== 洗澡互动 ==========

    // T-INT-05: 洗澡恢复清洁度50
    public function test_bath_increases_cleanliness(): void
    {
        $user = $this->createGameUser(['user_id' => 1, 'cleanliness' => 30]);

        $result = $this->service->bath($user);

        $this->assertEquals('bath', $result['action']);
        $this->assertEquals(50, $result['cleanliness_gain']);
        $this->assertEquals(80, $result['cleanliness']);
        $this->assertEquals(30, $result['cooldown']);
        $user->refresh();
        $this->assertEquals(80, $user->cleanliness);
    }

    // T-INT-06: 洗澡清洁度上限100
    public function test_bath_cleanliness_caps_at_100(): void
    {
        $user = $this->createGameUser(['user_id' => 1, 'cleanliness' => 80]);

        $result = $this->service->bath($user);

        $this->assertEquals(100, $result['cleanliness']);
    }

    // ========== 亲吻互动 ==========

    // T-INT-07: 亲吻恢复心情25
    public function test_kiss_increases_mood_25(): void
    {
        $user = $this->createGameUser(['user_id' => 1, 'mood' => 50]);

        $result = $this->service->kiss($user);

        $this->assertEquals('kiss', $result['action']);
        $this->assertEquals(25, $result['mood_gain']);
        $this->assertEquals(75, $result['mood']);
        $this->assertEquals(15, $result['cooldown']);
    }

    // ========== 抚摸互动（长按，无冷却） ==========

    // T-INT-08: 抚摸恢复心情5，冷却0
    public function test_stroke_increases_mood_5_no_cooldown(): void
    {
        $user = $this->createGameUser(['user_id' => 1, 'mood' => 50]);

        $result = $this->service->stroke($user);

        $this->assertEquals('stroke', $result['action']);
        $this->assertEquals(5, $result['mood_gain']);
        $this->assertEquals(55, $result['mood']);
        $this->assertEquals(0, $result['cooldown'], '抚摸无冷却');
    }

    // ========== 举高高互动（多点触控） ==========

    // T-INT-09: 举高高恢复心情30+降低疲劳15
    public function test_lift_increases_mood_and_reduces_fatigue(): void
    {
        $user = $this->createGameUser(['user_id' => 1, 'mood' => 50, 'fatigue' => 40]);

        $result = $this->service->lift($user);

        $this->assertEquals('lift', $result['action']);
        $this->assertEquals(30, $result['mood_gain']);
        $this->assertEquals(15, $result['fatigue_reduce']);
        $this->assertEquals(80, $result['mood']);
        $this->assertEquals(25, $result['fatigue']);
        $this->assertEquals(60, $result['cooldown']);
    }

    // T-INT-10: 互动触发懒计算衰减
    public function test_interaction_triggers_decay(): void
    {
        $user = $this->createGameUser([
            'user_id' => 1,
            'hunger' => 80,
            'last_active_at' => now()->subHours(2),
        ]);

        $this->service->pet($user);

        $user->refresh();
        // 2小时衰减 = 2×5 = 10, 80-10=70
        $this->assertEquals(70, $user->hunger, '互动应触发2小时衰减');
    }

    // ========== 喂食恢复饱腹度 ==========

    // T-FEED-01: 喂食恢复饱腹度30
    public function test_feed_restores_hunger(): void
    {
        $user = $this->createGameUser([
            'user_id' => 1,
            'food_carrot' => 5,
            'hunger' => 50,
        ]);

        $result = $this->service->feed($user, 'carrot');

        $this->assertArrayNotHasKey('error', $result);
        $this->assertEquals(80, $result['hunger'], '50+30=80');
        $user->refresh();
        $this->assertEquals(80, $user->hunger);
    }

    // T-FEED-02: 喂食饱腹度上限100
    public function test_feed_hunger_caps_at_100(): void
    {
        $user = $this->createGameUser([
            'user_id' => 1,
            'food_carrot' => 5,
            'hunger' => 90,
        ]);

        $result = $this->service->feed($user, 'carrot');

        $this->assertEquals(100, $result['hunger'], '饱腹度上限100');
    }
}
