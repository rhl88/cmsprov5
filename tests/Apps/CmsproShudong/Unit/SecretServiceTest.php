<?php

namespace Tests\Apps\CmsproShudong\Unit;

use App\Apps\CmsproShudong\Models\Category;
use App\Apps\CmsproShudong\Models\Secret;
use App\Apps\CmsproShudong\Services\SecretService;
use Tests\Apps\CmsproShudong\TestCase;

/**
 * 初爱树洞-树洞主体服务单元测试
 * 验证创建/过滤/审核/胶囊/删除/权限 10 个场景
 */
class SecretServiceTest extends TestCase
{
    private SecretService $service;
    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(SecretService::class);
        $this->category = Category::first();
    }

    public function test_visitor_can_create_anonymous_secret(): void
    {
        $secret = $this->service->create([
            'content' => '测试树洞内容',
            'category_id' => $this->category->id,
        ], [
            'visitor_id' => 'test-hash',
            'author_name' => '匿名同学#00001',
        ]);
        $this->assertDatabaseHas('app_cmspro_shudong_secrets', ['id' => $secret->id, 'content' => '测试树洞内容', 'is_anonymous' => 1]);
    }

    public function test_create_filters_banned_words(): void
    {
        config(['apps.cmspro.shudong.banned_words' => "垃圾"]);
        $secret = $this->service->create([
            'content' => '这是垃圾内容',
            'category_id' => $this->category->id,
        ], ['visitor_id' => 'h1', 'author_name' => 'a']);
        $this->assertEquals('这是**内容', $secret->content);
    }

    public function test_create_with_review_enabled_sets_pending(): void
    {
        config(['apps.cmspro.shudong.secret_review' => true]);
        $secret = $this->service->create([
            'content' => '需审核',
            'category_id' => $this->category->id,
        ], ['visitor_id' => 'h2', 'author_name' => 'b']);
        $this->assertEquals(0, $secret->audit_status); // 待审核
    }

    public function test_create_with_review_disabled_sets_approved(): void
    {
        config(['apps.cmspro.shudong.secret_review' => false]);
        $secret = $this->service->create([
            'content' => '免审核',
            'category_id' => $this->category->id,
        ], ['visitor_id' => 'h3', 'author_name' => 'c']);
        $this->assertEquals(1, $secret->audit_status); // 已通过
    }

    public function test_create_capsule_with_future_reveal_at(): void
    {
        $future = now()->addDay()->format('Y-m-d H:i:s');
        $secret = $this->service->create([
            'content' => '时间胶囊',
            'category_id' => $this->category->id,
            'reveal_at' => $future,
        ], ['visitor_id' => 'h4', 'author_name' => 'd']);
        $this->assertEquals(0, $secret->is_revealed); // 未公开
        $this->assertNotNull($secret->reveal_at);
    }

    public function test_audit_approve(): void
    {
        config(['apps.cmspro.shudong.secret_review' => true]);
        $secret = $this->service->create([
            'content' => '待审核内容',
            'category_id' => $this->category->id,
        ], ['visitor_id' => 'h5', 'author_name' => 'e']);
        $result = $this->service->audit($secret->id, 1, '通过', 1);
        $this->assertTrue($result);
        $this->assertEquals(1, Secret::find($secret->id)->audit_status);
    }

    public function test_audit_reject(): void
    {
        $secret = $this->service->create([
            'content' => '内容',
            'category_id' => $this->category->id,
        ], ['visitor_id' => 'h6', 'author_name' => 'f']);
        $this->service->audit($secret->id, 2, '违规', 1);
        $this->assertEquals(2, Secret::find($secret->id)->audit_status);
    }

    public function test_soft_delete(): void
    {
        $secret = $this->service->create([
            'content' => '删除测试',
            'category_id' => $this->category->id,
        ], ['visitor_id' => 'h7', 'author_name' => 'g']);
        $this->service->delete($secret->id);
        $this->assertEquals(0, Secret::find($secret->id)->status);
    }

    public function test_can_edit_by_user(): void
    {
        $secret = Secret::create([
            'category_id' => $this->category->id, 'content' => 'c', 'author_name' => 'a',
            'user_id' => 123, 'status' => 1, 'audit_status' => 1, 'is_revealed' => 1,
            'create_time' => now(), 'update_time' => now(),
        ]);
        $this->assertTrue($this->service->canEdit($secret, 123, null));
        $this->assertFalse($this->service->canEdit($secret, 456, null));
    }

    public function test_can_edit_by_visitor(): void
    {
        $secret = Secret::create([
            'category_id' => $this->category->id, 'content' => 'c', 'author_name' => 'a',
            'visitor_id' => 'vh-test', 'status' => 1, 'audit_status' => 1, 'is_revealed' => 1,
            'create_time' => now(), 'update_time' => now(),
        ]);
        $this->assertTrue($this->service->canEdit($secret, null, 'vh-test'));
        $this->assertFalse($this->service->canEdit($secret, null, 'wrong'));
    }
}
