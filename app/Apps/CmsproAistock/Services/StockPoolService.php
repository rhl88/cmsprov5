<?php

namespace App\Apps\CmsproAistock\Services;

use App\Apps\CmsproAistock\Models\HotTopic;
use App\Apps\CmsproAistock\Models\StockPool;
use Illuminate\Support\Facades\Log;

/**
 * 个股池服务
 * 根据热点分析结果维护100支个股池
 */
class StockPoolService
{
    public function __construct(
        protected AiService $aiService
    ) {}

    /**
     * 更新个股池
     */
    public function updatePool(): array
    {
        $stats = ['added' => 0, 'removed' => 0, 'kept' => 0, 'errors' => 0];

        // 获取今日热点
        $hotTopics = HotTopic::where('analysis_date', now()->format('Y-m-d'))
            ->where('status', 1)
            ->orderBy('rank', 'asc')
            ->limit(20)
            ->get()
            ->toArray();

        if (empty($hotTopics)) {
            Log::info('个股池更新：无热点数据，跳过');
            return $stats;
        }

        // 获取配置的个股池上限
        $maxSize = (int) $this->getConfigValue('pool_max_size', '100');

        // 调用AI推荐个股
        $result = $this->aiService->analyzeStockPool($hotTopics, $maxSize);

        if (!$result || empty($result['stocks'])) {
            $stats['errors'] = 1;
            return $stats;
        }

        $recommendedStocks = $result['stocks'];
        $recommendedCodes = collect($recommendedStocks)->pluck('stock_code')->toArray();

        // 获取当前在池中的个股
        $currentPool = StockPool::inPool()->get();
        $currentCodes = $currentPool->pluck('stock_code')->toArray();

        // 标记移出的个股（当前在池但不在推荐列表中）
        foreach ($currentPool as $stock) {
            if (!in_array($stock->stock_code, $recommendedCodes)) {
                $stock->update([
                    'status' => 0,
                    'out_pool_date' => now()->format('Y-m-d'),
                ]);
                $stats['removed']++;
            } else {
                $stats['kept']++;
            }
        }

        // 新增推荐的个股
        $today = now()->format('Y-m-d');
        foreach ($recommendedStocks as $stock) {
            $code = $stock['stock_code'] ?? '';
            if (empty($code) || in_array($code, $currentCodes)) {
                continue;
            }

            StockPool::create([
                'stock_code' => $code,
                'stock_name' => $stock['stock_name'] ?? '',
                'concept' => $stock['concept'] ?? '',
                'heat_score' => (int) ($stock['heat_score'] ?? 0),
                'source' => StockPool::SOURCE_AI,
                'ai_reason' => $stock['reason'] ?? '',
                'is_monitoring' => 1,
                'status' => 1,
                'in_pool_date' => $today,
            ]);
            $stats['added']++;
        }

        // 控制总数在maxSize以内
        $this->trimPool($maxSize);

        Log::info('个股池更新完成', $stats);
        return $stats;
    }

    /**
     * 手动添加个股到池中
     */
    public function addManual(string $stockCode, string $stockName, string $concept = '', string $reason = ''): bool
    {
        // 检查是否已在池中
        $exists = StockPool::where('stock_code', $stockCode)
            ->where('status', 1)
            ->exists();

        if ($exists) {
            return false;
        }

        StockPool::create([
            'stock_code' => $stockCode,
            'stock_name' => $stockName,
            'concept' => $concept,
            'heat_score' => 0,
            'source' => StockPool::SOURCE_MANUAL,
            'ai_reason' => $reason,
            'is_monitoring' => 1,
            'status' => 1,
            'in_pool_date' => now()->format('Y-m-d'),
        ]);

        return true;
    }

    /**
     * 从池中移出个股
     */
    public function remove(int $id): bool
    {
        $stock = StockPool::find($id);
        if (!$stock) {
            return false;
        }

        $stock->update([
            'status' => 0,
            'out_pool_date' => now()->format('Y-m-d'),
        ]);

        return true;
    }

    /**
     * 控制个股池数量在上限以内
     */
    protected function trimPool(int $maxSize): void
    {
        $count = StockPool::inPool()->count();
        if ($count <= $maxSize) {
            return;
        }

        // 按热度评分升序，移出热度最低的
        $toRemove = StockPool::inPool()
            ->orderBy('heat_score', 'asc')
            ->limit($count - $maxSize)
            ->get();

        foreach ($toRemove as $stock) {
            $stock->update([
                'status' => 0,
                'out_pool_date' => now()->format('Y-m-d'),
            ]);
        }
    }

    /**
     * 从数据库读取配置值
     */
    protected function getConfigValue(string $name, string $default = ''): string
    {
        try {
            $value = \App\Models\ConfigItem::where('code', 'app_cmspro_aistock_' . $name)->value('value');
            return $value ?? $default;
        } catch (\Throwable $e) {
            return $default;
        }
    }
}
