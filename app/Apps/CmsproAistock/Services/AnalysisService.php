<?php

namespace App\Apps\CmsproAistock\Services;

use App\Apps\CmsproAistock\Models\Alert;
use App\Apps\CmsproAistock\Models\CrawlTask;
use App\Apps\CmsproAistock\Models\HotTopic;
use App\Apps\CmsproAistock\Models\Keyword;
use App\Apps\CmsproAistock\Models\RawData;
use App\Apps\CmsproAistock\Models\StockPool;
use Illuminate\Support\Facades\DB;

/**
 * 数据量化分析服务
 */
class AnalysisService
{
    /**
     * 获取热点趋势数据（近7天每日热点数量和平均热度）
     */
    public function getHotTopicTrend(int $days = 7): array
    {
        $startDate = now()->subDays($days - 1)->startOfDay();

        $dailyStats = HotTopic::where('create_time', '>=', $startDate)
            ->select(
                DB::raw("DATE(create_time) as date"),
                DB::raw("COUNT(*) as count"),
                DB::raw("ROUND(AVG(heat_score), 1) as avg_heat")
            )
            ->groupBy(DB::raw("DATE(create_time)"))
            ->orderBy('date')
            ->get()
            ->keyBy('date');

        $result = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $date = now()->subDays($i)->format('Y-m-d');
            $stat = $dailyStats->get($date);
            $result[] = [
                'date' => $date,
                'count' => $stat ? (int) $stat->count : 0,
                'avg_heat' => $stat ? (float) $stat->avg_heat : 0,
            ];
        }

        return $result;
    }

    /**
     * 获取概念分布（按概念方向统计热点数量）
     */
    public function getConceptDistribution(): array
    {
        $topics = HotTopic::where('status', 1)
            ->whereRaw("DATE(create_time) = CURDATE()")
            ->get(['concept']);

        $conceptCount = [];
        foreach ($topics as $topic) {
            if (empty($topic->concept)) {
                continue;
            }
            $concepts = array_map('trim', explode(',', $topic->concept));
            foreach ($concepts as $concept) {
                if (empty($concept)) {
                    continue;
                }
                $conceptCount[$concept] = ($conceptCount[$concept] ?? 0) + 1;
            }
        }

        arsort($conceptCount);

        return array_slice($conceptCount, 0, 15, true);
    }

    /**
     * 获取个股池分析数据
     */
    public function getStockPoolAnalysis(): array
    {
        $total = StockPool::inPool()->count();
        $monitoring = StockPool::inPool()->monitoring()->count();
        $aiSource = StockPool::inPool()->where('source', 'ai')->count();
        $manualSource = StockPool::inPool()->where('source', 'manual')->count();

        // 概念分布
        $stocks = StockPool::inPool()->get(['concept']);
        $conceptCount = [];
        foreach ($stocks as $stock) {
            if (empty($stock->concept)) {
                continue;
            }
            $concepts = array_map('trim', explode(',', $stock->concept));
            foreach ($concepts as $concept) {
                if (empty($concept)) {
                    continue;
                }
                $conceptCount[$concept] = ($conceptCount[$concept] ?? 0) + 1;
            }
        }
        arsort($conceptCount);

        return [
            'total' => $total,
            'monitoring' => $monitoring,
            'not_monitoring' => $total - $monitoring,
            'ai_source' => $aiSource,
            'manual_source' => $manualSource,
            'concept_distribution' => array_slice($conceptCount, 0, 10, true),
        ];
    }

    /**
     * 获取异动统计（近7天）
     */
    public function getAlertStats(int $days = 7): array
    {
        $startDate = now()->subDays($days - 1)->startOfDay();

        // 按日统计
        $dailyStats = Alert::where('create_time', '>=', $startDate)
            ->select(
                DB::raw("DATE(create_time) as date"),
                DB::raw("COUNT(*) as count")
            )
            ->groupBy(DB::raw("DATE(create_time)"))
            ->orderBy('date')
            ->get()
            ->keyBy('date');

        $trend = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $date = now()->subDays($i)->format('Y-m-d');
            $stat = $dailyStats->get($date);
            $trend[] = [
                'date' => $date,
                'count' => $stat ? (int) $stat->count : 0,
            ];
        }

        // 按类型统计
        $typeStats = Alert::where('create_time', '>=', $startDate)
            ->select('alert_type', DB::raw("COUNT(*) as count"))
            ->groupBy('alert_type')
            ->get()
            ->pluck('count', 'alert_type')
            ->toArray();

        // 按级别统计
        $levelStats = Alert::where('create_time', '>=', $startDate)
            ->select('alert_level', DB::raw("COUNT(*) as count"))
            ->groupBy('alert_level')
            ->get()
            ->pluck('count', 'alert_level')
            ->toArray();

        $typeMap = [
            1 => '大涨', 2 => '大跌', 3 => '放量',
            4 => '利好', 5 => '利空', 6 => '概念异动',
        ];
        $levelMap = [1 => '普通', 2 => '重要', 3 => '紧急'];

        return [
            'trend' => $trend,
            'type_distribution' => $typeStats,
            'type_labels' => $typeMap,
            'level_distribution' => $levelStats,
            'level_labels' => $levelMap,
            'total' => Alert::where('create_time', '>=', $startDate)->count(),
            'unread' => Alert::unread()->count(),
        ];
    }

    /**
     * 获取采集效率数据（近7天）
     */
    public function getCrawlEfficiency(int $days = 7): array
    {
        $startDate = now()->subDays($days - 1)->startOfDay();

        // 各平台采集量
        $platformStats = CrawlTask::where('create_time', '>=', $startDate)
            ->select('platform_id', DB::raw("COUNT(*) as total"), DB::raw("SUM(CASE WHEN status='success' THEN 1 ELSE 0 END) as success"))
            ->groupBy('platform_id')
            ->get();

        $platformData = [];
        foreach ($platformStats as $stat) {
            $platform = \App\Apps\CmsproAistock\Models\Platform::find($stat->platform_id);
            $platformData[] = [
                'name' => $platform ? $platform->name : '未知',
                'total' => (int) $stat->total,
                'success' => (int) $stat->success,
                'rate' => $stat->total > 0 ? round($stat->success / $stat->total * 100, 1) : 0,
            ];
        }

        // 每日采集量
        $dailyStats = CrawlTask::where('create_time', '>=', $startDate)
            ->select(
                DB::raw("DATE(create_time) as date"),
                DB::raw("COUNT(*) as total"),
                DB::raw("SUM(CASE WHEN status='success' THEN 1 ELSE 0 END) as success"),
                DB::raw("SUM(data_count) as data_count")
            )
            ->groupBy(DB::raw("DATE(create_time)"))
            ->orderBy('date')
            ->get()
            ->keyBy('date');

        $dailyTrend = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $date = now()->subDays($i)->format('Y-m-d');
            $stat = $dailyStats->get($date);
            $dailyTrend[] = [
                'date' => $date,
                'total' => $stat ? (int) $stat->total : 0,
                'success' => $stat ? (int) $stat->success : 0,
                'data_count' => $stat ? (int) $stat->data_count : 0,
            ];
        }

        return [
            'platform_stats' => $platformData,
            'daily_trend' => $dailyTrend,
        ];
    }

    /**
     * 获取关键词热度排名
     */
    public function getKeywordRanking(int $days = 7): array
    {
        $startDate = now()->subDays($days - 1)->startOfDay();

        // 统计原始数据中各关键词出现次数（raw_data 表存的是 keyword 字符串）
        $keywordStats = RawData::where('create_time', '>=', $startDate)
            ->select('keyword', DB::raw("COUNT(*) as count"))
            ->groupBy('keyword')
            ->orderByDesc('count')
            ->limit(20)
            ->get();

        $result = [];
        foreach ($keywordStats as $stat) {
            $kw = Keyword::where('keyword', $stat->keyword)->first();
            $result[] = [
                'keyword' => $stat->keyword ?: '未知',
                'category' => $kw ? $kw->category : '',
                'count' => (int) $stat->count,
            ];
        }

        return $result;
    }

    /**
     * 获取大屏概览数据
     */
    public function getDashboardOverview(): array
    {
        $today = now()->startOfDay();

        return [
            'today_hot_topics' => HotTopic::where('create_time', '>=', $today)->count(),
            'stock_pool_count' => StockPool::inPool()->count(),
            'unread_alerts' => Alert::unread()->count(),
            'published_summaries' => \App\Apps\CmsproAistock\Models\DailySummary::where('status', 'published')->count(),
            'total_raw_data' => RawData::where('create_time', '>=', $today)->count(),
            'crawl_success_rate' => $this->getTodayCrawlSuccessRate(),
        ];
    }

    /**
     * 获取实时异动列表（最近10条）
     */
    public function getRecentAlerts(int $limit = 10): array
    {
        return Alert::orderByDesc('create_time')
            ->limit($limit)
            ->get()
            ->map(function ($alert) {
                return [
                    'id' => $alert->id,
                    'stock_code' => $alert->stock_code ?? '',
                    'stock_name' => $alert->stock_name ?? '',
                    'alert_type' => $alert->alert_type,
                    'alert_level' => $alert->alert_level,
                    'content' => $alert->content,
                    'is_read' => $alert->is_read,
                    'create_time' => $alert->create_time ? $alert->create_time->format('Y-m-d H:i:s') : '',
                ];
            })
            ->toArray();
    }

    /**
     * 获取个股池TOP10（按热度评分）
     */
    public function getStockPoolTop10(): array
    {
        return StockPool::inPool()
            ->orderByDesc('heat_score')
            ->limit(10)
            ->get(['stock_code', 'stock_name', 'concept', 'heat_score', 'source'])
            ->toArray();
    }

    /**
     * 今日采集成功率
     */
    protected function getTodayCrawlSuccessRate(): float
    {
        $today = now()->startOfDay();
        $total = CrawlTask::where('create_time', '>=', $today)->count();
        if ($total === 0) {
            return 0.0;
        }
        $success = CrawlTask::where('create_time', '>=', $today)->where('status', 'success')->count();
        return round($success / $total * 100, 1);
    }
}
