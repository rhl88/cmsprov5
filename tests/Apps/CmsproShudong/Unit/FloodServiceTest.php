<?php

namespace Tests\Apps\CmsproShudong\Unit;

use App\Apps\CmsproShudong\Models\Category;
use App\Apps\CmsproShudong\Models\Secret;
use App\Apps\CmsproShudong\Services\FloodService;
use Illuminate\Support\Facades\Cache;
use Tests\Apps\CmsproShudong\TestCase;

/**
 * 初爱树洞-防灌水服务单元测试
 * 验证时间间隔频率控制（Cache）与每日上限控制（数据库）
 */
class FloodServiceTest extends TestCase
{
    private FloodService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(FloodService::class);
        // 设置较短的防灌水间隔便于测试
        config(['apps.cmspro.shudong.flood_interval' => 1]);
        config(['apps.cmspro.shudong.visitor_daily_limit' => 2]);
        Cache::flush();
    }

    public function test_first_publish_is_allowed(): void
    {
        $this->assertTrue($this->service->check('secret', 'visitor-hash-1'));
    }

    public function test_publish_within_interval_is_blocked(): void
    {
        $this->service->record('secret', 'visitor-hash-2');
        $this->assertFalse($this->service->check('secret', 'visitor-hash-2'));
    }

    public function test_publish_after_interval_is_allowed(): void
    {
        // 设置间隔为 0 等同于无限制
        config(['apps.cmspro.shudong.flood_interval' => 0]);
        $this->service->record('secret', 'visitor-hash-3');
        $this->assertTrue($this->service->check('secret', 'visitor-hash-3'));
    }

    public function test_daily_limit_blocks_excess(): void
    {
        $category = Category::first();
        // 创建 2 条树洞（达到上限），create_time 设为当前时间以便当日统计命中
        Secret::create(['category_id' => $category->id, 'content' => 'c1', 'author_name' => 'a', 'visitor_id' => 'vh-1', 'create_time' => now()]);
        Secret::create(['category_id' => $category->id, 'content' => 'c2', 'author_name' => 'a', 'visitor_id' => 'vh-1', 'create_time' => now()]);
        // 第 3 条应被拒
        $this->assertFalse($this->service->checkDailyLimit('visitor', 'vh-1'));
    }
}
