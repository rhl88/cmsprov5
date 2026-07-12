<?php

namespace Tests\Unit\CmsproForum;

use App\Apps\CmsproForum\Models\Category;
use App\Apps\CmsproForum\Models\Tag;
use App\Apps\CmsproForum\Models\Topic;
use App\Apps\CmsproForum\Models\TopicTag;
use App\Apps\CmsproForum\Services\SearchService;
use App\Models\User;

/**
 * SearchService 单元测试
 *
 * 测试清单：
 * - S-SVC-01: 按标题关键词搜索
 * - S-SVC-02: 按内容关键词搜索
 * - S-SVC-03: 空关键词返回错误
 * - S-SVC-04: 按版块筛选
 * - S-SVC-05: 按标签筛选
 * - S-SVC-06: 仅搜索已发布帖子
 * - S-SVC-07: 标题匹配优先排序
 */
class SearchServiceTest extends ForumTestCase
{
    private SearchService $service;

    private User $user;

    private Category $category1;

    private Category $category2;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new SearchService;
        $this->user = $this->createUser();
        $this->category1 = $this->createCategory(['name' => '版块A', 'slug' => 'cat-a-' . uniqid()]);
        $this->category2 = $this->createCategory(['name' => '版块B', 'slug' => 'cat-b-' . uniqid()]);
    }

    // S-SVC-01: 按标题关键词搜索
    public function test_search_by_title_keyword(): void
    {
        $this->createTopic([
            'user_id' => $this->user->id,
            'category_id' => $this->category1->id,
            'title' => 'Laravel入门教程',
            'content' => '普通内容',
            'status' => 1,
        ]);
        $this->createTopic([
            'user_id' => $this->user->id,
            'category_id' => $this->category1->id,
            'title' => 'Vue.js实战',
            'content' => '普通内容',
            'status' => 1,
        ]);

        $result = $this->service->search('Laravel', [], 20);

        $this->assertEquals(0, $result['code']);
        $this->assertEquals(1, $result['data']['pagination']['total']);
    }

    // S-SVC-02: 按内容关键词搜索
    public function test_search_by_content_keyword(): void
    {
        $this->createTopic([
            'user_id' => $this->user->id,
            'category_id' => $this->category1->id,
            'title' => '普通标题',
            'content' => '这篇帖子讨论Docker部署',
            'status' => 1,
        ]);

        $result = $this->service->search('Docker', [], 20);

        $this->assertEquals(1, $result['data']['pagination']['total']);
    }

    // S-SVC-03: 空关键词返回错误
    public function test_search_with_empty_keyword_fails(): void
    {
        $result = $this->service->search('', [], 20);

        $this->assertEquals(40001, $result['code']);
        $this->assertEquals('搜索关键词不能为空', $result['message']);
    }

    // S-SVC-04: 按版块筛选
    public function test_search_with_category_filter(): void
    {
        $this->createTopic([
            'user_id' => $this->user->id,
            'category_id' => $this->category1->id,
            'title' => 'Laravel教程',
            'content' => '内容',
            'status' => 1,
        ]);
        $this->createTopic([
            'user_id' => $this->user->id,
            'category_id' => $this->category2->id,
            'title' => 'Laravel进阶',
            'content' => '内容',
            'status' => 1,
        ]);

        $result = $this->service->search('Laravel', ['category_id' => $this->category1->id], 20);

        $this->assertEquals(1, $result['data']['pagination']['total']);
    }

    // S-SVC-05: 按标签筛选
    public function test_search_with_tag_filter(): void
    {
        $tag = $this->createTag();
        $topic = $this->createTopic([
            'user_id' => $this->user->id,
            'category_id' => $this->category1->id,
            'title' => 'PHP教程',
            'content' => '内容',
            'status' => 1,
        ]);
        TopicTag::insert(['topic_id' => $topic->id, 'tag_id' => $tag->id]);

        $this->createTopic([
            'user_id' => $this->user->id,
            'category_id' => $this->category1->id,
            'title' => 'PHP进阶',
            'content' => '内容',
            'status' => 1,
        ]);

        $result = $this->service->search('PHP', ['tag_id' => $tag->id], 20);

        $this->assertEquals(1, $result['data']['pagination']['total']);
    }

    // S-SVC-06: 仅搜索已发布帖子
    public function test_search_only_published_topics(): void
    {
        $this->createTopic([
            'user_id' => $this->user->id,
            'category_id' => $this->category1->id,
            'title' => '已发布帖子Laravel',
            'content' => '内容',
            'status' => 1,
        ]);
        $this->createTopic([
            'user_id' => $this->user->id,
            'category_id' => $this->category1->id,
            'title' => '待审核帖子Laravel',
            'content' => '内容',
            'status' => 0,
        ]);

        $result = $this->service->search('Laravel', [], 20);

        $this->assertEquals(1, $result['data']['pagination']['total']);
    }

    // S-SVC-07: 标题匹配优先排序
    public function test_search_title_match_prioritized(): void
    {
        $this->createTopic([
            'user_id' => $this->user->id,
            'category_id' => $this->category1->id,
            'title' => '普通标题',
            'content' => '内容包含Redis关键词',
            'status' => 1,
            'reply_count' => 0,
            'view_count' => 0,
        ]);
        $this->createTopic([
            'user_id' => $this->user->id,
            'category_id' => $this->category1->id,
            'title' => 'Redis入门教程',
            'content' => '普通内容',
            'status' => 1,
            'reply_count' => 0,
            'view_count' => 0,
        ]);

        $result = $this->service->search('Redis', [], 20);

        $this->assertEquals(2, $result['data']['pagination']['total']);
        // 标题匹配的应排在前面
        $this->assertStringContainsString('Redis', $result['data']['items'][0]['title']);
    }
}
