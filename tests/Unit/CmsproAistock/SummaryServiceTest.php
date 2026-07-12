<?php

namespace Tests\Unit\CmsproAistock;

use App\Apps\CmsproAistock\Models\DailySummary;
use App\Apps\CmsproAistock\Models\HotTopic;
use App\Apps\CmsproAistock\Models\Alert;
use App\Apps\CmsproAistock\Services\AiService;
use App\Apps\CmsproAistock\Services\SummaryService;

/**
 * 午盘总结服务单元测试
 */
class SummaryServiceTest extends AistockTestCase
{
    protected SummaryService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new SummaryService(new AiService());
    }

    // T-SUM-01: 今日已存在总结时跳过生成
    public function test_generate_summary_skips_if_exists(): void
    {
        $this->createDailySummary(['summary_date' => now()->format('Y-m-d')]);

        $result = $this->service->generateSummary();

        $this->assertNull($result);
        $this->assertEquals(1, DailySummary::count());
    }

    // T-SUM-02: 无当日数据时跳过生成
    public function test_generate_summary_skips_if_no_data(): void
    {
        $result = $this->service->generateSummary();

        $this->assertNull($result);
        $this->assertEquals(0, DailySummary::count());
    }

    // T-SUM-03: AI分析失败时返回null
    public function test_generate_summary_returns_null_on_ai_failure(): void
    {
        $this->createHotTopic();

        $mockAi = $this->createMock(AiService::class);
        $mockAi->method('analyzeDailySummary')->willReturn(null);

        $service = new SummaryService($mockAi);
        $result = $service->generateSummary();

        $this->assertNull($result);
    }

    // T-SUM-04: 成功生成午盘总结（默认草稿状态）
    public function test_generate_summary_success_as_draft(): void
    {
        $this->createHotTopic();
        $this->createConfigItem('auto_publish_summary', '0');

        $mockAi = $this->createMock(AiService::class);
        $mockAi->method('analyzeDailySummary')->willReturn([
            'market_direction' => '震荡上行',
            'ai_analysis' => '市场整体偏暖，科技主线明确',
            'hot_concepts' => '新能源,人工智能,芯片',
            'risk_warning' => '短期涨幅过大需警惕回调',
        ]);

        $service = new SummaryService($mockAi);
        $result = $service->generateSummary();

        $this->assertNotNull($result);
        $this->assertEquals(DailySummary::STATUS_DRAFT, $result->status);
        $this->assertEquals('震荡上行', $result->market_direction);
        $this->assertDatabaseHas('app_cmspro_aistock_daily_summaries', [
            'summary_date' => now()->format('Y-m-d'),
            'status' => DailySummary::STATUS_DRAFT,
        ]);
    }

    // T-SUM-05: 自动发布配置开启时生成已发布状态
    public function test_generate_summary_auto_publish(): void
    {
        $this->createHotTopic();
        $this->createConfigItem('auto_publish_summary', '1');

        $mockAi = $this->createMock(AiService::class);
        $mockAi->method('analyzeDailySummary')->willReturn([
            'market_direction' => '震荡上行',
            'ai_analysis' => '市场整体偏暖',
            'hot_concepts' => '新能源',
            'risk_warning' => '注意风险',
        ]);

        $service = new SummaryService($mockAi);
        $result = $service->generateSummary();

        $this->assertNotNull($result);
        $this->assertEquals(DailySummary::STATUS_PUBLISHED, $result->status);
    }

    // T-SUM-06: 发布午盘总结
    public function test_publish_summary(): void
    {
        $summary = $this->createDailySummary(['status' => DailySummary::STATUS_DRAFT]);

        $result = $this->service->publish($summary->id, 1);

        $this->assertTrue($result);
        $this->assertEquals(DailySummary::STATUS_PUBLISHED, $summary->fresh()->status);
        $this->assertEquals(1, $summary->fresh()->author_id);
    }

    // T-SUM-07: 发布不存在的总结返回false
    public function test_publish_nonexistent_returns_false(): void
    {
        $result = $this->service->publish(99999, 1);

        $this->assertFalse($result);
    }

    // T-SUM-08: 更新午盘总结（人工编辑）
    public function test_update_summary(): void
    {
        $summary = $this->createDailySummary([
            'market_direction' => '震荡上行',
            'human_comment' => '',
        ]);

        $result = $this->service->update($summary->id, [
            'market_direction' => '弱势调整',
            'human_comment' => '建议保持耐心',
        ]);

        $this->assertTrue($result);
        $fresh = $summary->fresh();
        $this->assertEquals('弱势调整', $fresh->market_direction);
        $this->assertEquals('建议保持耐心', $fresh->human_comment);
    }

    // T-SUM-09: 更新不存在的总结返回false
    public function test_update_nonexistent_returns_false(): void
    {
        $result = $this->service->update(99999, ['market_direction' => '调整']);

        $this->assertFalse($result);
    }

    // T-SUM-10: 有异动消息但无热点时也能生成总结
    public function test_generate_summary_with_only_alerts(): void
    {
        $this->createAlert();

        $mockAi = $this->createMock(AiService::class);
        $mockAi->method('analyzeDailySummary')->willReturn([
            'market_direction' => '弱势调整',
            'ai_analysis' => '市场热点散乱',
            'hot_concepts' => '',
            'risk_warning' => '注意风险',
        ]);

        $service = new SummaryService($mockAi);
        $result = $service->generateSummary();

        $this->assertNotNull($result);
        $this->assertEquals('弱势调整', $result->market_direction);
    }
}
