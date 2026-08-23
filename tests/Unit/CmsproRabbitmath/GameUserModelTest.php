<?php

namespace Tests\Unit\CmsproRabbitmath;

use App\Apps\CmsproRabbitmath\Models\GameUser;
use App\Apps\CmsproRabbitmath\Models\StageRecord;

/**
 * GameUser 模型单元测试
 */
class GameUserModelTest extends RabbitmathTestCase
{
    // ========== findOrCreate 测试 ==========

    // T-USER-01: findOrCreate 创建新用户
    public function test_find_or_create_creates_new_user(): void
    {
        $user = GameUser::findOrCreate(1);

        $this->assertNotNull($user);
        $this->assertEquals(1, $user->user_id);
        $this->assertEquals(1, $user->current_stage);
        $this->assertEquals(200, $user->current_weight);
        $this->assertEquals(1, $user->current_bank_level);
        $this->assertEquals(10, $user->current_time_limit);
        $this->assertEquals(0, $user->consecutive_pass_rounds);
        $this->assertEquals(0, $user->food_carrot);
        $this->assertEquals(0, $user->food_milk);
        $this->assertEquals(1, $user->status);
    }

    // T-USER-02: findOrCreate 创建时生成初始阶段记录
    public function test_find_or_create_creates_initial_stage_record(): void
    {
        $user = GameUser::findOrCreate(1);

        $stageRecord = StageRecord::where('user_id', 1)->where('stage', 1)->first();
        $this->assertNotNull($stageRecord);
        $this->assertEquals(200, $stageRecord->start_weight);
        $this->assertEquals(0, $stageRecord->is_completed);
    }

    // T-USER-03: findOrCreate 重复调用返回同一用户
    public function test_find_or_create_returns_existing_user(): void
    {
        $user1 = GameUser::findOrCreate(1);
        $user2 = GameUser::findOrCreate(1);

        $this->assertEquals($user1->id, $user2->id);
        $this->assertEquals(1, GameUser::count());
    }

    // T-USER-04: findOrCreate 多用户不冲突
    public function test_find_or_create_multiple_users(): void
    {
        $user1 = GameUser::findOrCreate(1);
        $user2 = GameUser::findOrCreate(2);

        $this->assertEquals(2, GameUser::count());
        $this->assertNotEquals($user1->id, $user2->id);
    }

    // ========== 阶段名称 ==========

    // T-USER-05: getStageName 返回正确名称
    public function test_get_stage_name(): void
    {
        $user = $this->createGameUser(['current_stage' => 1]);
        $this->assertEquals('绒球奶兔', $user->getStageName());

        $user->current_stage = 6;
        $this->assertEquals('亚青年兔', $user->getStageName());

        $user->current_stage = 18;
        $this->assertEquals('完全成年兔', $user->getStageName());
    }

    // T-USER-06: getStageName 未知阶段返回默认值
    public function test_get_stage_name_unknown(): void
    {
        $user = $this->createGameUser(['current_stage' => 99]);
        $this->assertEquals('未知', $user->getStageName());
    }

    // ========== 题库等级 ==========

    // T-USER-07: getBankLevelDesc 返回正确描述
    public function test_get_bank_level_desc(): void
    {
        $user = $this->createGameUser(['current_bank_level' => 1]);
        $this->assertEquals('20以内加减法', $user->getBankLevelDesc());

        $user->current_bank_level = 2;
        $this->assertEquals('50以内加减混合', $user->getBankLevelDesc());

        $user->current_bank_level = 3;
        $this->assertEquals('100以内进退位加减法', $user->getBankLevelDesc());
    }

    // T-USER-08: getBankLevelForStage 阶段匹配正确题库
    public function test_get_bank_level_for_stage(): void
    {
        $this->assertEquals(1, GameUser::getBankLevelForStage(1));
        $this->assertEquals(1, GameUser::getBankLevelForStage(6));
        $this->assertEquals(2, GameUser::getBankLevelForStage(7));
        $this->assertEquals(2, GameUser::getBankLevelForStage(12));
        $this->assertEquals(3, GameUser::getBankLevelForStage(13));
        $this->assertEquals(3, GameUser::getBankLevelForStage(18));
    }

    // ========== 增重计算 ==========

    // T-USER-09: getWeightPerFood 幼兔期每份+2g
    public function test_weight_per_food_young_rabbit(): void
    {
        $this->assertEquals(2, GameUser::getWeightPerFood(1));
        $this->assertEquals(2, GameUser::getWeightPerFood(6));
    }

    // T-USER-10: getWeightPerFood 青年期每份+1g
    public function test_weight_per_food_teen_rabbit(): void
    {
        $this->assertEquals(1, GameUser::getWeightPerFood(7));
        $this->assertEquals(1, GameUser::getWeightPerFood(12));
    }

    // T-USER-11: getWeightPerFood 成年期特殊处理
    public function test_weight_per_food_adult_rabbit(): void
    {
        $this->assertEquals(0, GameUser::getWeightPerFood(13));
        $this->assertEquals(0, GameUser::getWeightPerFood(18));
    }

    // T-USER-12: isAdultStage 成年期判断
    public function test_is_adult_stage(): void
    {
        $this->assertFalse(GameUser::isAdultStage(6));
        $this->assertFalse(GameUser::isAdultStage(12));
        $this->assertTrue(GameUser::isAdultStage(13));
        $this->assertTrue(GameUser::isAdultStage(18));
    }

    // ========== 阶段名称映射完整性 ==========

    // T-USER-13: 阶段名称映射覆盖1-18
    public function test_stage_names_complete(): void
    {
        for ($i = 1; $i <= 18; $i++) {
            $this->assertArrayHasKey($i, GameUser::$stageNames, "阶段 $i 缺少名称映射");
            $this->assertNotEmpty(GameUser::$stageNames[$i]);
        }
    }

    // T-USER-14: 题库等级描述覆盖1-3
    public function test_bank_level_desc_complete(): void
    {
        for ($i = 1; $i <= 3; $i++) {
            $this->assertArrayHasKey($i, GameUser::$bankLevelDesc, "题库 $i 缺少描述");
            $this->assertNotEmpty(GameUser::$bankLevelDesc[$i]);
        }
    }
}
