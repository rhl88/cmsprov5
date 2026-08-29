<?php

namespace Tests\Unit\CmsproForum;

use App\Apps\CmsproForum\Models\Category;
use App\Apps\CmsproForum\Models\Tag;
use App\Apps\CmsproForum\Models\Topic;
use App\Apps\CmsproForum\Models\TopicTag;
use App\Apps\CmsproForum\Services\TopicService;
use App\Models\User;

/**
 * TopicService 单元测试
 *
 * 测试清单：
 * - T-SVC-01: 创建帖子（无审核）
 * - T-SVC-02: 创建帖子（需审核）
 * - T-SVC-03: 创建帖子时敏感词过滤
 * - T-SVC-04: 创建帖子时更新版块计数
 * - T-SVC-05: 创建帖子时关联标签
 * - T-SVC-06: 更新帖子（作者本人）
 * - T-SVC-07: 更新帖子（非作者拒绝）
 * - T-SVC-08: 更新帖子时同步标签
 * - T-SVC-09: 删除帖子
 * - T-SVC-10: 删除帖子时更新版块计数
 * - T-SVC-11: 删除帖子时清理标签关联
 * - T-SVC-12: 浏览数+1
 * - T-SVC-13: 置顶切换（取消/版块/全局）
 * - T-SVC-14: 精华切换
 * - T-SVC-15: 关闭切换
 * - T-SVC-16: 审核帖子（通过/隐藏）
 * - T-SVC-17: 获取帖子列表（排序筛选）
 * - T-SVC-18: 获取帖子详情
 * - T-SVC-19: 帖子不存在时返回错误
 */
class TopicServiceTest extends ForumTestCase
{
    private TopicService $service;

    private User $user;

    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new TopicService;
        $this->user = $this->createUser();
        $this->category = $this->createCategory();
    }

    // T-SVC-01: 创建帖子（无审核）
    public function test_create_topic_without_review(): void
    {
        $result = $this->service->createTopic($this->user->id, [
            'category_id' => $this->category->id,
            'title' => '测试帖子标题',
            'content' => '测试帖子内容，至少5个字符',
        ]);

        $this->assertEquals(0, $result['code']);
        $this->assertEquals('发布成功', $result['message']);
        $this->assertEquals(1, $result['data']['status']);
        $this->assertDatabaseHas('app_cmspro_forum_topics', [
            'title' => '测试帖子标题',
            'user_id' => $this->user->id,
            'category_id' => $this->category->id,
            'status' => 1,
        ]);
    }

    // T-SVC-02: 创建帖子（需审核）
    public function test_create_topic_with_review(): void
    {
        $this->createConfigItem('topic_review', '1', 'switch');

        $result = $this->service->createTopic($this->user->id, [
            'category_id' => $this->category->id,
            'title' => '待审核帖子',
            'content' => '需要审核的内容',
        ]);

        $this->assertEquals(0, $result['code']);
        $this->assertEquals('帖子已提交，等待审核', $result['message']);
        $this->assertEquals(0, $result['data']['status']);
    }

    // T-SVC-03: 创建帖子时敏感词过滤
    public function test_create_topic_filters_banned_words(): void
    {
        $this->createConfigItem('banned_words', "敏感词\n违禁词", 'textarea');

        $result = $this->service->createTopic($this->user->id, [
            'category_id' => $this->category->id,
            'title' => '包含敏感词的标题',
            'content' => '包含违禁词的内容',
        ]);

        $this->assertEquals(0, $result['code']);
        $this->assertEquals('包含***的标题', $result['data']['title']);
        $this->assertEquals('包含***的内容', $result['data']['content']);
    }

    // T-SVC-04: 创建帖子时更新版块计数
    public function test_create_topic_increments_category_count(): void
    {
        $this->assertEquals(0, $this->category->fresh()->topic_count);

        $this->service->createTopic($this->user->id, [
            'category_id' => $this->category->id,
            'title' => '计数测试帖子',
            'content' => '测试版块计数',
        ]);

        $this->assertEquals(1, $this->category->fresh()->topic_count);
    }

    // T-SVC-05: 创建帖子时关联标签
    public function test_create_topic_with_tags(): void
    {
        $tag1 = $this->createTag();
        $tag2 = $this->createTag();

        $result = $this->service->createTopic($this->user->id, [
            'category_id' => $this->category->id,
            'title' => '带标签的帖子',
            'content' => '测试标签关联',
            'tag_names' => $tag1->name . ',' . $tag2->name,
        ]);

        $this->assertEquals(0, $result['code']);
        $this->assertDatabaseHas('app_cmspro_forum_topic_tags', [
            'topic_id' => $result['data']['id'],
            'tag_id' => $tag1->id,
        ]);
        $this->assertDatabaseHas('app_cmspro_forum_topic_tags', [
            'topic_id' => $result['data']['id'],
            'tag_id' => $tag2->id,
        ]);
    }

    // T-SVC-06: 更新帖子（作者本人）
    public function test_update_topic_by_owner(): void
    {
        $topic = $this->createTopic([
            'user_id' => $this->user->id,
            'category_id' => $this->category->id,
        ]);

        $result = $this->service->updateTopic($topic->id, $this->user->id, [
            'title' => '更新后的标题',
            'content' => '更新后的内容',
        ]);

        $this->assertEquals(0, $result['code']);
        $this->assertEquals('更新成功', $result['message']);
        $this->assertDatabaseHas('app_cmspro_forum_topics', [
            'id' => $topic->id,
            'title' => '更新后的标题',
        ]);
    }

    // T-SVC-07: 更新帖子（非作者拒绝）
    public function test_update_topic_by_non_owner_fails(): void
    {
        $otherUser = $this->createUser(['username' => 'other' . uniqid(), 'email' => 'other' . uniqid() . '@test.com']);
        $topic = $this->createTopic([
            'user_id' => $this->user->id,
            'category_id' => $this->category->id,
        ]);

        $result = $this->service->updateTopic($topic->id, $otherUser->id, [
            'title' => '非法修改',
        ]);

        $this->assertEquals(40301, $result['code']);
        $this->assertEquals('无权编辑此帖子', $result['message']);
    }

    // T-SVC-08: 更新帖子时同步标签
    public function test_update_topic_syncs_tags(): void
    {
        $tag1 = $this->createTag();
        $tag2 = $this->createTag();
        $tag3 = $this->createTag();

        $topic = $this->createTopic([
            'user_id' => $this->user->id,
            'category_id' => $this->category->id,
        ]);

        // 先关联 tag1, tag2
        TopicTag::insert([
            ['topic_id' => $topic->id, 'tag_id' => $tag1->id],
            ['topic_id' => $topic->id, 'tag_id' => $tag2->id],
        ]);

        // 更新为 tag2, tag3（移除 tag1，新增 tag3）
        $result = $this->service->updateTopic($topic->id, $this->user->id, [
            'tag_names' => $tag2->name . ',' . $tag3->name,
        ]);

        $this->assertEquals(0, $result['code']);
        $this->assertDatabaseMissing('app_cmspro_forum_topic_tags', [
            'topic_id' => $topic->id,
            'tag_id' => $tag1->id,
        ]);
        $this->assertDatabaseHas('app_cmspro_forum_topic_tags', [
            'topic_id' => $topic->id,
            'tag_id' => $tag2->id,
        ]);
        $this->assertDatabaseHas('app_cmspro_forum_topic_tags', [
            'topic_id' => $topic->id,
            'tag_id' => $tag3->id,
        ]);
    }

    // T-SVC-09: 删除帖子
    public function test_delete_topic(): void
    {
        $topic = $this->createTopic([
            'user_id' => $this->user->id,
            'category_id' => $this->category->id,
        ]);

        $result = $this->service->deleteTopic($topic->id);

        $this->assertEquals(0, $result['code']);
        $this->assertDatabaseMissing('app_cmspro_forum_topics', ['id' => $topic->id]);
    }

    // T-SVC-10: 删除帖子时更新版块计数
    public function test_delete_topic_decrements_category_count(): void
    {
        $category = $this->createCategory(['topic_count' => 1]);
        $topic = $this->createTopic([
            'user_id' => $this->user->id,
            'category_id' => $category->id,
        ]);

        $this->service->deleteTopic($topic->id);

        $this->assertEquals(0, $category->fresh()->topic_count);
    }

    // T-SVC-11: 删除帖子时清理标签关联
    public function test_delete_topic_removes_tag_associations(): void
    {
        $tag = $this->createTag();
        $topic = $this->createTopic([
            'user_id' => $this->user->id,
            'category_id' => $this->category->id,
        ]);
        TopicTag::insert(['topic_id' => $topic->id, 'tag_id' => $tag->id]);

        $this->service->deleteTopic($topic->id);

        $this->assertDatabaseMissing('app_cmspro_forum_topic_tags', ['topic_id' => $topic->id]);
    }

    // T-SVC-12: 浏览数+1
    public function test_increment_view_count(): void
    {
        $topic = $this->createTopic([
            'user_id' => $this->user->id,
            'category_id' => $this->category->id,
            'view_count' => 5,
        ]);

        $this->service->incrementViewCount($topic->id);

        $this->assertEquals(6, $topic->fresh()->view_count);
    }

    // T-SVC-13: 置顶切换
    public function test_toggle_top(): void
    {
        $topic = $this->createTopic([
            'user_id' => $this->user->id,
            'category_id' => $this->category->id,
        ]);

        // 版块置顶
        $result = $this->service->toggleTop($topic->id, 1);
        $this->assertEquals(0, $result['code']);
        $this->assertEquals(1, $topic->fresh()->is_top);

        // 全局置顶
        $this->service->toggleTop($topic->id, 2);
        $this->assertEquals(2, $topic->fresh()->is_top);

        // 取消置顶
        $this->service->toggleTop($topic->id, 0);
        $this->assertEquals(0, $topic->fresh()->is_top);
    }

    // T-SVC-14: 精华切换
    public function test_toggle_essence(): void
    {
        $topic = $this->createTopic([
            'user_id' => $this->user->id,
            'category_id' => $this->category->id,
            'is_essence' => 0,
        ]);

        // 加精
        $result = $this->service->toggleEssence($topic->id);
        $this->assertEquals(0, $result['code']);
        $this->assertEquals(1, $topic->fresh()->is_essence);

        // 取消加精
        $this->service->toggleEssence($topic->id);
        $this->assertEquals(0, $topic->fresh()->is_essence);
    }

    // T-SVC-15: 关闭切换
    public function test_toggle_close(): void
    {
        $topic = $this->createTopic([
            'user_id' => $this->user->id,
            'category_id' => $this->category->id,
            'is_closed' => 0,
        ]);

        // 关闭
        $result = $this->service->toggleClose($topic->id);
        $this->assertEquals(0, $result['code']);
        $this->assertEquals(1, $topic->fresh()->is_closed);

        // 开启
        $this->service->toggleClose($topic->id);
        $this->assertEquals(0, $topic->fresh()->is_closed);
    }

    // T-SVC-16: 审核帖子
    public function test_audit_topic(): void
    {
        $category = $this->createCategory(['topic_count' => 0]);
        $topic = $this->createTopic([
            'user_id' => $this->user->id,
            'category_id' => $category->id,
            'status' => 0,
        ]);

        // 审核通过
        $result = $this->service->auditTopic($topic->id, 1);
        $this->assertEquals(0, $result['code']);
        $this->assertEquals(1, $topic->fresh()->status);
        $this->assertEquals(1, $category->fresh()->topic_count);

        // 审核隐藏
        $this->service->auditTopic($topic->id, 2);
        $this->assertEquals(2, $topic->fresh()->status);
        $this->assertEquals(0, $category->fresh()->topic_count);
    }

    // T-SVC-17: 获取帖子列表
    public function test_get_topics_with_filters(): void
    {
        $category2 = $this->createCategory(['name' => '版块B', 'slug' => 'cat-b-' . uniqid()]);

        $this->createTopic([
            'user_id' => $this->user->id,
            'category_id' => $this->category->id,
            'title' => '版块A帖子',
            'status' => 1,
        ]);
        $this->createTopic([
            'user_id' => $this->user->id,
            'category_id' => $category2->id,
            'title' => '版块B帖子',
            'status' => 1,
        ]);
        // 未发布的帖子不应出现
        $this->createTopic([
            'user_id' => $this->user->id,
            'category_id' => $this->category->id,
            'title' => '待审核帖子',
            'status' => 0,
        ]);

        // 按版块筛选
        $result = $this->service->getTopics(['category_id' => $this->category->id], 20);
        $this->assertEquals(0, $result['code']);
        $this->assertEquals(1, $result['data']['pagination']['total']);

        // 全部已发布
        $result = $this->service->getTopics([], 20);
        $this->assertEquals(2, $result['data']['pagination']['total']);
    }

    // T-SVC-18: 获取帖子详情
    public function test_get_topic_detail(): void
    {
        $topic = $this->createTopic([
            'user_id' => $this->user->id,
            'category_id' => $this->category->id,
        ]);

        $result = $this->service->getTopic($topic->id);

        $this->assertEquals(0, $result['code']);
        $this->assertEquals($topic->id, $result['data']['id']);
        $this->assertEquals($topic->title, $result['data']['title']);
    }

    // T-SVC-19: 帖子不存在时返回错误
    public function test_get_nonexistent_topic_returns_error(): void
    {
        $result = $this->service->getTopic(99999);

        $this->assertEquals(40401, $result['code']);
        $this->assertEquals('帖子不存在', $result['message']);
    }

    // 置顶级别无效
    public function test_toggle_top_with_invalid_level(): void
    {
        $topic = $this->createTopic([
            'user_id' => $this->user->id,
            'category_id' => $this->category->id,
        ]);

        $result = $this->service->toggleTop($topic->id, 5);

        $this->assertEquals(40001, $result['code']);
        $this->assertEquals('无效的置顶级别', $result['message']);
    }

    // 审核状态无效
    public function test_audit_topic_with_invalid_status(): void
    {
        $topic = $this->createTopic([
            'user_id' => $this->user->id,
            'category_id' => $this->category->id,
        ]);

        $result = $this->service->auditTopic($topic->id, 5);

        $this->assertEquals(40001, $result['code']);
        $this->assertEquals('无效的审核状态', $result['message']);
    }
}
