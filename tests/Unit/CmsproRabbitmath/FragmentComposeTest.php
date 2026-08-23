<?php

namespace Tests\Unit\CmsproRabbitmath;

use App\Apps\CmsproRabbitmath\Models\GameUser;
use App\Apps\CmsproRabbitmath\Services\RabbitService;

/**
 * 碎片合成食物单元测试
 * 覆盖子系统A：N个同类碎片合成1份食物
 */
class FragmentComposeTest extends RabbitmathTestCase
{
    protected RabbitService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createDefaultConfigs();
        $this->service = new RabbitService();
    }

    // T-CMP-01: 5个胡萝卜碎片合成1份胡萝卜
    public function test_compose_carrot_success(): void
    {
        $user = $this->createGameUser([
            'user_id' => 1,
            'food_carrot' => 0,
            'food_carrot_fragments' => 5,
        ]);

        $result = $this->service->compose($user, 'carrot');

        $this->assertArrayNotHasKey('error', $result);
        $this->assertEquals('carrot', $result['food_type']);
        $this->assertEquals(5, $result['fragments_used']);
        $this->assertEquals(0, $result['food_carrot_fragments'], '合成后碎片应清零');
        $this->assertEquals(1, $result['food_carrot'], '合成后胡萝卜+1');

        $user->refresh();
        $this->assertEquals(0, $user->food_carrot_fragments);
        $this->assertEquals(1, $user->food_carrot);
    }

    // T-CMP-02: 5个牛奶碎片合成1份牛奶
    public function test_compose_milk_success(): void
    {
        $user = $this->createGameUser([
            'user_id' => 1,
            'food_milk' => 0,
            'food_milk_fragments' => 5,
        ]);

        $result = $this->service->compose($user, 'milk');

        $this->assertArrayNotHasKey('error', $result);
        $this->assertEquals('milk', $result['food_type']);
        $this->assertEquals(0, $user->food_milk_fragments);
        $this->assertEquals(1, $user->food_milk);
    }

    // T-CMP-03: 碎片不足时无法合成
    public function test_compose_insufficient_fragments(): void
    {
        $user = $this->createGameUser([
            'user_id' => 1,
            'food_carrot_fragments' => 3,
        ]);

        $result = $this->service->compose($user, 'carrot');

        $this->assertArrayHasKey('error', $result);
        $this->assertStringContainsString('胡萝卜碎片不足', $result['error']);
        $this->assertStringContainsString('还差2', $result['error']);
        $user->refresh();
        $this->assertEquals(3, $user->food_carrot_fragments, '碎片不应变化');
    }

    // T-CMP-04: 刚好碎片数量等于合成所需时成功
    public function test_compose_exact_fragments(): void
    {
        $user = $this->createGameUser([
            'user_id' => 1,
            'food_carrot_fragments' => 5,
            'food_carrot' => 2,
        ]);

        $result = $this->service->compose($user, 'carrot');

        $this->assertArrayNotHasKey('error', $result);
        $this->assertEquals(3, $user->food_carrot, '原有2份+合成1份=3份');
        $this->assertEquals(0, $user->food_carrot_fragments);
    }

    // T-CMP-05: 多余碎片合成后保留剩余
    public function test_compose_keeps_remainder(): void
    {
        $user = $this->createGameUser([
            'user_id' => 1,
            'food_carrot_fragments' => 12, // 12 - 5 = 7
        ]);

        $result = $this->service->compose($user, 'carrot');

        $this->assertArrayNotHasKey('error', $result);
        $this->assertEquals(7, $user->food_carrot_fragments, '12-5=7个碎片应保留');
        $this->assertEquals(1, $user->food_carrot);
    }

    // T-CMP-06: 无效的食物类型返回错误
    public function test_compose_invalid_food_type(): void
    {
        $user = $this->createGameUser(['user_id' => 1]);

        $result = $this->service->compose($user, 'grass');

        $this->assertArrayHasKey('error', $result);
        $this->assertEquals('无效的食物类型', $result['error']);
    }

    // T-CMP-07: 自定义碎片合成数（如3个碎片合成1份）
    public function test_compose_custom_fragments_per_food(): void
    {
        $this->createConfigItem('fragments_per_food', '3');
        $user = $this->createGameUser([
            'user_id' => 1,
            'food_carrot_fragments' => 3,
        ]);

        $result = $this->service->compose($user, 'carrot');

        $this->assertArrayNotHasKey('error', $result);
        $this->assertEquals(3, $result['fragments_used'], '应使用3个碎片合成');
        $this->assertEquals(0, $user->food_carrot_fragments);
        $this->assertEquals(1, $user->food_carrot);
    }

    // T-CMP-08: 合成返回完整数据结构
    public function test_compose_returns_full_structure(): void
    {
        $user = $this->createGameUser([
            'user_id' => 1,
            'food_carrot_fragments' => 5,
        ]);

        $result = $this->service->compose($user, 'carrot');

        $this->assertArrayHasKey('food_type', $result);
        $this->assertArrayHasKey('fragments_used', $result);
        $this->assertArrayHasKey('food_carrot_fragments', $result);
        $this->assertArrayHasKey('food_milk_fragments', $result);
        $this->assertArrayHasKey('food_carrot', $result);
        $this->assertArrayHasKey('food_milk', $result);
        $this->assertArrayHasKey('message', $result);
        $this->assertStringContainsString('合成成功', $result['message']);
    }

    // T-CMP-09: 合成牛奶碎片不足错误信息正确
    public function test_compose_milk_insufficient_message(): void
    {
        $user = $this->createGameUser([
            'user_id' => 1,
            'food_milk_fragments' => 2,
        ]);

        $result = $this->service->compose($user, 'milk');

        $this->assertArrayHasKey('error', $result);
        $this->assertStringContainsString('牛奶碎片不足', $result['error']);
        $this->assertStringContainsString('还差3', $result['error']);
    }
}
