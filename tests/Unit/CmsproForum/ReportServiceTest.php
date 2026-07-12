<?php

namespace Tests\Unit\CmsproForum;

use App\Apps\CmsproForum\Models\Category;
use App\Apps\CmsproForum\Models\Reply;
use App\Apps\CmsproForum\Models\Report;
use App\Apps\CmsproForum\Models\Topic;
use App\Apps\CmsproForum\Services\ReportService;
use App\Models\AdminUser;
use App\Models\User;

/**
 * ReportService 单元测试
 *
 * 测试清单：
 * - RP-SVC-01: 举报帖子
 * - RP-SVC-02: 举报回复
 * - RP-SVC-03: 重复举报同一内容失败
 * - RP-SVC-04: 无效的举报目标类型
 * - RP-SVC-05: 举报目标不存在
 * - RP-SVC-06: 处理举报（确认违规，删除内容）
 * - RP-SVC-07: 处理举报（驳回）
 * - RP-SVC-08: 重复处理举报失败
 * - RP-SVC-09: 处理帖子举报时删除帖子和更新版块计数
 * - RP-SVC-10: 处理回复举报时删除回复和更新帖子计数
 * - RP-SVC-11: 获取举报列表（筛选）
 */
class ReportServiceTest extends ForumTestCase
{
    private ReportService $service;

    private User $user;

    private Category $category;

    private Topic $topic;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new ReportService;
        $this->user = $this->createUser();
        $this->category = $this->createCategory();
        $this->topic = $this->createTopic([
            'user_id' => $this->user->id,
            'category_id' => $this->category->id,
        ]);
    }

    // RP-SVC-01: 举报帖子
    public function test_create_report_for_topic(): void
    {
        $result = $this->service->createReport(
            $this->user->id,
            'topic',
            $this->topic->id,
            '垃圾广告',
            '详细描述内容'
        );

        $this->assertEquals(0, $result['code']);
        $this->assertEquals('举报已提交', $result['message']);
        $this->assertDatabaseHas('app_cmspro_forum_reports', [
            'user_id' => $this->user->id,
            'reportable_id' => $this->topic->id,
            'reportable_type' => 'topic',
            'reason' => '垃圾广告',
            'status' => 0,
        ]);
    }

    // RP-SVC-02: 举报回复
    public function test_create_report_for_reply(): void
    {
        $reply = $this->createReply([
            'topic_id' => $this->topic->id,
            'user_id' => $this->user->id,
        ]);

        $result = $this->service->createReport(
            $this->user->id,
            'reply',
            $reply->id,
            '人身攻击'
        );

        $this->assertEquals(0, $result['code']);
        $this->assertDatabaseHas('app_cmspro_forum_reports', [
            'reportable_id' => $reply->id,
            'reportable_type' => 'reply',
        ]);
    }

    // RP-SVC-03: 重复举报同一内容失败
    public function test_duplicate_report_fails(): void
    {
        $this->service->createReport($this->user->id, 'topic', $this->topic->id, '垃圾广告');

        $result = $this->service->createReport($this->user->id, 'topic', $this->topic->id, '垃圾广告');

        $this->assertEquals(40001, $result['code']);
        $this->assertEquals('您已举报过该内容，请等待处理', $result['message']);
    }

    // RP-SVC-04: 无效的举报目标类型
    public function test_report_invalid_type_fails(): void
    {
        $result = $this->service->createReport($this->user->id, 'invalid', 1, '原因');

        $this->assertEquals(40001, $result['code']);
        $this->assertEquals('无效的举报目标类型', $result['message']);
    }

    // RP-SVC-05: 举报目标不存在
    public function test_report_nonexistent_target_fails(): void
    {
        $result = $this->service->createReport($this->user->id, 'topic', 99999, '原因');

        $this->assertEquals(40401, $result['code']);
        $this->assertEquals('举报目标不存在', $result['message']);
    }

    // RP-SVC-06: 处理举报（确认违规，删除内容）
    public function test_handle_report_confirm_violation(): void
    {
        $report = Report::create([
            'user_id' => $this->user->id,
            'reportable_id' => $this->topic->id,
            'reportable_type' => 'topic',
            'reason' => '违规内容',
            'status' => 0,
        ]);

        $result = $this->service->handleReport($report->id, 1, 1, '确认违规，已删除');

        $this->assertEquals(0, $result['code']);
        $this->assertEquals(1, $report->fresh()->status);
        $this->assertDatabaseMissing('app_cmspro_forum_topics', ['id' => $this->topic->id]);
    }

    // RP-SVC-07: 处理举报（驳回）
    public function test_handle_report_reject(): void
    {
        $report = Report::create([
            'user_id' => $this->user->id,
            'reportable_id' => $this->topic->id,
            'reportable_type' => 'topic',
            'reason' => '误报',
            'status' => 0,
        ]);

        $result = $this->service->handleReport($report->id, 1, 2, '不构成违规');

        $this->assertEquals(0, $result['code']);
        $this->assertEquals(2, $report->fresh()->status);
        // 驳回时不应删除内容
        $this->assertDatabaseHas('app_cmspro_forum_topics', ['id' => $this->topic->id]);
    }

    // RP-SVC-08: 重复处理举报失败
    public function test_handle_already_processed_report_fails(): void
    {
        $report = Report::create([
            'user_id' => $this->user->id,
            'reportable_id' => $this->topic->id,
            'reportable_type' => 'topic',
            'reason' => '违规',
            'status' => 1,
            'handler_id' => 1,
            'handle_result' => '已处理',
        ]);

        $result = $this->service->handleReport($report->id, 1, 2, '再次处理');

        $this->assertEquals(40001, $result['code']);
        $this->assertEquals('该举报已被处理', $result['message']);
    }

    // RP-SVC-09: 处理帖子举报时删除帖子和更新版块计数
    public function test_handle_topic_report_deletes_topic_and_updates_count(): void
    {
        $category = $this->createCategory(['topic_count' => 1]);
        $topic = $this->createTopic([
            'user_id' => $this->user->id,
            'category_id' => $category->id,
        ]);

        $report = Report::create([
            'user_id' => $this->user->id,
            'reportable_id' => $topic->id,
            'reportable_type' => 'topic',
            'reason' => '违规',
            'status' => 0,
        ]);

        $this->service->handleReport($report->id, 1, 1, '确认违规');

        $this->assertDatabaseMissing('app_cmspro_forum_topics', ['id' => $topic->id]);
        $this->assertEquals(0, $category->fresh()->topic_count);
    }

    // RP-SVC-10: 处理回复举报时删除回复和更新帖子计数
    public function test_handle_reply_report_deletes_reply_and_updates_count(): void
    {
        $reply = $this->createReply([
            'topic_id' => $this->topic->id,
            'user_id' => $this->user->id,
            'status' => 1,
        ]);
        $this->topic->update(['reply_count' => 1]);

        $report = Report::create([
            'user_id' => $this->user->id,
            'reportable_id' => $reply->id,
            'reportable_type' => 'reply',
            'reason' => '违规回复',
            'status' => 0,
        ]);

        $this->service->handleReport($report->id, 1, 1, '确认违规');

        $this->assertDatabaseMissing('app_cmspro_forum_replies', ['id' => $reply->id]);
        $this->assertEquals(0, $this->topic->fresh()->reply_count);
    }

    // RP-SVC-11: 获取举报列表（筛选）
    public function test_get_reports_with_filters(): void
    {
        Report::create([
            'user_id' => $this->user->id,
            'reportable_id' => $this->topic->id,
            'reportable_type' => 'topic',
            'reason' => '举报1',
            'status' => 0,
        ]);
        Report::create([
            'user_id' => $this->user->id,
            'reportable_id' => $this->topic->id,
            'reportable_type' => 'topic',
            'reason' => '举报2',
            'status' => 1,
            'handler_id' => 1,
            'handle_result' => '已处理',
        ]);

        // 筛选待处理
        $result = $this->service->getReports(['status' => 0], 20);
        $this->assertEquals(1, $result['data']['pagination']['total']);

        // 筛选已处理
        $result = $this->service->getReports(['status' => 1], 20);
        $this->assertEquals(1, $result['data']['pagination']['total']);

        // 全部
        $result = $this->service->getReports([], 20);
        $this->assertEquals(2, $result['data']['pagination']['total']);
    }

    // 举报记录不存在
    public function test_handle_nonexistent_report_fails(): void
    {
        $result = $this->service->handleReport(99999, 1, 1, '处理');

        $this->assertEquals(40401, $result['code']);
        $this->assertEquals('举报记录不存在', $result['message']);
    }
}
