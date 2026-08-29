<?php

namespace Tests\Unit\CmsproForum;

use App\Apps\CmsproForum\Models\Category;
use App\Apps\CmsproForum\Models\Reply;
use App\Apps\CmsproForum\Models\Topic;
use App\Apps\CmsproForum\Services\ReplyService;
use App\Models\User;

/**
 * ReplyService 单元测试
 *
 * 测试清单：
 * - R-SVC-01: 创建回复（无审核）
 * - R-SVC-02: 创建回复（需审核）
 * - R-SVC-03: 创建回复时敏感词过滤
 * - R-SVC-04: 创建回复时更新帖子计数和最后回复信息
 * - R-SVC-05: 创建回复时更新版块回复计数
 * - R-SVC-06: 帖子已关闭时无法回复
 * - R-SVC-07: 帖子不存在时无法回复
 * - R-SVC-08: 更新回复（作者本人）
 * - R-SVC-09: 更新回复（非作者拒绝）
 * - R-SVC-10: 删除回复
 * - R-SVC-11: 删除回复时更新帖子回复计数
 * - R-SVC-12: 删除回复时删除子回复
 * - R-SVC-13: 采纳最佳回复（帖子作者）
 * - R-SVC-14: 采纳最佳回复（非作者拒绝）
 * - R-SVC-15: 采纳最佳回复时取消旧的最佳回复
 * - R-SVC-16: 审核回复
 * - R-SVC-17: 获取回复列表
 */
class ReplyServiceTest extends ForumTestCase
{
    private ReplyService $service;

    private User $user;

    private Category $category;

    private Topic $topic;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new ReplyService;
        $this->user = $this->createUser();
        $this->category = $this->createCategory();
        $this->topic = $this->createTopic([
            'user_id' => $this->user->id,
            'category_id' => $this->category->id,
        ]);
    }

    // R-SVC-01: 创建回复（无审核）
    public function test_create_reply_without_review(): void
    {
        $result = $this->service->createReply($this->user->id, $this->topic->id, [
            'content' => '这是一条测试回复',
        ]);

        $this->assertEquals(0, $result['code']);
        $this->assertEquals('回复成功', $result['message']);
        $this->assertEquals(1, $result['data']['status']);
        $this->assertDatabaseHas('app_cmspro_forum_replies', [
            'topic_id' => $this->topic->id,
            'user_id' => $this->user->id,
            'content' => '这是一条测试回复',
        ]);
    }

    // R-SVC-02: 创建回复（需审核）
    public function test_create_reply_with_review(): void
    {
        $this->createConfigItem('reply_review', '1', 'switch');

        $result = $this->service->createReply($this->user->id, $this->topic->id, [
            'content' => '需要审核的回复',
        ]);

        $this->assertEquals(0, $result['code']);
        $this->assertEquals('回复已提交，等待审核', $result['message']);
        $this->assertEquals(0, $result['data']['status']);
    }

    // R-SVC-03: 创建回复时敏感词过滤
    public function test_create_reply_filters_banned_words(): void
    {
        $this->createConfigItem('banned_words', "脏话\n敏感词", 'textarea');

        $result = $this->service->createReply($this->user->id, $this->topic->id, [
            'content' => '包含脏话的回复',
        ]);

        $this->assertEquals(0, $result['code']);
        $this->assertEquals('包含***的回复', $result['data']['content']);
    }

    // R-SVC-04: 创建回复时更新帖子计数和最后回复信息
    public function test_create_reply_updates_topic_stats(): void
    {
        $this->assertEquals(0, $this->topic->reply_count);

        $this->service->createReply($this->user->id, $this->topic->id, [
            'content' => '更新统计的回复',
        ]);

        $freshTopic = $this->topic->fresh();
        $this->assertEquals(1, $freshTopic->reply_count);
        $this->assertEquals($this->user->id, $freshTopic->last_reply_user_id);
        $this->assertNotNull($freshTopic->last_reply_time);
    }

    // R-SVC-05: 创建回复时更新版块回复计数
    public function test_create_reply_increments_category_reply_count(): void
    {
        $this->assertEquals(0, $this->category->fresh()->reply_count);

        $this->service->createReply($this->user->id, $this->topic->id, [
            'content' => '版块计数回复',
        ]);

        $this->assertEquals(1, $this->category->fresh()->reply_count);
    }

    // R-SVC-06: 帖子已关闭时无法回复
    public function test_create_reply_on_closed_topic_fails(): void
    {
        $this->topic->update(['is_closed' => 1]);

        $result = $this->service->createReply($this->user->id, $this->topic->id, [
            'content' => '尝试回复关闭帖子',
        ]);

        $this->assertEquals(40001, $result['code']);
        $this->assertEquals('帖子已关闭，无法回复', $result['message']);
    }

    // R-SVC-07: 帖子不存在时无法回复
    public function test_create_reply_on_nonexistent_topic_fails(): void
    {
        $result = $this->service->createReply($this->user->id, 99999, [
            'content' => '回复不存在的帖子',
        ]);

        $this->assertEquals(40401, $result['code']);
        $this->assertEquals('帖子不存在', $result['message']);
    }

    // R-SVC-08: 更新回复（作者本人）
    public function test_update_reply_by_owner(): void
    {
        $reply = $this->createReply([
            'topic_id' => $this->topic->id,
            'user_id' => $this->user->id,
        ]);

        $result = $this->service->updateReply($reply->id, $this->user->id, [
            'content' => '更新后的回复内容',
        ]);

        $this->assertEquals(0, $result['code']);
        $this->assertEquals('更新成功', $result['message']);
        $this->assertDatabaseHas('app_cmspro_forum_replies', [
            'id' => $reply->id,
            'content' => '更新后的回复内容',
        ]);
    }

    // R-SVC-09: 更新回复（非作者拒绝）
    public function test_update_reply_by_non_owner_fails(): void
    {
        $otherUser = $this->createUser(['username' => 'other' . uniqid(), 'email' => 'other' . uniqid() . '@test.com']);
        $reply = $this->createReply([
            'topic_id' => $this->topic->id,
            'user_id' => $this->user->id,
        ]);

        $result = $this->service->updateReply($reply->id, $otherUser->id, [
            'content' => '非法修改',
        ]);

        $this->assertEquals(40301, $result['code']);
        $this->assertEquals('无权编辑此回复', $result['message']);
    }

    // R-SVC-10: 删除回复
    public function test_delete_reply(): void
    {
        $reply = $this->createReply([
            'topic_id' => $this->topic->id,
            'user_id' => $this->user->id,
        ]);

        $result = $this->service->deleteReply($reply->id, $this->user->id);

        $this->assertEquals(0, $result['code']);
        $this->assertDatabaseMissing('app_cmspro_forum_replies', ['id' => $reply->id]);
    }

    // R-SVC-10b: 非作者且非管理员删除回复被拒
    public function test_delete_reply_by_other_user_fails(): void
    {
        $reply = $this->createReply([
            'topic_id' => $this->topic->id,
            'user_id' => $this->user->id,
        ]);
        $other = \App\Models\User::create([
            'username' => 'reply_other_user',
            'password' => bcrypt('123456'),
            'status' => 1,
        ]);

        $result = $this->service->deleteReply($reply->id, $other->id);

        $this->assertEquals(40301, $result['code']);
        $this->assertDatabaseHas('app_cmspro_forum_replies', ['id' => $reply->id]);
    }

    // R-SVC-11: 删除回复时更新帖子回复计数
    public function test_delete_reply_updates_topic_reply_count(): void
    {
        $reply = $this->createReply([
            'topic_id' => $this->topic->id,
            'user_id' => $this->user->id,
            'status' => 1,
        ]);
        $this->topic->update(['reply_count' => 1]);

        $this->service->deleteReply($reply->id, $this->user->id);

        $this->assertEquals(0, $this->topic->fresh()->reply_count);
    }

    // R-SVC-12: 删除回复时删除子回复
    public function test_delete_reply_removes_children(): void
    {
        $parentReply = $this->createReply([
            'topic_id' => $this->topic->id,
            'user_id' => $this->user->id,
        ]);
        $childReply = $this->createReply([
            'topic_id' => $this->topic->id,
            'user_id' => $this->user->id,
            'parent_id' => $parentReply->id,
        ]);

        $this->service->deleteReply($parentReply->id, $this->user->id);

        $this->assertDatabaseMissing('app_cmspro_forum_replies', ['id' => $parentReply->id]);
        $this->assertDatabaseMissing('app_cmspro_forum_replies', ['id' => $childReply->id]);
    }

    // R-SVC-13: 采纳最佳回复（帖子作者）
    public function test_accept_best_reply_by_topic_owner(): void
    {
        $reply = $this->createReply([
            'topic_id' => $this->topic->id,
            'user_id' => $this->user->id,
        ]);

        $result = $this->service->acceptBestReply($this->topic->id, $reply->id, $this->user->id);

        $this->assertEquals(0, $result['code']);
        $this->assertEquals('采纳成功', $result['message']);
        $this->assertEquals(1, $reply->fresh()->is_best);
    }

    // R-SVC-14: 采纳最佳回复（非作者拒绝）
    public function test_accept_best_reply_by_non_owner_fails(): void
    {
        $otherUser = $this->createUser(['username' => 'other' . uniqid(), 'email' => 'other' . uniqid() . '@test.com']);
        $reply = $this->createReply([
            'topic_id' => $this->topic->id,
            'user_id' => $this->user->id,
        ]);

        $result = $this->service->acceptBestReply($this->topic->id, $reply->id, $otherUser->id);

        $this->assertEquals(40301, $result['code']);
        $this->assertEquals('仅帖子作者可采纳最佳回复', $result['message']);
    }

    // R-SVC-15: 采纳最佳回复时取消旧的最佳回复
    public function test_accept_best_reply_replaces_old_best(): void
    {
        $oldBest = $this->createReply([
            'topic_id' => $this->topic->id,
            'user_id' => $this->user->id,
            'is_best' => 1,
        ]);
        $newBest = $this->createReply([
            'topic_id' => $this->topic->id,
            'user_id' => $this->user->id,
        ]);

        $this->service->acceptBestReply($this->topic->id, $newBest->id, $this->user->id);

        $this->assertEquals(0, $oldBest->fresh()->is_best);
        $this->assertEquals(1, $newBest->fresh()->is_best);
    }

    // R-SVC-16: 审核回复
    public function test_audit_reply(): void
    {
        $reply = $this->createReply([
            'topic_id' => $this->topic->id,
            'user_id' => $this->user->id,
            'status' => 0,
        ]);

        $result = $this->service->auditReply($reply->id, 1);

        $this->assertEquals(0, $result['code']);
        $this->assertEquals(1, $reply->fresh()->status);
    }

    // R-SVC-17: 获取回复列表
    public function test_get_replies(): void
    {
        $this->createReply([
            'topic_id' => $this->topic->id,
            'user_id' => $this->user->id,
            'parent_id' => 0,
            'status' => 1,
        ]);
        $this->createReply([
            'topic_id' => $this->topic->id,
            'user_id' => $this->user->id,
            'parent_id' => 0,
            'status' => 1,
        ]);
        // 未审核的不应出现
        $this->createReply([
            'topic_id' => $this->topic->id,
            'user_id' => $this->user->id,
            'parent_id' => 0,
            'status' => 0,
        ]);

        $result = $this->service->getReplies($this->topic->id, 15);

        $this->assertEquals(0, $result['code']);
        $this->assertEquals(2, $result['data']['pagination']['total']);
    }

    // 审核回复无效状态
    public function test_audit_reply_with_invalid_status(): void
    {
        $reply = $this->createReply([
            'topic_id' => $this->topic->id,
            'user_id' => $this->user->id,
        ]);

        $result = $this->service->auditReply($reply->id, 5);

        $this->assertEquals(40001, $result['code']);
    }

    // 回复不存在
    public function test_update_nonexistent_reply_fails(): void
    {
        $result = $this->service->updateReply(99999, $this->user->id, [
            'content' => '不存在的回复',
        ]);

        $this->assertEquals(40401, $result['code']);
    }

    // 采纳不存在的回复
    public function test_accept_nonexistent_reply_fails(): void
    {
        $result = $this->service->acceptBestReply($this->topic->id, 99999, $this->user->id);

        $this->assertEquals(40401, $result['code']);
    }
}
