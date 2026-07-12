<?php

namespace Tests\Unit\CmsproAistock;

use App\Apps\CmsproAistock\Models\HotTopic;
use App\Apps\CmsproAistock\Models\RawData;
use App\Apps\CmsproAistock\Services\AiService;
use App\Apps\CmsproAistock\Services\HotTopicService;

/**
 * 热点分析服务单元测试
 */
class HotTopicServiceTest extends AistockTestCase
{
    protected HotTopicService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new HotTopicService(new AiService());
    }

    // T-HOT-01: 无未分析数据时返回空统计
    public function test_analyze_no_raw_data(): void
    {
        $result = $this->service->analyze();

        $this->assertEquals(['analyzed' => 0, 'topics' => 0, 'errors' => 0], $result);
    }

    // T-HOT-02: AI分析失败时标记原始数据为已分析并返回错误
    public function test_analyze_ai_failure_marks_analyzed(): void
    {
        $this->createRawData(['is_analyzed' => 0]);
        $this->createRawData(['is_analyzed' => 0]);

        $mockAi = $this->createMock(AiService::class);
        $mockAi->method('analyzeHotTopics')->willReturn(null);

        $service = new HotTopicService($mockAi);
        $result = $service->analyze();

        $this->assertEquals(2, $result['analyzed']);
        $this->assertEquals(1, $result['errors']);
        $this->assertEquals(0, $result['topics']);
        // 所有原始数据应被标记为已分析
        $this->assertEquals(0, RawData::where('is_analyzed', 0)->count());
    }

    // T-HOT-03: AI返回空topics时标记原始数据为已分析
    public function test_analyze_ai_returns_empty_topics(): void
    {
        $this->createRawData(['is_analyzed' => 0]);

        $mockAi = $this->createMock(AiService::class);
        $mockAi->method('analyzeHotTopics')->willReturn(['topics' => []]);

        $service = new HotTopicService($mockAi);
        $result = $service->analyze();

        $this->assertEquals(1, $result['analyzed']);
        $this->assertEquals(1, $result['errors']);
        $this->assertEquals(0, RawData::where('is_analyzed', 0)->count());
    }

    // T-HOT-04: 成功分析热点并写入hot_topics表
    public function test_analyze_success(): void
    {
        $this->createRawData(['is_analyzed' => 0]);
        $this->createRawData(['is_analyzed' => 0]);

        $mockAi = $this->createMock(AiService::class);
        $mockAi->method('analyzeHotTopics')->willReturn([
            'topics' => [
                ['title' => '新能源汽车产业链爆发', 'concept' => '新能源', 'heat_score' => 95, 'stock_codes' => '300750,002594', 'analysis' => '市场高度关注'],
                ['title' => 'AI大模型算力需求激增', 'concept' => '人工智能', 'heat_score' => 90, 'stock_codes' => '002230,688256', 'analysis' => '算力需求增长'],
            ],
        ]);

        $service = new HotTopicService($mockAi);
        $result = $service->analyze();

        $this->assertEquals(2, $result['analyzed']);
        $this->assertEquals(2, $result['topics']);
        $this->assertEquals(0, $result['errors']);
        $this->assertEquals(0, RawData::where('is_analyzed', 0)->count());
        $this->assertEquals(2, HotTopic::count());

        // 验证热点数据
        $this->assertDatabaseHas('app_cmspro_aistock_hot_topics', [
            'title' => '新能源汽车产业链爆发',
            'concept' => '新能源',
            'heat_score' => 95,
            'rank' => 1,
        ]);
        $this->assertDatabaseHas('app_cmspro_aistock_hot_topics', [
            'title' => 'AI大模型算力需求激增',
            'rank' => 2,
        ]);
    }

    // T-HOT-05: 已分析数据不被重复处理
    public function test_analyze_skips_analyzed_data(): void
    {
        $this->createRawData(['is_analyzed' => 1]);

        $result = $this->service->analyze();

        $this->assertEquals(['analyzed' => 0, 'topics' => 0, 'errors' => 0], $result);
    }

    // T-HOT-06: 多次分析时排名递增
    public function test_analyze_rank_increments(): void
    {
        // 第一次分析：已有1条热点
        $this->createHotTopic(['rank' => 1]);
        $this->createRawData(['is_analyzed' => 0]);

        $mockAi = $this->createMock(AiService::class);
        $mockAi->method('analyzeHotTopics')->willReturn([
            'topics' => [
                ['title' => '新热点', 'concept' => '芯片', 'heat_score' => 80, 'stock_codes' => '688981', 'analysis' => '分析'],
            ],
        ]);

        $service = new HotTopicService($mockAi);
        $result = $service->analyze();

        $this->assertEquals(1, $result['topics']);
        // 新热点的排名应为2（在已有rank=1之后）
        $this->assertDatabaseHas('app_cmspro_aistock_hot_topics', [
            'title' => '新热点',
            'rank' => 2,
        ]);
    }

    // T-HOT-07: 获取今日热点排名
    public function test_get_today_hot_topics(): void
    {
        $this->createHotTopic(['rank' => 2, 'heat_score' => 80]);
        $this->createHotTopic(['rank' => 1, 'heat_score' => 95]);
        // 非今日数据
        $this->createHotTopic(['analysis_date' => '2025-01-01', 'rank' => 1]);

        $result = $this->service->getTodayHotTopics();

        $this->assertCount(2, $result);
        // 按rank升序
        $this->assertEquals(1, $result[0]->rank);
        $this->assertEquals(2, $result[1]->rank);
    }
}
