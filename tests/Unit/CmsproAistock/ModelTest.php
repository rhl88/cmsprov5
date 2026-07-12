<?php

namespace Tests\Unit\CmsproAistock;

use App\Apps\CmsproAistock\Models\Platform;
use App\Apps\CmsproAistock\Models\Keyword;
use App\Apps\CmsproAistock\Models\CrawlTask;
use App\Apps\CmsproAistock\Models\RawData;
use App\Apps\CmsproAistock\Models\HotTopic;
use App\Apps\CmsproAistock\Models\StockPool;
use App\Apps\CmsproAistock\Models\Alert;
use App\Apps\CmsproAistock\Models\DailySummary;

/**
 * 模型单元测试
 * 测试各模型的属性、访问器、作用域等
 */
class ModelTest extends AistockTestCase
{
    // ========== Platform 模型 ==========

    // T-MOD-01: 平台类型文本访问器
    public function test_platform_type_text(): void
    {
        $platform = $this->createPlatform(['type' => Platform::TYPE_FINANCE_API]);
        $this->assertEquals('财经API', $platform->type_text);

        $platform = $this->createPlatform(['type' => Platform::TYPE_SOCIAL_MEDIA]);
        $this->assertEquals('社交媒体', $platform->type_text);
    }

    // T-MOD-02: 平台needCrawl判断 - 禁用状态不采集
    public function test_platform_need_crawl_disabled(): void
    {
        $platform = $this->createPlatform(['status' => 0]);
        $this->assertFalse($platform->needCrawl());
    }

    // T-MOD-03: 平台needCrawl判断 - 从未采集过需要采集
    public function test_platform_need_crawl_never_crawled(): void
    {
        $platform = $this->createPlatform(['last_crawled_at' => null, 'status' => 1]);
        $this->assertTrue($platform->needCrawl());
    }

    // T-MOD-04: 平台needCrawl判断 - 间隔内不采集
    public function test_platform_need_crawl_within_interval(): void
    {
        $platform = $this->createPlatform([
            'last_crawled_at' => now()->subMinutes(10),
            'crawl_interval' => 30,
            'status' => 1,
        ]);
        $this->assertFalse($platform->needCrawl());
    }

    // T-MOD-05: 平台needCrawl判断 - 超过间隔需要采集
    public function test_platform_need_crawl_past_interval(): void
    {
        $platform = $this->createPlatform([
            'last_crawled_at' => now()->subMinutes(60),
            'crawl_interval' => 30,
            'status' => 1,
        ]);
        $this->assertTrue($platform->needCrawl());
    }

    // ========== Keyword 模型 ==========

    // T-MOD-06: 关键词平台ID列表访问器
    public function test_keyword_platform_id_list(): void
    {
        $keyword = $this->createKeyword(['platform_ids' => '1,2,3']);
        $this->assertEquals([1, 2, 3], $keyword->platform_id_list);

        $keyword = $this->createKeyword(['platform_ids' => '']);
        $this->assertEquals([], $keyword->platform_id_list);
    }

    // T-MOD-07: 关键词是否适用于指定平台
    public function test_keyword_is_for_platform(): void
    {
        $keyword = $this->createKeyword(['platform_ids' => '1,2']);
        $this->assertTrue($keyword->isForPlatform(1));
        $this->assertTrue($keyword->isForPlatform(2));
        $this->assertFalse($keyword->isForPlatform(3));

        // 空平台ID表示适用于所有平台
        $keyword = $this->createKeyword(['platform_ids' => '']);
        $this->assertTrue($keyword->isForPlatform(1));
    }

    // ========== CrawlTask 模型 ==========

    // T-MOD-08: 采集任务状态文本访问器
    public function test_crawl_task_status_text(): void
    {
        $task = CrawlTask::create([
            'platform_id' => 1,
            'platform_name' => '测试',
            'keyword' => '新能源',
            'status' => CrawlTask::STATUS_SUCCESS,
        ]);
        $this->assertEquals('成功', $task->status_text);

        $task->update(['status' => CrawlTask::STATUS_FAILED]);
        $this->assertEquals('失败', $task->fresh()->status_text);
    }

    // ========== HotTopic 模型 ==========

    // T-MOD-09: 热点股票代码列表访问器
    public function test_hot_topic_stock_code_list(): void
    {
        $topic = $this->createHotTopic(['stock_codes' => '300750,002594,600104']);
        $this->assertEquals(['300750', '002594', '600104'], $topic->stock_code_list);

        $topic = $this->createHotTopic(['stock_codes' => '']);
        $this->assertEquals([], $topic->stock_code_list);
    }

    // T-MOD-10: 热度等级访问器
    public function test_hot_topic_heat_level(): void
    {
        $topic = $this->createHotTopic(['heat_score' => 95]);
        $this->assertEquals('极高', $topic->heat_level);

        $topic = $this->createHotTopic(['heat_score' => 70]);
        $this->assertEquals('高', $topic->heat_level);

        $topic = $this->createHotTopic(['heat_score' => 50]);
        $this->assertEquals('中', $topic->heat_level);

        $topic = $this->createHotTopic(['heat_score' => 30]);
        $this->assertEquals('低', $topic->heat_level);
    }

    // ========== StockPool 模型 ==========

    // T-MOD-11: 个股池来源文本访问器
    public function test_stock_pool_source_text(): void
    {
        $stock = $this->createStockPool(['source' => StockPool::SOURCE_AI]);
        $this->assertEquals('AI筛选', $stock->source_text);

        $stock = $this->createStockPool(['source' => StockPool::SOURCE_MANUAL]);
        $this->assertEquals('手动添加', $stock->source_text);
    }

    // T-MOD-12: 个股池作用域 - inPool
    public function test_stock_pool_scope_in_pool(): void
    {
        $this->createStockPool(['status' => 1]);
        $this->createStockPool(['status' => 0]);

        $this->assertEquals(1, StockPool::inPool()->count());
    }

    // T-MOD-13: 个股池作用域 - monitoring
    public function test_stock_pool_scope_monitoring(): void
    {
        $this->createStockPool(['is_monitoring' => 1, 'status' => 1]);
        $this->createStockPool(['is_monitoring' => 0, 'status' => 1]);
        $this->createStockPool(['is_monitoring' => 1, 'status' => 0]);

        $this->assertEquals(1, StockPool::monitoring()->count());
    }

    // ========== Alert 模型 ==========

    // T-MOD-14: 异动类型文本访问器
    public function test_alert_type_text(): void
    {
        $alert = $this->createAlert(['alert_type' => Alert::TYPE_RISE]);
        $this->assertEquals('大涨', $alert->alert_type_text);

        $alert = $this->createAlert(['alert_type' => Alert::TYPE_FALL]);
        $this->assertEquals('大跌', $alert->alert_type_text);

        $alert = $this->createAlert(['alert_type' => Alert::TYPE_CONCEPT]);
        $this->assertEquals('概念异动', $alert->alert_type_text);
    }

    // T-MOD-15: 提示级别文本访问器
    public function test_alert_level_text(): void
    {
        $alert = $this->createAlert(['alert_level' => Alert::LEVEL_NORMAL]);
        $this->assertEquals('普通', $alert->alert_level_text);

        $alert = $this->createAlert(['alert_level' => Alert::LEVEL_IMPORTANT]);
        $this->assertEquals('重要', $alert->alert_level_text);

        $alert = $this->createAlert(['alert_level' => Alert::LEVEL_URGENT]);
        $this->assertEquals('紧急', $alert->alert_level_text);
    }

    // T-MOD-16: 异动未读作用域
    public function test_alert_scope_unread(): void
    {
        $this->createAlert(['is_read' => 0]);
        $this->createAlert(['is_read' => 1]);

        $this->assertEquals(1, Alert::unread()->count());
    }

    // ========== DailySummary 模型 ==========

    // T-MOD-17: 午盘总结状态文本访问器
    public function test_daily_summary_status_text(): void
    {
        $summary = $this->createDailySummary(['status' => DailySummary::STATUS_DRAFT]);
        $this->assertEquals('草稿', $summary->status_text);

        $summary = $this->createDailySummary(['status' => DailySummary::STATUS_PUBLISHED]);
        $this->assertEquals('已发布', $summary->status_text);
    }

    // T-MOD-18: 午盘总结热门概念列表访问器
    public function test_daily_summary_hot_concept_list(): void
    {
        $summary = $this->createDailySummary(['hot_concepts' => '新能源,人工智能,芯片']);
        $this->assertEquals(['新能源', '人工智能', '芯片'], $summary->hot_concept_list);

        $summary = $this->createDailySummary(['hot_concepts' => '']);
        $this->assertEquals([], $summary->hot_concept_list);
    }

    // T-MOD-19: 午盘总结已发布作用域
    public function test_daily_summary_scope_published(): void
    {
        $this->createDailySummary(['status' => DailySummary::STATUS_DRAFT]);
        $this->createDailySummary(['status' => DailySummary::STATUS_PUBLISHED]);

        $this->assertEquals(1, DailySummary::published()->count());
    }
}
