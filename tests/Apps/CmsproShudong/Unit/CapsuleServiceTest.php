<?php

namespace Tests\Apps\CmsproShudong\Unit;

use App\Apps\CmsproShudong\Models\Category;
use App\Apps\CmsproShudong\Models\Secret;
use App\Apps\CmsproShudong\Services\CapsuleService;
use Tests\Apps\CmsproShudong\TestCase;

/**
 * 初爱树洞-时间胶囊服务单元测试
 * 验证到期公开/跳过未来/跳过已公开/跳过已删除 4 个场景
 */
class CapsuleServiceTest extends TestCase
{
    private CapsuleService $service;
    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(CapsuleService::class);
        $this->category = Category::first();
    }

    private function createCapsule(array $overrides = []): Secret
    {
        return Secret::create(array_merge([
            'category_id' => $this->category->id,
            'content' => '胶囊',
            'author_name' => 'a',
            'is_revealed' => 0,
            'reveal_at' => now()->subMinute(), // 已到期
            'status' => 1,
            'audit_status' => 1,
            'create_time' => now(),
            'update_time' => now(),
        ], $overrides));
    }

    public function test_reveal_due_capsules(): void
    {
        $this->createCapsule();
        $count = $this->service->revealDue();
        $this->assertEquals(1, $count);
    }

    public function test_skip_future_capsules(): void
    {
        $this->createCapsule(['reveal_at' => now()->addDay()]);
        $count = $this->service->revealDue();
        $this->assertEquals(0, $count);
    }

    public function test_skip_already_revealed(): void
    {
        $this->createCapsule(['is_revealed' => 1]);
        $count = $this->service->revealDue();
        $this->assertEquals(0, $count);
    }

    public function test_skip_deleted_capsules(): void
    {
        $this->createCapsule(['status' => 0]);
        $count = $this->service->revealDue();
        $this->assertEquals(0, $count);
    }
}
