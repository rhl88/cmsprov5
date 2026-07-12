<?php

namespace App\Apps\CmsproAistock\Services;

use App\Apps\CmsproAistock\Models\Alert;
use App\Apps\CmsproAistock\Models\DailySummary;
use App\Apps\CmsproAistock\Models\HotTopic;
use App\Apps\CmsproAistock\Models\StockPool;
use Illuminate\Support\Facades\Log;

/**
 * 午盘总结服务
 * 每日生成AI午盘分析，支持人工编辑补充
 */
class SummaryService
{
    public function __construct(
        protected AiService $aiService
    ) {}

    /**
     * 生成午盘总结
     */
    public function generateSummary(): ?DailySummary
    {
        $today = now()->format('Y-m-d');

        // 检查今日是否已生成
        $exists = DailySummary::where('summary_date', $today)->exists();
        if ($exists) {
            Log::info('午盘总结已存在，跳过生成', ['date' => $today]);
            return null;
        }

        // 汇总当日数据
        $dailyData = $this->collectDailyData();
        if (empty($dailyData)) {
            Log::info('午盘总结：无当日数据，跳过生成');
            return null;
        }

        // 调用AI分析
        $result = $this->aiService->analyzeDailySummary($dailyData);
        if (!$result) {
            Log::error('午盘总结：AI分析失败');
            return null;
        }

        // 检查是否自动发布
        $autoPublish = $this->getConfigValue('auto_publish_summary', '0');

        $summary = DailySummary::create([
            'summary_date' => $today,
            'market_direction' => $result['market_direction'] ?? '',
            'ai_analysis' => $result['ai_analysis'] ?? '',
            'hot_concepts' => $result['hot_concepts'] ?? '',
            'risk_warning' => $result['risk_warning'] ?? '',
            'status' => $autoPublish === '1' ? DailySummary::STATUS_PUBLISHED : DailySummary::STATUS_DRAFT,
            'author_id' => 0,
        ]);

        Log::info('午盘总结生成完成', ['date' => $today, 'status' => $summary->status]);
        return $summary;
    }

    /**
     * 收集当日数据
     */
    protected function collectDailyData(): array
    {
        $today = now()->format('Y-m-d');

        // 今日热点
        $hotTopics = HotTopic::where('analysis_date', $today)
            ->where('status', 1)
            ->orderBy('rank', 'asc')
            ->limit(10)
            ->get()
            ->toArray();

        // 今日异动
        $alerts = Alert::whereDate('alert_time', $today)
            ->orderBy('alert_time', 'desc')
            ->limit(20)
            ->get()
            ->toArray();

        // 个股池概况
        $poolStats = [
            'total' => StockPool::inPool()->count(),
            'monitoring' => StockPool::monitoring()->count(),
        ];

        if (empty($hotTopics) && empty($alerts)) {
            return [];
        }

        return [
            'date' => $today,
            'hot_topics' => $hotTopics,
            'alerts' => $alerts,
            'pool_stats' => $poolStats,
        ];
    }

    /**
     * 发布午盘总结
     */
    public function publish(int $id, int $authorId): bool
    {
        $summary = DailySummary::find($id);
        if (!$summary) {
            return false;
        }

        $summary->update([
            'status' => DailySummary::STATUS_PUBLISHED,
            'author_id' => $authorId,
        ]);

        return true;
    }

    /**
     * 更新午盘总结（人工编辑）
     */
    public function update(int $id, array $data): bool
    {
        $summary = DailySummary::find($id);
        if (!$summary) {
            return false;
        }

        $summary->update([
            'market_direction' => $data['market_direction'] ?? $summary->market_direction,
            'human_comment' => $data['human_comment'] ?? $summary->human_comment,
            'hot_concepts' => $data['hot_concepts'] ?? $summary->hot_concepts,
            'risk_warning' => $data['risk_warning'] ?? $summary->risk_warning,
        ]);

        return true;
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
