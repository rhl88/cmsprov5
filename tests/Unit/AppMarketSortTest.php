<?php

namespace Tests\Unit;

use App\Services\AppMarketService;
use PHPUnit\Framework\TestCase;

/**
 * 市场应用列表排序单元测试（sortMarketItems）：
 * 远程市场接口的列表结构不返回 updated_at/created_at，时间类排序需按 latest_version 兜底，
 * 且始终忽略服务端 is_featured 优先级（推荐应用不得混排到前面）。
 */
class AppMarketSortTest extends TestCase
{
    /** 构造市场应用条目（仅保留排序相关字段，模拟远程列表返回结构） */
    private function item(string $appId, string $version, array $extra = []): array
    {
        return array_merge([
            'app_id' => $appId,
            'name' => $appId,
            'latest_version' => $version,
            'is_featured' => 0,
        ], $extra);
    }

    public function test_sorts_by_latest_version_when_updated_at_missing(): void
    {
        $items = [
            $this->item('a', '1.0.0'),
            $this->item('b', '2.22.4'),
            $this->item('c', '1.6.113'),
            $this->item('d', '0.9.9'),
        ];

        $sorted = AppMarketService::sortMarketItems($items, 'updated', false);

        $this->assertSame(['b', 'c', 'a', 'd'], array_column($sorted, 'app_id'));
    }

    public function test_featured_flag_does_not_affect_time_sorting(): void
    {
        $items = [
            $this->item('featured-old', '1.0.0', ['is_featured' => 1]),
            $this->item('plain-new', '2.0.0'),
        ];

        $sorted = AppMarketService::sortMarketItems($items, 'updated', false);

        $this->assertSame(['plain-new', 'featured-old'], array_column($sorted, 'app_id'));
    }

    public function test_sorts_by_updated_at_when_field_present(): void
    {
        $items = [
            $this->item('old', '1.0.0', ['updated_at' => '2026-01-01 00:00:00']),
            $this->item('new', '1.0.0', ['updated_at' => '2026-12-01 00:00:00']),
        ];

        $sorted = AppMarketService::sortMarketItems($items, 'updated', false);

        $this->assertSame(['new', 'old'], array_column($sorted, 'app_id'));
    }

    public function test_numeric_fields_sort_descending_by_default(): void
    {
        $items = [
            $this->item('low', '1.0.0', ['downloads' => 5]),
            $this->item('high', '1.0.0', ['downloads' => 120]),
        ];

        $sorted = AppMarketService::sortMarketItems($items, 'downloads', false);

        $this->assertSame(['high', 'low'], array_column($sorted, 'app_id'));
    }

    public function test_asc_order_reverses_version_sorting(): void
    {
        $items = [
            $this->item('b', '2.0.0'),
            $this->item('a', '1.0.0'),
        ];

        $sorted = AppMarketService::sortMarketItems($items, 'updated', true);

        $this->assertSame(['a', 'b'], array_column($sorted, 'app_id'));
    }

    public function test_empty_and_single_item_lists_pass_through(): void
    {
        $this->assertSame([], AppMarketService::sortMarketItems([], 'updated', false));
        $single = [$this->item('only', '1.0.0')];
        $this->assertSame(['only'], array_column(AppMarketService::sortMarketItems($single, 'updated', false), 'app_id'));
    }
}
