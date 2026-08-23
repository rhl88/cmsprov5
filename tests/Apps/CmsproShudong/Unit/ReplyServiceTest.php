<?php

namespace Tests\Apps\CmsproShudong\Unit;

use App\Apps\CmsproShudong\Models\Category;
use App\Apps\CmsproShudong\Models\Secret;
use App\Apps\CmsproShudong\Services\ReplyService;
use Tests\Apps\CmsproShudong\TestCase;

/**
 * 初爱树洞-回应服务单元测试
 * 验证 create / delete 4 个场景：
 * - 创建回应递增 secret.reply_count
 * - 创建时过滤敏感词
 * - 删除回应递减 reply_count
 * - 开启审核时 audit_status 为待审
 */
class ReplyServiceTest extends TestCase
{
    private ReplyService $service;
    private Secret $secret;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(ReplyService::class);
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

    public function test_create_reply_increments_secret_count(): void
    {
        $reply = $this->service->create([
            'secret_id' => $this->secret->id,
            'content' => '回应内容',
        ], ['visitor_id' => 'vh', 'author_name' => 'b']);

        $this->assertEquals(1, Secret::find($this->secret->id)->reply_count);
        $this->assertDatabaseHas('app_cmspro_shudong_replies', ['id' => $reply->id]);
    }

    public function test_create_filters_banned_words(): void
    {
        config(['apps.cmspro.shudong.banned_words' => "垃圾"]);

        $reply = $this->service->create([
            'secret_id' => $this->secret->id,
            'content' => '这是垃圾回应',
        ], ['visitor_id' => 'vh', 'author_name' => 'b']);

        $this->assertEquals('这是**回应', $reply->content);
    }

    public function test_delete_reply_decrements_count(): void
    {
        $reply = $this->service->create([
            'secret_id' => $this->secret->id,
            'content' => '回应',
        ], ['visitor_id' => 'vh', 'author_name' => 'b']);

        $this->service->delete($reply->id);

        $this->assertEquals(0, Secret::find($this->secret->id)->reply_count);
    }

    public function test_create_with_review_enabled_sets_pending(): void
    {
        config(['apps.cmspro.shudong.reply_review' => true]);

        $reply = $this->service->create([
            'secret_id' => $this->secret->id,
            'content' => '需审核',
        ], ['visitor_id' => 'vh', 'author_name' => 'b']);

        $this->assertEquals(0, $reply->audit_status);
    }
}
