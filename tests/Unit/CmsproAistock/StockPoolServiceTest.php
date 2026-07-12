<?php

namespace Tests\Unit\CmsproAistock;

use App\Apps\CmsproAistock\Models\HotTopic;
use App\Apps\CmsproAistock\Models\StockPool;
use App\Apps\CmsproAistock\Services\AiService;
use App\Apps\CmsproAistock\Services\StockPoolService;

/**
 * 个股池服务单元测试
 */
class StockPoolServiceTest extends AistockTestCase
{
    protected StockPoolService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new StockPoolService(new AiService());
    }

    // T-POOL-01: 手动添加个股到池中
    public function test_add_manual_success(): void
    {
        $result = $this->service->addManual('300750', '宁德时代', '新能源', '全球动力电池龙头');

        $this->assertTrue($result);
        $this->assertDatabaseHas('app_cmspro_aistock_stock_pool', [
            'stock_code' => '300750',
            'stock_name' => '宁德时代',
            'concept' => '新能源',
            'source' => StockPool::SOURCE_MANUAL,
            'status' => 1,
        ]);
    }

    // T-POOL-02: 重复添加同一股票应返回false
    public function test_add_manual_duplicate_returns_false(): void
    {
        $this->service->addManual('300750', '宁德时代', '新能源');

        $result = $this->service->addManual('300750', '宁德时代', '新能源');

        $this->assertFalse($result);
        $this->assertEquals(1, StockPool::count());
    }

    // T-POOL-03: 从池中移出个股
    public function test_remove_success(): void
    {
        $stock = $this->createStockPool(['stock_code' => '300750', 'stock_name' => '宁德时代']);

        $result = $this->service->remove($stock->id);

        $this->assertTrue($result);
        $this->assertEquals(0, StockPool::find($stock->id)->status);
        $this->assertNotEmpty(StockPool::find($stock->id)->out_pool_date);
    }

    // T-POOL-04: 移出不存在的个股应返回false
    public function test_remove_nonexistent_returns_false(): void
    {
        $result = $this->service->remove(99999);

        $this->assertFalse($result);
    }

    // T-POOL-05: 更新个股池 - 无热点数据时跳过
    public function test_update_pool_no_hot_topics(): void
    {
        $result = $this->service->updatePool();

        $this->assertEquals(['added' => 0, 'removed' => 0, 'kept' => 0, 'errors' => 0], $result);
    }

    // T-POOL-06: 更新个股池 - AI返回空结果时标记错误
    public function test_update_pool_ai_returns_empty(): void
    {
        $this->createHotTopic();

        $mockAi = $this->createMock(AiService::class);
        $mockAi->method('analyzeStockPool')->willReturn(null);

        $service = new StockPoolService($mockAi);
        $result = $service->updatePool();

        $this->assertEquals(1, $result['errors']);
        $this->assertEquals(0, $result['added']);
    }

    // T-POOL-07: 更新个股池 - AI推荐新个股时正确新增
    public function test_update_pool_adds_new_stocks(): void
    {
        $this->createHotTopic();
        $this->createConfigItem('pool_max_size', '100');

        $mockAi = $this->createMock(AiService::class);
        $mockAi->method('analyzeStockPool')->willReturn([
            'stocks' => [
                ['stock_code' => '300750', 'stock_name' => '宁德时代', 'concept' => '新能源', 'heat_score' => 95, 'reason' => '龙头标的'],
                ['stock_code' => '002594', 'stock_name' => '比亚迪', 'concept' => '新能源', 'heat_score' => 90, 'reason' => '销量领先'],
            ],
        ]);

        $service = new StockPoolService($mockAi);
        $result = $service->updatePool();

        $this->assertEquals(2, $result['added']);
        $this->assertEquals(0, $result['removed']);
        $this->assertEquals(0, $result['kept']);
        $this->assertDatabaseHas('app_cmspro_aistock_stock_pool', [
            'stock_code' => '300750',
            'source' => StockPool::SOURCE_AI,
            'status' => 1,
        ]);
    }

    // T-POOL-08: 更新个股池 - 不在推荐列表中的个股被移出
    public function test_update_pool_removes_old_stocks(): void
    {
        $this->createHotTopic();
        $this->createStockPool(['stock_code' => '600519', 'stock_name' => '贵州茅台', 'status' => 1]);
        $this->createConfigItem('pool_max_size', '100');

        $mockAi = $this->createMock(AiService::class);
        $mockAi->method('analyzeStockPool')->willReturn([
            'stocks' => [
                ['stock_code' => '300750', 'stock_name' => '宁德时代', 'concept' => '新能源', 'heat_score' => 95, 'reason' => '龙头标的'],
            ],
        ]);

        $service = new StockPoolService($mockAi);
        $result = $service->updatePool();

        $this->assertEquals(1, $result['added']);
        $this->assertEquals(1, $result['removed']);
        $this->assertEquals(0, $result['kept']);
    }

    // T-POOL-09: 更新个股池 - 已在池中的个股被保留
    public function test_update_pool_keeps_existing_stocks(): void
    {
        $this->createHotTopic();
        $this->createStockPool(['stock_code' => '300750', 'stock_name' => '宁德时代', 'status' => 1]);
        $this->createConfigItem('pool_max_size', '100');

        $mockAi = $this->createMock(AiService::class);
        $mockAi->method('analyzeStockPool')->willReturn([
            'stocks' => [
                ['stock_code' => '300750', 'stock_name' => '宁德时代', 'concept' => '新能源', 'heat_score' => 95, 'reason' => '龙头标的'],
            ],
        ]);

        $service = new StockPoolService($mockAi);
        $result = $service->updatePool();

        $this->assertEquals(0, $result['added']);
        $this->assertEquals(0, $result['removed']);
        $this->assertEquals(1, $result['kept']);
    }

    // T-POOL-10: 个股池超过上限时裁剪低热度个股
    public function test_update_pool_trims_excess_stocks(): void
    {
        $this->createHotTopic();
        $this->createConfigItem('pool_max_size', '2');

        // 创建3只已存在的个股
        $this->createStockPool(['stock_code' => '600519', 'heat_score' => 60, 'status' => 1]);
        $this->createStockPool(['stock_code' => '601398', 'heat_score' => 50, 'status' => 1]);
        $this->createStockPool(['stock_code' => '000001', 'heat_score' => 40, 'status' => 1]);

        $mockAi = $this->createMock(AiService::class);
        $mockAi->method('analyzeStockPool')->willReturn([
            'stocks' => [
                ['stock_code' => '300750', 'stock_name' => '宁德时代', 'concept' => '新能源', 'heat_score' => 95, 'reason' => '龙头标的'],
            ],
        ]);

        $service = new StockPoolService($mockAi);
        $result = $service->updatePool();

        // 新增1只，移出3只旧股中不在推荐列表的，裁剪后池中应不超过2只
        $poolCount = StockPool::inPool()->count();
        $this->assertLessThanOrEqual(2, $poolCount);
    }
}
