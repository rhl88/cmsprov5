<?php

namespace Tests\Unit\CmsproForum;

use App\Apps\CmsproForum\Models\Category;
use App\Apps\CmsproForum\Models\ForumStat;
use App\Apps\CmsproForum\Models\Reply;
use App\Apps\CmsproForum\Models\Topic;
use App\Apps\CmsproForum\Services\ForumStatService;
use App\Models\User;

/**
 * ForumStatService 单元测试
 *
 * 测试清单：
 * - FS-SVC-01: 记录每日统计
 * - FS-SVC-02: 记录每日统计（更新已有记录）
 * - FS-SVC-03: 获取最近N天统计
 * - FS-SVC-04: 获取论坛概览统计
 */
class ForumStatServiceTest extends ForumTestCase
{
    private ForumStatService $service;

    private User $user;

    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new ForumStatService;
        $this->user = $this->createUser();
        $this->category = $this->createCategory();
    }

    // FS-SVC-01: 记录每日统计
    public function test_record_daily_stat(): void
    {
        $result = $this->service->recordDailyStat();

        $this->assertEquals(0, $result['code']);
        $this->assertNotNull(ForumStat::whereDate('stat_date', now()->toDateString())->first());
    }

    // FS-SVC-02: 记录每日统计（验证统计数值正确）
    public function test_record_daily_stat_counts_correctly(): void
    {
        // 创建帖子
        $this->createTopic([
            'user_id' => $this->user->id,
            'category_id' => $this->category->id,
            'status' => 1,
        ]);

        $result = $this->service->recordDailyStat();

        $this->assertEquals(0, $result['code']);
        $stat = ForumStat::first();
        $this->assertEquals(1, $stat->topic_count);
        $this->assertGreaterThanOrEqual(1, $stat->active_user_count);
    }

    // FS-SVC-03: 获取最近N天统计
    public function test_get_stats(): void
    {
        ForumStat::create([
            'stat_date' => now()->subDays(2)->toDateString(),
            'topic_count' => 5,
            'reply_count' => 10,
            'active_user_count' => 3,
            'new_user_count' => 1,
        ]);
        ForumStat::create([
            'stat_date' => now()->subDays(1)->toDateString(),
            'topic_count' => 8,
            'reply_count' => 15,
            'active_user_count' => 5,
            'new_user_count' => 2,
        ]);

        $result = $this->service->getStats(3);

        $this->assertEquals(0, $result['code']);
        $this->assertCount(2, $result['data']);
    }

    // FS-SVC-04: 获取论坛概览统计
    public function test_get_overview(): void
    {
        $this->createTopic([
            'user_id' => $this->user->id,
            'category_id' => $this->category->id,
            'status' => 1,
        ]);
        $this->createTopic([
            'user_id' => $this->user->id,
            'category_id' => $this->category->id,
            'status' => 0,
        ]);
        $topic = $this->createTopic([
            'user_id' => $this->user->id,
            'category_id' => $this->category->id,
            'status' => 1,
        ]);
        $this->createReply([
            'topic_id' => $topic->id,
            'user_id' => $this->user->id,
            'status' => 1,
        ]);

        $result = $this->service->getOverview();

        $this->assertEquals(0, $result['code']);
        $this->assertEquals(2, $result['data']['total_topics']); // 仅已发布
        $this->assertEquals(1, $result['data']['total_replies']);
        $this->assertGreaterThanOrEqual(1, $result['data']['total_users']);
    }
}
