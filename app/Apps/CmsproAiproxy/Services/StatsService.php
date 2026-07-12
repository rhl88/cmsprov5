<?php

namespace App\Apps\CmsproAiproxy\Services;

use App\Apps\CmsproAiproxy\Models\Log;
use App\Http\Responses\ApiResponse;
use Illuminate\Support\Facades\DB;

class StatsService
{
    /**
     * 获取概览统计
     */
    public function getOverview(array $params): array
    {
        $dateRange = $this->getDateRange($params);

        $baseQuery = Log::whereBetween('create_time', $dateRange);

        $totalRequests = (clone $baseQuery)->count();
        $successRequests = (clone $baseQuery)->where('status', 1)->orWhere('status', 2)->count();
        $failedRequests = (clone $baseQuery)->where('status', 0)->count();
        $fallbackRequests = (clone $baseQuery)->where('status', 2)->count();
        $totalTokens = (clone $baseQuery)->sum('total_tokens');
        $avgDuration = (clone $baseQuery)->avg('duration_ms');
        $successRate = $totalRequests > 0 ? round($successRequests / $totalRequests * 100, 1) : 0;

        return ApiResponse::success([
            'total_requests' => $totalRequests,
            'success_requests' => $successRequests,
            'failed_requests' => $failedRequests,
            'fallback_requests' => $fallbackRequests,
            'success_rate' => $successRate,
            'total_tokens' => (int) $totalTokens,
            'avg_duration_ms' => round($avgDuration ?? 0),
        ]);
    }

    /**
     * 按渠道统计
     */
    public function getByChannel(array $params): array
    {
        $dateRange = $this->getDateRange($params);

        $stats = Log::whereBetween('create_time', $dateRange)
            ->select('channel_id', 'channel_name', DB::raw('COUNT(*) as total'), DB::raw('SUM(CASE WHEN status > 0 THEN 1 ELSE 0 END) as success'), DB::raw('SUM(CASE WHEN status = 0 THEN 1 ELSE 0 END) as failed'), DB::raw('SUM(total_tokens) as total_tokens'), DB::raw('AVG(duration_ms) as avg_duration'))
            ->groupBy('channel_id', 'channel_name')
            ->orderByDesc('total')
            ->get();

        return ApiResponse::success($stats->toArray());
    }

    /**
     * 按模型类型统计
     */
    public function getByModelType(array $params): array
    {
        $dateRange = $this->getDateRange($params);

        $stats = Log::whereBetween('create_time', $dateRange)
            ->select('model_type', DB::raw('COUNT(*) as total'), DB::raw('SUM(total_tokens) as total_tokens'), DB::raw('AVG(duration_ms) as avg_duration'))
            ->groupBy('model_type')
            ->orderByDesc('total')
            ->get();

        return ApiResponse::success($stats->toArray());
    }

    /**
     * 按密钥统计
     */
    public function getByApiKey(array $params): array
    {
        $dateRange = $this->getDateRange($params);

        $stats = Log::whereBetween('create_time', $dateRange)
            ->whereNotNull('api_key_id')
            ->select('api_key_id', DB::raw('COUNT(*) as total'), DB::raw('SUM(CASE WHEN status > 0 THEN 1 ELSE 0 END) as success'), DB::raw('SUM(CASE WHEN status = 0 THEN 1 ELSE 0 END) as failed'), DB::raw('SUM(total_tokens) as total_tokens'), DB::raw('AVG(duration_ms) as avg_duration'))
            ->groupBy('api_key_id')
            ->orderByDesc('total')
            ->get();

        // 加载密钥名称
        $apiKeyIds = $stats->pluck('api_key_id')->unique()->toArray();
        $apiKeys = \App\Apps\CmsproAiproxy\Models\ApiKey::whereIn('id', $apiKeyIds)->pluck('name', 'id');

        $stats->each(function ($item) use ($apiKeys) {
            $item->api_key_name = $apiKeys[$item->api_key_id] ?? '未知密钥';
        });

        return ApiResponse::success($stats->toArray());
    }

    /**
     * 按日期趋势统计
     */
    public function getTrend(array $params): array
    {
        $dateRange = $this->getDateRange($params);

        $stats = Log::whereBetween('create_time', $dateRange)
            ->select(DB::raw('DATE(create_time) as date'), DB::raw('COUNT(*) as total'), DB::raw('SUM(CASE WHEN status > 0 THEN 1 ELSE 0 END) as success'), DB::raw('SUM(CASE WHEN status = 0 THEN 1 ELSE 0 END) as failed'), DB::raw('SUM(total_tokens) as total_tokens'))
            ->groupBy(DB::raw('DATE(create_time)'))
            ->orderBy('date')
            ->get();

        return ApiResponse::success($stats->toArray());
    }

    /**
     * 调用日志列表
     */
    public function getLogList(array $params): array
    {
        $query = Log::query();

        if (isset($params['channel_id']) && $params['channel_id'] !== '') {
            $query->where('channel_id', $params['channel_id']);
        }
        if (isset($params['model']) && $params['model'] !== '') {
            $query->where('model', $params['model']);
        }
        if (isset($params['model_type']) && $params['model_type'] !== '') {
            $query->where('model_type', $params['model_type']);
        }
        if (isset($params['status']) && $params['status'] !== '') {
            $query->where('status', $params['status']);
        }
        if (isset($params['api_key_id']) && $params['api_key_id'] !== '') {
            $query->where('api_key_id', $params['api_key_id']);
        }
        if (isset($params['start_time']) && $params['start_time'] !== '') {
            $query->where('create_time', '>=', $params['start_time']);
        }
        if (isset($params['end_time']) && $params['end_time'] !== '') {
            $query->where('create_time', '<=', $params['end_time'] . ' 23:59:59');
        }

        $perPage = $params['per_page'] ?? 20;
        $items = $query->with('apiKey')->orderBy('id', 'desc')->paginate($perPage);
        $items->through(function ($item) {
            $data = $item->toArray();
            $data['api_key_name'] = $item->apiKey?->name;
            return $data;
        });

        return ApiResponse::paginate($items);
    }

    protected function getDateRange(array $params): array
    {
        $end = $params['end_date'] ?? now()->format('Y-m-d');
        $start = $params['start_date'] ?? now()->subDays(7)->format('Y-m-d');

        return [$start . ' 00:00:00', $end . ' 23:59:59'];
    }
}
