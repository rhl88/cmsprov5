<?php

namespace Tests\Apps\CmsproShudong\Unit;

use App\Apps\CmsproShudong\Models\Category;
use App\Apps\CmsproShudong\Models\Secret;
use App\Apps\CmsproShudong\Services\HugService;
use Tests\Apps\CmsproShudong\TestCase;

/**
 * 初爱树洞-抱抱服务单元测试
 * 验证 toggle / hasHugged 5 个场景：
 * - 访客抱抱递增计数
 * - 同一身份重复抱抱为取消
 * - 不同身份独立抱抱
 * - 取消抱抱递减计数
 * - hasHugged 查询
 */
class HugServiceTest extends TestCase
{
    private HugService $service;
    private Secret $secret;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(HugService::class);
        $category = Category::first();
        $this->secret = Secret::create([
            'category_id' => $category->id,
            'content' => 'c',
            'author_name' => 'a',
            'status' => 1,
            'audit_status' => 1,
            'is_revealed' => 1,
            'create_time' => now(),
            'update_time' => now(),
        ]);
    }

    public function test_visitor_can_hug_secret(): void
    {
        $result = $this->service->toggle('secret', $this->secret->id, null, 'vh-1');

        $this->assertTrue($result['hugged']);
        $this->assertEquals(1, Secret::find($this->secret->id)->hug_count);
    }

    public function test_one_user_cannot_hug_twice(): void
    {
        $this->service->toggle('secret', $this->secret->id, 123, null);
        $result = $this->service->toggle('secret', $this->secret->id, 123, null);

        // 第二次调用为取消
        $this->assertFalse($result['hugged']);
        $this->assertEquals(0, Secret::find($this->secret->id)->hug_count);
    }

    public function test_different_users_can_hug_independently(): void
    {
        $this->service->toggle('secret', $this->secret->id, 1, null);
        $this->service->toggle('secret', $this->secret->id, 2, null);

        $this->assertEquals(2, Secret::find($this->secret->id)->hug_count);
    }

    public function test_toggle_off_decrements_count(): void
    {
        $this->service->toggle('secret', $this->secret->id, null, 'vh-2');
        $this->service->toggle('secret', $this->secret->id, null, 'vh-2');

        $this->assertEquals(0, Secret::find($this->secret->id)->hug_count);
    }

    public function test_has_hugged_check(): void
    {
        $this->service->toggle('secret', $this->secret->id, 456, null);

        $this->assertTrue($this->service->hasHugged('secret', $this->secret->id, 456, null));
        $this->assertFalse($this->service->hasHugged('secret', $this->secret->id, 789, null));
    }
}
