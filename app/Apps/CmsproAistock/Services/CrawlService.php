<?php

namespace App\Apps\CmsproAistock\Services;

use App\Apps\CmsproAistock\Models\CrawlTask;
use App\Apps\CmsproAistock\Models\Keyword;
use App\Apps\CmsproAistock\Models\Platform;
use App\Apps\CmsproAistock\Models\Proxy;
use App\Apps\CmsproAistock\Models\RawData;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * 数据采集服务
 * 根据平台配置和关键词执行数据采集
 */
class CrawlService
{
    /**
     * 执行采集任务
     * 遍历启用平台，按 crawl_interval 判断是否需要采集
     */
    public function crawl(): array
    {
        $stats = ['platforms' => 0, 'tasks' => 0, 'data_count' => 0, 'errors' => 0];

        $platforms = Platform::where('status', 1)->get();
        $stats['platforms'] = $platforms->count();

        foreach ($platforms as $platform) {
            if (!$platform->needCrawl()) {
                continue;
            }

            $apiParams = $this->parseJson($platform->api_params);

            // 无请求参数配置：列表数据采集，不依赖关键词
            if (empty($apiParams)) {
                $result = $this->crawlPlatformList($platform);
                $stats['tasks']++;
                $stats['data_count'] += $result['data_count'];
                if (!$result['success']) {
                    $stats['errors']++;
                }
                $platform->update(['last_crawled_at' => now()]);
                continue;
            }

            // 有请求参数配置：关键词采集
            $keywords = Keyword::where('status', 1)
                ->where(function ($query) use ($platform) {
                    $query->where('platform_ids', '')
                        ->orWhere('platform_ids', 'LIKE', "%{$platform->id}%");
                })
                ->get();

            foreach ($keywords as $keyword) {
                if (!$keyword->isForPlatform($platform->id)) {
                    continue;
                }

                $result = $this->crawlPlatformKeyword($platform, $keyword);
                $stats['tasks']++;
                $stats['data_count'] += $result['data_count'];
                if (!$result['success']) {
                    $stats['errors']++;
                }
            }

            // 更新平台最后采集时间
            $platform->update(['last_crawled_at' => now()]);
        }

        Log::info('采集任务完成', $stats);
        return $stats;
    }

    /**
     * 列表数据采集（无关键词，直接请求API获取列表数据）
     */
    public function crawlPlatformList(Platform $platform): array
    {
        $task = CrawlTask::create([
            'platform_id' => $platform->id,
            'platform_name' => $platform->name,
            'keyword' => '',
            'status' => CrawlTask::STATUS_RUNNING,
            'started_at' => now(),
        ]);

        try {
            $requestUrl = $platform->api_url;
            $task->update([
                'request_url' => $requestUrl,
                'request_headers' => $platform->api_headers ?: '{}',
                'request_params' => '{}',
            ]);

            $response = $this->sendListRequest($platform, $requestUrl);
            $responseCode = $response->status();
            $responseBody = $response->body();

            $task->update([
                'response_code' => $responseCode,
                'response_body' => $responseBody,
            ]);

            if (!$response->successful()) {
                throw new \Exception("HTTP请求失败，状态码：{$responseCode}");
            }

            $dataList = $this->parseResponse($platform, $responseBody);
            $dataCount = 0;

            foreach ($dataList as $item) {
                $exists = RawData::where('platform_id', $platform->id)
                    ->where('title', $item['title'] ?? '')
                    ->exists();

                if ($exists || empty($item['title'])) {
                    continue;
                }

                RawData::create([
                    'platform_id' => $platform->id,
                    'platform_name' => $platform->name,
                    'keyword' => '',
                    'title' => $item['title'] ?? '',
                    'content' => $item['content'] ?? '',
                    'source_url' => $item['source_url'] ?? '',
                    'view_count' => (int) ($item['view_count'] ?? 0),
                    'like_count' => (int) ($item['like_count'] ?? 0),
                    'comment_count' => (int) ($item['comment_count'] ?? 0),
                    'share_count' => (int) ($item['share_count'] ?? 0),
                    'favorite_count' => (int) ($item['favorite_count'] ?? 0),
                    'author' => $item['author'] ?? '',
                    'author_followers' => (int) ($item['author_followers'] ?? 0),
                    'is_verified' => (int) ($item['is_verified'] ?? 0),
                    'engagement_rate' => $this->calcEngagementRate($item),
                    'heat_score' => (int) ($item['heat_score'] ?? 0),
                    'published_at' => $item['published_at'] ?? null,
                    'raw_response' => $responseBody,
                    'is_analyzed' => 0,
                    'crawl_task_id' => $task->id,
                ]);
                $dataCount++;
            }

            $task->update([
                'status' => CrawlTask::STATUS_SUCCESS,
                'data_count' => $dataCount,
                'finished_at' => now(),
            ]);

            return ['success' => true, 'data_count' => $dataCount];
        } catch (\Throwable $e) {
            $task->update([
                'status' => CrawlTask::STATUS_FAILED,
                'error_message' => $e->getMessage(),
                'finished_at' => now(),
            ]);
            return ['success' => false, 'data_count' => 0];
        }
    }

    /**
     * 采集指定平台和关键词
     */
    public function crawlPlatformKeyword(Platform $platform, Keyword $keyword): array
    {
        // 创建采集任务记录
        $task = CrawlTask::create([
            'platform_id' => $platform->id,
            'platform_name' => $platform->name,
            'keyword' => $keyword->keyword,
            'status' => CrawlTask::STATUS_RUNNING,
            'started_at' => now(),
        ]);

        try {
            $requestUrl = $this->buildRequestUrl($platform, $keyword);
            $actualParams = $this->buildActualParams($platform, $keyword);
            $task->update([
                'request_url' => $requestUrl,
                'request_headers' => $platform->api_headers ?: '{}',
                'request_params' => $actualParams,
            ]);

            $response = $this->sendRequest($platform, $requestUrl);
            $responseCode = $response->status();
            $responseBody = $response->body();

            $task->update([
                'response_code' => $responseCode,
                'response_body' => $responseBody,
            ]);

            if (!$response->successful()) {
                throw new \Exception("HTTP请求失败，状态码：{$responseCode}");
            }

            // 解析数据
            $dataList = $this->parseResponse($platform, $responseBody, $keyword);
            $dataCount = 0;

            foreach ($dataList as $item) {
                // 去重：同平台同标题不重复存储
                $exists = RawData::where('platform_id', $platform->id)
                    ->where('title', $item['title'] ?? '')
                    ->exists();

                if ($exists || empty($item['title'])) {
                    continue;
                }

                RawData::create([
                    'platform_id' => $platform->id,
                    'platform_name' => $platform->name,
                    'keyword' => $keyword->keyword,
                    'title' => $item['title'] ?? '',
                    'content' => $item['content'] ?? '',
                    'source_url' => $item['source_url'] ?? '',
                    'view_count' => (int) ($item['view_count'] ?? 0),
                    'like_count' => (int) ($item['like_count'] ?? 0),
                    'comment_count' => (int) ($item['comment_count'] ?? 0),
                    'share_count' => (int) ($item['share_count'] ?? 0),
                    'favorite_count' => (int) ($item['favorite_count'] ?? 0),
                    'author' => $item['author'] ?? '',
                    'author_followers' => (int) ($item['author_followers'] ?? 0),
                    'is_verified' => (int) ($item['is_verified'] ?? 0),
                    'engagement_rate' => $this->calcEngagementRate($item),
                    'heat_score' => (int) ($item['heat_score'] ?? 0),
                    'published_at' => $item['published_at'] ?? null,
                    'raw_response' => $responseBody,
                    'is_analyzed' => 0,
                    'crawl_task_id' => $task->id,
                ]);
                $dataCount++;
            }

            $task->update([
                'status' => CrawlTask::STATUS_SUCCESS,
                'data_count' => $dataCount,
                'finished_at' => now(),
            ]);

            return ['success' => true, 'data_count' => $dataCount];
        } catch (\Throwable $e) {
            $task->update([
                'status' => CrawlTask::STATUS_FAILED,
                'error_message' => $e->getMessage(),
                'finished_at' => now(),
            ]);

            Log::error('采集失败', [
                'platform' => $platform->name,
                'keyword' => $keyword->keyword,
                'error' => $e->getMessage(),
            ]);

            return ['success' => false, 'data_count' => 0];
        }
    }

    /**
     * 构建请求URL
     */
    protected function buildRequestUrl(Platform $platform, Keyword $keyword): string
    {
        $url = $platform->api_url;
        $params = $this->parseJson($platform->api_params, []);

        // 替换参数中的关键词占位符
        foreach ($params as $key => $value) {
            if (is_string($value)) {
                $params[$key] = str_replace('{keyword}', $keyword->keyword, $value);
            }
        }

        if ($platform->api_method === 'GET' && !empty($params)) {
            $queryString = http_build_query($params);
            $url .= (str_contains($url, '?') ? '&' : '?') . $queryString;
        }

        return $url;
    }

    /**
     * 构建实际请求参数（替换关键词占位符后的JSON）
     */
    protected function buildActualParams(Platform $platform, Keyword $keyword): string
    {
        $params = $this->parseJson($platform->api_params, []);
        foreach ($params as $key => $value) {
            if (is_string($value)) {
                $params[$key] = str_replace('{keyword}', $keyword->keyword, $value);
            }
        }
        return json_encode($params, JSON_UNESCAPED_UNICODE);
    }

    /**
     * 发送HTTP请求
     */
    protected function sendRequest(Platform $platform, string $url)
    {
        $headers = $this->parseJson($platform->api_headers, []);
        $timeout = config('apps.cmspro.aistock.crawl.timeout', 30);
        $userAgent = config('apps.cmspro.aistock.crawl.user_agent', 'CmsPro-AIStock/1.0');

        $headers['User-Agent'] = $userAgent;

        $http = Http::withHeaders($headers)->timeout($timeout)->withOptions(['verify' => false]);
        $http = $this->applyProxy($http);

        if ($platform->api_method === 'POST') {
            $params = $this->parseJson($platform->api_params, []);
            return $http->post($url, $params);
        }

        return $http->get($url);
    }

    /**
     * 发送列表采集请求（不带关键词参数）
     */
    protected function sendListRequest(Platform $platform, string $url)
    {
        $headers = $this->parseJson($platform->api_headers, []);
        $timeout = config('apps.cmspro.aistock.crawl.timeout', 30);
        $userAgent = config('apps.cmspro.aistock.crawl.user_agent', 'CmsPro-AIStock/1.0');

        $headers['User-Agent'] = $userAgent;

        $http = Http::withHeaders($headers)->timeout($timeout)->withOptions(['verify' => false]);
        $http = $this->applyProxy($http);

        if ($platform->api_method === 'POST') {
            return $http->post($url);
        }

        return $http->get($url);
    }

    /**
     * 应用代理配置
     */
    protected function applyProxy($http)
    {
        try {
            $proxyEnabled = \App\Models\ConfigItem::where('code', 'app_cmspro_aistock_proxy_enabled')->value('value');
        } catch (\Throwable $e) {
            $proxyEnabled = 0;
        }

        if ($proxyEnabled != 1) {
            return $http;
        }

        // 读取代理模式：round_robin（轮询）或 random（随机）
        $proxyMode = 'round_robin';
        try {
            $mode = \App\Models\ConfigItem::where('code', 'app_cmspro_aistock_proxy_mode')->value('value');
            if ($mode === 'random') {
                $proxyMode = 'random';
            }
        } catch (\Throwable $e) {
            // 默认轮询
        }

        $proxy = $proxyMode === 'random' ? Proxy::getRandom() : Proxy::getAvailable();
        if (!$proxy) {
            Log::warning('代理功能已开启但无可用代理');
            return $http;
        }

        $proxyUrl = $proxy->getProxyUrl();
        Log::info("使用代理[{$proxyMode}]: {$proxy->host}:{$proxy->port}");

        return $http->withOptions(['proxy' => $proxyUrl]);
    }

    /**
     * 解析响应数据
     */
    protected function parseResponse(Platform $platform, string $responseBody, ?Keyword $keyword = null): array
    {
        $parseRule = $this->parseJson($platform->parse_rule, []);
        if (empty($parseRule['data_path'])) {
            return [];
        }

        $data = json_decode($responseBody, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            return [];
        }

        // 按点号路径获取数据列表
        $items = $this->getDataByPath($data, $parseRule['data_path']);
        if (!is_array($items)) {
            return [];
        }

        $fields = $parseRule['fields'] ?? [];
        $dateFormat = $parseRule['date_format'] ?? 'Y-m-d H:i:s';
        $result = [];

        foreach ($items as $item) {
            $parsed = [];
            foreach ($fields as $localField => $remoteField) {
                $value = $item[$remoteField] ?? '';
                // 处理日期格式
                if ($localField === 'published_at' && !empty($value)) {
                    $value = $this->parseDate($value, $dateFormat);
                }
                $parsed[$localField] = $value;
            }
            $result[] = $parsed;
        }

        return $result;
    }

    /**
     * 重试失败的采集任务
     */
    public function retryTask(int $taskId): array
    {
        $task = CrawlTask::find($taskId);
        if (!$task) {
            throw new \Exception('任务不存在');
        }

        $platform = Platform::find($task->platform_id);
        if (!$platform) {
            throw new \Exception('平台不存在或已删除');
        }

        // 更新任务状态为执行中
        $task->update([
            'status' => 1,
            'error_message' => '',
            'response_code' => 0,
            'data_count' => 0,
            'started_at' => now(),
            'finished_at' => null,
        ]);

        try {
            $url = $task->request_url ?: $this->buildUrl($platform);

            $http = Http::withHeaders(
                $task->request_headers ? json_decode($task->request_headers, true) : []
            )
                ->timeout(config('apps.cmspro.aistock.crawl.timeout', 30))
                ->withOptions(['verify' => false]);
            $http = $this->applyProxy($http);

            // 发送请求
            if ($platform->api_method === 'POST') {
                $params = $task->request_params
                    ? json_decode($task->request_params, true)
                    : ($task->keyword ? json_decode($this->buildActualParams($platform, Keyword::where('keyword', $task->keyword)->first()), true) : []);
                $response = $http->post($url, $params);
            } else {
                $response = $http->get($url);
            }

            $statusCode = $response->status();
            $body = $response->body();

            // 解析数据
            $keywordObj = $task->keyword ? Keyword::where('keyword', $task->keyword)->first() : null;
            $parsedData = $this->parseResponse($platform, $body, $keywordObj);

            // 存储原始数据（去重）
            $savedCount = 0;
            foreach ($parsedData as $item) {
                $exists = RawData::where('platform_id', $platform->id)
                    ->where('title', $item['title'] ?? '')
                    ->exists();
                if (!$exists && !empty($item['title'])) {
                    $rawData = new RawData();
                    $rawData->platform_id = $platform->id;
                    $rawData->keyword = $task->keyword;
                    foreach ($item as $field => $value) {
                        if (in_array($field, ['title', 'content', 'url', 'author',
                            'view_count', 'like_count', 'comment_count', 'share_count',
                            'favorite_count', 'author_followers', 'is_verified',
                            'engagement_rate', 'heat_score'])) {
                            $rawData->$field = $value;
                        }
                        if ($field === 'published_at') {
                            $rawData->published_at = $value;
                        }
                    }
                    $rawData->save();
                    $savedCount++;
                }
            }

            // 更新任务状态
            $task->update([
                'status' => 2,
                'response_code' => $statusCode,
                'data_count' => $savedCount,
                'finished_at' => now(),
                'response_body' => mb_substr($body, 0, 50000),
            ]);

            return [
                'success' => true,
                'data_count' => $savedCount,
                'response_code' => $statusCode,
            ];
        } catch (\Exception $e) {
            $task->update([
                'status' => 3,
                'error_message' => mb_substr($e->getMessage(), 0, 2000),
                'finished_at' => now(),
            ]);
            throw $e;
        }
    }

    /**
     * 按点号路径获取数据
     */
    protected function getDataByPath(array $data, string $path)
    {
        $keys = explode('.', $path);
        $current = $data;

        foreach ($keys as $key) {
            if (!is_array($current) || !isset($current[$key])) {
                return null;
            }
            $current = $current[$key];
        }

        return $current;
    }

    /**
     * 解析日期
     */
    protected function parseDate($value, string $format): ?string
    {
        if (empty($value)) {
            return null;
        }

        try {
            if ($format === 'timestamp') {
                return date('Y-m-d H:i:s', is_numeric($value) ? (int) $value : strtotime($value));
            }
            return \Carbon\Carbon::parse($value)->format('Y-m-d H:i:s');
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * 安全解析JSON
     */
    protected function parseJson(?string $json, $default = null)
    {
        if (empty($json)) {
            return $default;
        }
        $data = json_decode($json, true);
        return json_last_error() === JSON_ERROR_NONE ? $data : $default;
    }

    /**
     * 计算互动率：(点赞+评论+转发)/阅读量
     */
    protected function calcEngagementRate(array $item): float
    {
        $views = (int) ($item['view_count'] ?? 0);
        if ($views <= 0) {
            return 0;
        }
        $engagement = (int) ($item['like_count'] ?? 0)
            + (int) ($item['comment_count'] ?? 0)
            + (int) ($item['share_count'] ?? 0);
        return round($engagement / $views, 4);
    }

    /**
     * 清理过期数据
     */
    public function cleanupOldData(int $retentionDays = 30): int
    {
        $cutoff = now()->subDays($retentionDays);

        // 清理原始数据
        $rawDeleted = RawData::where('create_time', '<', $cutoff)->delete();

        // 清理采集任务日志（保留7天）
        $taskCutoff = now()->subDays(7);
        $taskDeleted = CrawlTask::where('create_time', '<', $taskCutoff)->delete();

        Log::info('数据清理完成', [
            'raw_data_deleted' => $rawDeleted,
            'tasks_deleted' => $taskDeleted,
        ]);

        return $rawDeleted + $taskDeleted;
    }
}
