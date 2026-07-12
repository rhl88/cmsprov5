<?php

namespace Tests\Unit\CmsproAistock;

use App\Apps\CmsproAistock\Models\Alert;
use App\Apps\CmsproAistock\Models\StockPool;
use App\Apps\CmsproAistock\Services\AiService;
use App\Apps\CmsproAistock\Services\AlertService;
use Illuminate\Support\Facades\Http;

/**
 * 异动监控服务单元测试
 */
class AlertServiceTest extends AistockTestCase
{
    protected AlertService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new AlertService(new AiService());
    }

    // T-ALERT-01: 监控关闭时返回空统计
    public function test_monitor_disabled(): void
    {
        $this->createConfigItem('alert_monitor_enabled', '0');
        $this->createStockPool(['is_monitoring' => 1, 'status' => 1]);

        $result = $this->service->monitor();

        $this->assertEquals(['monitored' => 0, 'alerts' => 0, 'errors' => 0], $result);
    }

    // T-ALERT-02: 无监控个股时返回0
    public function test_monitor_no_monitoring_stocks(): void
    {
        $this->createConfigItem('alert_monitor_enabled', '1');
        $this->createStockPool(['is_monitoring' => 0, 'status' => 1]);

        $result = $this->service->monitor();

        $this->assertEquals(0, $result['monitored']);
    }

    // T-ALERT-03: 基础异动判断 - 大涨超阈值
    public function test_check_basic_alert_rise(): void
    {
        $stock = $this->createStockPool(['stock_code' => '300750', 'stock_name' => '宁德时代']);
        $stockData = ['change_percent' => 6.5];

        // 通过反射调用受保护方法
        $method = new \ReflectionMethod(AlertService::class, 'checkBasicAlert');
        $method->setAccessible(true);
        $result = $method->invoke($this->service, $stock, $stockData);

        $this->assertNotNull($result);
        $this->assertEquals(Alert::TYPE_RISE, $result['alert_type']);
        $this->assertEquals(Alert::LEVEL_IMPORTANT, $result['alert_level']);
        $this->assertStringContainsString('大涨', $result['title']);
    }

    // T-ALERT-04: 基础异动判断 - 大涨超2倍阈值为紧急
    public function test_check_basic_alert_rise_urgent(): void
    {
        $stock = $this->createStockPool(['stock_code' => '300750', 'stock_name' => '宁德时代']);
        $stockData = ['change_percent' => 12.0];

        $method = new \ReflectionMethod(AlertService::class, 'checkBasicAlert');
        $method->setAccessible(true);
        $result = $method->invoke($this->service, $stock, $stockData);

        $this->assertNotNull($result);
        $this->assertEquals(Alert::LEVEL_URGENT, $result['alert_level']);
    }

    // T-ALERT-05: 基础异动判断 - 大跌超阈值
    public function test_check_basic_alert_fall(): void
    {
        $stock = $this->createStockPool(['stock_code' => '300750', 'stock_name' => '宁德时代']);
        $stockData = ['change_percent' => -6.5];

        $method = new \ReflectionMethod(AlertService::class, 'checkBasicAlert');
        $method->setAccessible(true);
        $result = $method->invoke($this->service, $stock, $stockData);

        $this->assertNotNull($result);
        $this->assertEquals(Alert::TYPE_FALL, $result['alert_type']);
        $this->assertEquals(Alert::LEVEL_IMPORTANT, $result['alert_level']);
        $this->assertStringContainsString('大跌', $result['title']);
    }

    // T-ALERT-06: 基础异动判断 - 涨跌幅未超阈值返回null
    public function test_check_basic_alert_no_alert(): void
    {
        $stock = $this->createStockPool(['stock_code' => '300750', 'stock_name' => '宁德时代']);
        $stockData = ['change_percent' => 3.0];

        $method = new \ReflectionMethod(AlertService::class, 'checkBasicAlert');
        $method->setAccessible(true);
        $result = $method->invoke($this->service, $stock, $stockData);

        $this->assertNull($result);
    }

    // T-ALERT-07: 同股票同类型1小时内不重复告警
    public function test_no_duplicate_alerts_within_hour(): void
    {
        $stock = $this->createStockPool(['stock_code' => '300750', 'stock_name' => '宁德时代']);
        // 已存在1小时内的同类型告警
        $this->createAlert([
            'stock_code' => '300750',
            'alert_type' => Alert::TYPE_RISE,
            'alert_time' => now()->subMinutes(30),
        ]);

        $alertData = [
            'alert_type' => Alert::TYPE_RISE,
            'title' => '宁德时代 大涨 6.50%',
            'content' => '涨幅超阈值',
            'alert_level' => Alert::LEVEL_IMPORTANT,
        ];

        $method = new \ReflectionMethod(AlertService::class, 'createAlert');
        $method->setAccessible(true);
        $method->invoke($this->service, $stock, $alertData);

        // 不应创建新告警
        $this->assertEquals(1, Alert::count());
    }

    // T-ALERT-08: 获取股票交易所前缀
    public function test_get_stock_prefix(): void
    {
        $method = new \ReflectionMethod(AlertService::class, 'getStockPrefix');
        $method->setAccessible(true);

        // 6开头：上海主板
        $this->assertEquals('1.', $method->invoke($this->service, '600519'));
        // 0开头：深圳主板
        $this->assertEquals('0.', $method->invoke($this->service, '000001'));
        // 3开头：创业板
        $this->assertEquals('0.', $method->invoke($this->service, '300750'));
    }
}
