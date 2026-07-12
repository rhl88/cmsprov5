<?php

namespace Tests\Unit\CmsproForum;

use App\Apps\CmsproForum\Models\Category;
use App\Apps\CmsproForum\Models\Like;
use App\Apps\CmsproForum\Models\Reply;
use App\Apps\CmsproForum\Models\Topic;
use App\Apps\CmsproForum\Services\LikeService;
use App\Models\User;

/**
 * LikeService 单元测试
 *
 * 测试清单：
 * - L-SVC-01: 帖子点赞
 * - L-SVC-02: 帖子取消点赞
 * - L-SVC-03: 回复点赞
 * - L-SVC-04: 回复取消点赞
 * - L-SVC-05: 点赞时更新目标 like_count
 * - L-SVC-06: 取消点赞时更新目标 like_count
 * - L-SVC-07: 无效的点赞目标类型
 * - L-SVC-08: 点赞目标不存在
 * - L-SVC-09: 检查是否已点赞
 */
class LikeServiceTest extends ForumTestCase
{
    private LikeService $service;

    private User $user;

    private Category $category;

    private Topic $topic;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new LikeService;
        $this->user = $this->createUser();
        $this->category = $this->createCategory();
        $this->topic = $this->createTopic([
            'user_id' => $this->user->id,
            'category_id' => $this->category->id,
            'like_count' => 0,
        ]);
    }

    // L-SVC-01: 帖子点赞
    public function test_like_topic(): void
    {
        $result = $this->service->toggleLike($this->user->id, 'topic', $this->topic->id);

        $this->assertEquals(0, $result['code']);
        $this->assertEquals('点赞成功', $result['message']);
        $this->assertTrue($result['data']['liked']);
        $this->assertDatabaseHas('app_cmspro_forum_likes', [
            'user_id' => $this->user->id,
            'likeable_id' => $this->topic->id,
            'likeable_type' => 'topic',
        ]);
    }

    // L-SVC-02: 帖子取消点赞
    public function test_unlike_topic(): void
    {
        // 先点赞
        $this->service->toggleLike($this->user->id, 'topic', $this->topic->id);
        // 再取消
        $result = $this->service->toggleLike($this->user->id, 'topic', $this->topic->id);

        $this->assertEquals(0, $result['code']);
        $this->assertEquals('取消点赞成功', $result['message']);
        $this->assertFalse($result['data']['liked']);
        $this->assertDatabaseMissing('app_cmspro_forum_likes', [
            'user_id' => $this->user->id,
            'likeable_id' => $this->topic->id,
            'likeable_type' => 'topic',
        ]);
    }

    // L-SVC-03: 回复点赞
    public function test_like_reply(): void
    {
        $reply = $this->createReply([
            'topic_id' => $this->topic->id,
            'user_id' => $this->user->id,
            'like_count' => 0,
        ]);

        $result = $this->service->toggleLike($this->user->id, 'reply', $reply->id);

        $this->assertEquals(0, $result['code']);
        $this->assertTrue($result['data']['liked']);
        $this->assertDatabaseHas('app_cmspro_forum_likes', [
            'user_id' => $this->user->id,
            'likeable_id' => $reply->id,
            'likeable_type' => 'reply',
        ]);
    }

    // L-SVC-04: 回复取消点赞
    public function test_unlike_reply(): void
    {
        $reply = $this->createReply([
            'topic_id' => $this->topic->id,
            'user_id' => $this->user->id,
        ]);

        $this->service->toggleLike($this->user->id, 'reply', $reply->id);
        $result = $this->service->toggleLike($this->user->id, 'reply', $reply->id);

        $this->assertFalse($result['data']['liked']);
    }

    // L-SVC-05: 点赞时更新目标 like_count
    public function test_like_increments_like_count(): void
    {
        $this->assertEquals(0, $this->topic->like_count);

        $this->service->toggleLike($this->user->id, 'topic', $this->topic->id);

        $this->assertEquals(1, $this->topic->fresh()->like_count);
    }

    // L-SVC-06: 取消点赞时更新目标 like_count
    public function test_unlike_decrements_like_count(): void
    {
        // 先点赞
        $this->service->toggleLike($this->user->id, 'topic', $this->topic->id);
        $this->assertEquals(1, $this->topic->fresh()->like_count);

        // 取消点赞
        $this->service->toggleLike($this->user->id, 'topic', $this->topic->id);

        $this->assertEquals(0, $this->topic->fresh()->like_count);
    }

    // L-SVC-07: 无效的点赞目标类型
    public function test_like_with_invalid_type_fails(): void
    {
        $result = $this->service->toggleLike($this->user->id, 'invalid', $this->topic->id);

        $this->assertEquals(40001, $result['code']);
        $this->assertEquals('无效的点赞目标类型', $result['message']);
    }

    // L-SVC-08: 点赞目标不存在
    public function test_like_nonexistent_target_fails(): void
    {
        $result = $this->service->toggleLike($this->user->id, 'topic', 99999);

        $this->assertEquals(40401, $result['code']);
        $this->assertEquals('点赞目标不存在', $result['message']);
    }

    // L-SVC-09: 检查是否已点赞
    public function test_is_liked(): void
    {
        $this->assertFalse($this->service->isLiked($this->user->id, 'topic', $this->topic->id)['data']['liked']);

        $this->service->toggleLike($this->user->id, 'topic', $this->topic->id);

        $this->assertTrue($this->service->isLiked($this->user->id, 'topic', $this->topic->id)['data']['liked']);
    }
}
