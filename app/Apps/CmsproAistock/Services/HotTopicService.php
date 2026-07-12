<?php

namespace App\Apps\CmsproAistock\Services;

use App\Apps\CmsproAistock\Models\HotTopic;
use App\Apps\CmsproAistock\Models\RawData;
use Illuminate\Support\Facades\Log;

/**
 * 热点分析服务
 * 定时处理原始数据，调用AI分析热点，存入hot_topics表
 */
class HotTopicService
{
    public function __construct(
        protected AiService $aiService
    ) {}

    /**
     * 执行热点分析
     */
    public function analyze(): array
    {
        $stats = ['analyzed' => 0, 'topics' => 0, 'errors' => 0];

        // 获取未分析的原始数据
        $maxBatch = config('apps.cmspro.aistock.ai.max_batch_size', 50);
        $rawDataList = RawData::where('is_analyzed', 0)
            ->orderBy('id', 'asc')
            ->limit($maxBatch)
            ->get();

        if ($rawDataList->isEmpty()) {
            return $stats;
        }

        $stats['analyzed'] = $rawDataList->count();

        // 调用AI分析
        $rawDataArray = $rawDataList->map(function ($item) {
            return [
                'id' => $item->id,
                'platform_name' => $item->platform_name,
                'title' => $item->title,
                'content' => $item->content,
                'keyword' => $item->keyword,
                'view_count' => $item->view_count,
                'like_count' => $item->like_count,
                'comment_count' => $item->comment_count,
                'share_count' => $item->share_count,
                'favorite_count' => $item->favorite_count,
                'author' => $item->author,
                'author_followers' => $item->author_followers,
                'is_verified' => $item->is_verified,
                'engagement_rate' => $item->engagement_rate,
                'heat_score' => $item->heat_score,
            ];
        })->toArray();

        $result = $this->aiService->analyzeHotTopics($rawDataArray);

        if (!$result || empty($result['topics'])) {
            // 标记为已分析，避免重复处理
            RawData::whereIn('id', $rawDataList->pluck('id'))->update(['is_analyzed' => 1]);
            $stats['errors'] = 1;
            return $stats;
        }

        // 写入热点表
        $today = now()->format('Y-m-d');
        $rank = HotTopic::where('analysis_date', $today)->max('rank') ?? 0;

        foreach ($result['topics'] as $topic) {
            $rank++;
            HotTopic::create([
                'title' => $topic['title'] ?? '',
                'concept' => $topic['concept'] ?? '',
                'heat_score' => (int) ($topic['heat_score'] ?? 0),
                'stock_codes' => $topic['stock_codes'] ?? '',
                'source_count' => $rawDataList->count(),
                'analysis_result' => $topic['analysis'] ?? '',
                'analysis_date' => $today,
                'rank' => $rank,
                'status' => 1,
            ]);
            $stats['topics']++;
        }

        // 标记原始数据为已分析
        RawData::whereIn('id', $rawDataList->pluck('id'))->update(['is_analyzed' => 1]);

        Log::info('热点分析完成', $stats);
        return $stats;
    }

    /**
     * 获取今日热点排名
     */
    public function getTodayHotTopics(int $limit = 20)
    {
        return HotTopic::where('analysis_date', now()->format('Y-m-d'))
            ->where('status', 1)
            ->orderBy('rank', 'asc')
            ->limit($limit)
            ->get();
    }
}
