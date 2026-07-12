<?php

namespace App\Apps\CmsproAistock\Services;

use App\Apps\CmsproAistock\Models\AiProfile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * AI分析服务
 * 封装云端AI API调用，支持自定义服务商（兼容OpenAI格式）
 */
class AiService
{
    /**
     * 获取AI配置
     * 优先从 ai_profiles 表读取激活配置，无数据时回退到 config_items
     */
    protected function getConfig(): array
    {
        // 优先从配置档案表获取激活的配置
        $activeProfile = AiProfile::getActive();
        if ($activeProfile) {
            return [
                'provider' => $activeProfile->provider,
                'api_key' => $activeProfile->api_key,
                'model' => $activeProfile->model ?: 'deepseek-chat',
                'base_url' => rtrim($activeProfile->base_url, '/'),
                'temperature' => (float) $activeProfile->temperature,
                'timeout' => config('apps.cmspro.aistock.ai.timeout', 60),
            ];
        }

        // 回退：从 config_items 表读取旧版配置
        $provider = $this->getConfigValue('ai_provider', 'deepseek');
        $baseUrl = $this->getConfigValue('ai_base_url', 'https://api.deepseek.com/v1');
        $apiKey = $this->getConfigValue('ai_api_key', '');
        $model = $this->getConfigValue('ai_model', 'deepseek-chat');
        $temperature = (float) $this->getConfigValue('ai_temperature', '0.7');

        if (empty($baseUrl)) {
            $presets = config('apps.cmspro.aistock.ai.providers', []);
            $baseUrl = $presets[$provider]['base_url'] ?? 'https://api.deepseek.com/v1';
        }

        return [
            'provider' => $provider,
            'api_key' => $apiKey,
            'model' => $model ?: 'deepseek-chat',
            'base_url' => rtrim($baseUrl, '/'),
            'temperature' => $temperature,
            'timeout' => config('apps.cmspro.aistock.ai.timeout', 60),
        ];
    }

    /**
     * 调用AI API（兼容OpenAI格式）
     */
    protected function callAi(string $systemPrompt, string $userPrompt): ?string
    {
        $config = $this->getConfig();

        if (empty($config['api_key'])) {
            Log::error('AI服务：API Key未配置');
            return null;
        }

        try {
            $response = Http::withOptions(['verify' => false])->withHeaders([
                'Authorization' => 'Bearer ' . $config['api_key'],
                'Content-Type' => 'application/json',
            ])->timeout($config['timeout'])->post($config['base_url'] . '/chat/completions', [
                'model' => $config['model'],
                'messages' => [
                    ['role' => 'system', 'content' => $systemPrompt],
                    ['role' => 'user', 'content' => $userPrompt],
                ],
                'temperature' => $config['temperature'],
            ]);

            if ($response->successful()) {
                $data = $response->json();
                $this->logUsage($config['model'], $data, true);
                return $data['choices'][0]['message']['content'] ?? null;
            }

            $this->logUsage($config['model'], null, false, $response->status());
            Log::error('AI服务调用失败', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);
            return null;
        } catch (\Throwable $e) {
            $this->logUsage($config['model'], null, false, 0, $e->getMessage());
            Log::error('AI服务异常', ['error' => $e->getMessage()]);
            return null;
        }
    }

    /**
     * 公开AI调用入口，供其他应用调用
     */
    public function chat(string $systemPrompt, string $userPrompt): ?string
    {
        return $this->callAi($systemPrompt, $userPrompt);
    }

    /**
     * 分析热点
     * 输入原始数据列表，输出热点排名+概念方向
     */
    public function analyzeHotTopics(array $rawDataList): ?array
    {
        $systemPrompt = '你是一个专业的财经分析师，擅长从海量财经资讯中提取热点和概念方向。请分析给定的数据，综合考虑互动指标（阅读量、点赞、评论、转发、收藏、互动率）和来源权威度（作者粉丝数、是否认证），提取热点排名和概念方向，返回JSON格式。互动率高、权威来源的内容应获得更高热度评分。';

        $dataSummary = collect($rawDataList)->map(function ($item) {
            $metrics = [];
            if (!empty($item['view_count'])) $metrics[] = '阅读'.$item['view_count'];
            if (!empty($item['like_count'])) $metrics[] = '赞'.$item['like_count'];
            if (!empty($item['comment_count'])) $metrics[] = '评'.$item['comment_count'];
            if (!empty($item['share_count'])) $metrics[] = '转'.$item['share_count'];
            if (!empty($item['favorite_count'])) $metrics[] = '藏'.$item['favorite_count'];
            if (!empty($item['engagement_rate'])) $metrics[] = '互动率'.round($item['engagement_rate'] * 100, 2).'%';
            if (!empty($item['heat_score'])) $metrics[] = '热度'.$item['heat_score'];
            $metricsStr = $metrics ? ' ['.implode('/', $metrics).']' : '';

            $authorInfo = '';
            if (!empty($item['author'])) {
                $authorInfo = ' 作者:'.$item['author'];
                if (!empty($item['author_followers'])) $authorInfo .= '(粉丝'.$item['author_followers'].')';
                if (!empty($item['is_verified'])) $authorInfo .= '[认证]';
            }

            return sprintf(
                '【%s】%s%s%s：%s',
                $item['platform_name'] ?? '未知',
                $item['title'] ?? '',
                $authorInfo,
                $metricsStr,
                mb_substr($item['content'] ?? '', 0, 200)
            );
        })->implode("\n");

        $userPrompt = sprintf(
            "请分析以下财经数据，提取热点排名和概念方向。\n\n数据列表：\n%s\n\n请返回JSON格式，结构如下：\n%s",
            $dataSummary,
            json_encode([
                'topics' => [
                    ['title' => '热点标题', 'concept' => '概念方向', 'heat_score' => 85, 'stock_codes' => '000001,600519', 'analysis' => '分析摘要'],
                ],
            ], JSON_UNESCAPED_UNICODE)
        );

        $result = $this->callAi($systemPrompt, $userPrompt);
        if (!$result) {
            return null;
        }

        // 解析JSON
        $jsonStr = $this->extractJson($result);
        if (!$jsonStr) {
            Log::error('AI热点分析：返回格式异常', ['result' => $result]);
            return null;
        }

        return json_decode($jsonStr, true);
    }

    /**
     * 分析个股池
     * 根据热点排名推荐个股
     */
    public function analyzeStockPool(array $hotTopics, int $maxSize = 100): ?array
    {
        $systemPrompt = '你是一个专业的股票分析师，擅长根据热点和概念方向筛选优质个股。请根据给定的热点排名，推荐个股并说明理由，返回JSON格式。';

        $topicsSummary = collect($hotTopics)->map(function ($topic) {
            return sprintf(
                '热点：%s | 概念：%s | 热度：%d | 关联个股：%s',
                $topic['title'] ?? '',
                $topic['concept'] ?? '',
                $topic['heat_score'] ?? 0,
                $topic['stock_codes'] ?? ''
            );
        })->implode("\n");

        $userPrompt = sprintf(
            "请根据以下热点排名，推荐不超过%d支优质个股。\n\n热点排名：\n%s\n\n请返回JSON格式，结构如下：\n%s",
            $maxSize,
            $topicsSummary,
            json_encode([
                'stocks' => [
                    ['stock_code' => '000001', 'stock_name' => '股票名称', 'concept' => '概念', 'heat_score' => 80, 'reason' => '推荐理由'],
                ],
            ], JSON_UNESCAPED_UNICODE)
        );

        $result = $this->callAi($systemPrompt, $userPrompt);
        if (!$result) {
            return null;
        }

        $jsonStr = $this->extractJson($result);
        if (!$jsonStr) {
            Log::error('AI个股池分析：返回格式异常', ['result' => $result]);
            return null;
        }

        return json_decode($jsonStr, true);
    }

    /**
     * 分析异动
     * 判断个股是否异动及级别
     */
    public function analyzeAlert(string $stockCode, string $stockName, array $stockData): ?array
    {
        $systemPrompt = '你是一个专业的股票异动分析专家，擅长判断个股盘中异动并给出提示级别。';

        $userPrompt = sprintf(
            "请分析以下个股数据是否异动。\n股票代码：%s\n股票名称：%s\n实时数据：%s\n\n请返回JSON格式：\n%s",
            $stockCode,
            $stockName,
            json_encode($stockData, JSON_UNESCAPED_UNICODE),
            json_encode([
                'has_alert' => true,
                'alert_type' => 1,
                'title' => '异动标题',
                'content' => '异动详情',
                'alert_level' => 2,
            ], JSON_UNESCAPED_UNICODE)
        );

        $result = $this->callAi($systemPrompt, $userPrompt);
        if (!$result) {
            return null;
        }

        $jsonStr = $this->extractJson($result);
        if (!$jsonStr) {
            return null;
        }

        return json_decode($jsonStr, true);
    }

    /**
     * 分析午盘总结
     */
    public function analyzeDailySummary(array $dailyData): ?array
    {
        $systemPrompt = '你是一个专业的股市分析师，擅长做午盘方向总结。请根据当日数据生成午盘分析报告。';

        $userPrompt = sprintf(
            "请根据以下当日数据生成午盘分析。\n当日数据汇总：\n%s\n\n请返回JSON格式：\n%s",
            json_encode($dailyData, JSON_UNESCAPED_UNICODE),
            json_encode([
                'market_direction' => '大盘方向',
                'ai_analysis' => 'AI分析内容',
                'hot_concepts' => '概念1,概念2,概念3',
                'risk_warning' => '风险提示',
            ], JSON_UNESCAPED_UNICODE)
        );

        $result = $this->callAi($systemPrompt, $userPrompt);
        if (!$result) {
            return null;
        }

        $jsonStr = $this->extractJson($result);
        if (!$jsonStr) {
            return null;
        }

        return json_decode($jsonStr, true);
    }

    /**
     * AI解析API响应JSON，生成解析规则
     * 根据用户提供的API响应JSON数据，自动分析结构生成parse_rule
     */
    public function generateParseRule(string $sampleJson): ?array
    {
        $systemPrompt = '你是一个数据采集专家，擅长分析API响应JSON结构并生成解析规则。请分析用户提供的API响应JSON，找出数据列表所在的路径和字段映射关系，返回纯JSON格式，不要包含markdown代码块标记。';

        $userPrompt = sprintf(
            "请分析以下API响应JSON数据，生成解析规则。\n\n要求：\n1. 找到数据列表所在的JSON路径（data_path），如 data.list、data.items、result.list 等\n2. 生成字段映射（fields），将远程字段名映射到本地标准字段\n\n本地标准字段说明：\n- title: 标题（必填映射）\n- content: 内容\n- source_url: 来源链接\n- published_at: 发布时间\n- view_count: 阅读量/播放量\n- like_count: 点赞数\n- comment_count: 评论数\n- share_count: 转发数\n- favorite_count: 收藏数\n- author: 作者\n- author_followers: 作者粉丝数\n- is_verified: 是否认证\n- heat_score: 热度分\n\n映射规则：只映射远程JSON中实际存在的字段，不存在的不要映射。字段映射支持点号路径提取嵌套字段，如 user.name。\n\nAPI响应JSON数据：\n%s\n\n请返回JSON格式：\n%s",
            mb_substr($sampleJson, 0, 4000),
            json_encode([
                'data_path' => 'data.list',
                'fields' => ['title' => 'title', 'content' => 'content'],
            ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)
        );

        $result = $this->callAi($systemPrompt, $userPrompt);
        if (!$result) {
            return null;
        }

        $jsonStr = $this->extractJson($result);
        if (!$jsonStr) {
            Log::error('AI生成解析规则：返回格式异常', ['result' => $result]);
            return null;
        }

        $rule = json_decode($jsonStr, true);
        if (!$rule || empty($rule['data_path']) || empty($rule['fields'])) {
            return null;
        }

        return $rule;
    }

    /**
     * 从AI返回文本中提取JSON
     */
    protected function extractJson(string $text): ?string
    {
        // 尝试直接解析
        $decoded = json_decode($text, true);
        if (json_last_error() === JSON_ERROR_NONE) {
            return $text;
        }

        // 尝试提取 ```json ... ``` 代码块
        if (preg_match('/```json\s*(.+?)\s*```/s', $text, $matches)) {
            return $matches[1];
        }

        // 尝试提取 { ... } 块
        if (preg_match('/\{[^{}]*((?:[^{}]*|(?R))*)\}/s', $text, $matches)) {
            return $matches[0];
        }

        return null;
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

    /**
     * 记录AI调用日志
     */
    protected function logUsage(string $model, ?array $responseData, bool $success, int $statusCode = 0, string $error = ''): void
    {
        try {
            $usage = $responseData['usage'] ?? null;
            DB::table('app_cmspro_aistock_ai_usage_logs')->insert([
                'model' => $model,
                'success' => $success ? 1 : 0,
                'status_code' => $statusCode,
                'prompt_tokens' => $usage['prompt_tokens'] ?? 0,
                'completion_tokens' => $usage['completion_tokens'] ?? 0,
                'total_tokens' => $usage['total_tokens'] ?? 0,
                'error' => $error ?: null,
                'create_time' => now()->format('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable $e) {
            // 日志记录失败不影响主流程
        }
    }

    /**
     * 获取AI使用统计
     */
    public static function getUsageStats(int $days = 30): array
    {
        $startDate = now()->subDays($days - 1)->startOfDay();

        // 总计
        $total = DB::table('app_cmspro_aistock_ai_usage_logs')
            ->where('create_time', '>=', $startDate)
            ->select(
                DB::raw('COUNT(*) as total_calls'),
                DB::raw('SUM(CASE WHEN success=1 THEN 1 ELSE 0 END) as success_calls'),
                DB::raw('SUM(CASE WHEN success=0 THEN 1 ELSE 0 END) as fail_calls'),
                DB::raw('SUM(prompt_tokens) as total_prompt_tokens'),
                DB::raw('SUM(completion_tokens) as total_completion_tokens'),
                DB::raw('SUM(total_tokens) as total_tokens')
            )->first();

        // 每日趋势
        $daily = DB::table('app_cmspro_aistock_ai_usage_logs')
            ->where('create_time', '>=', $startDate)
            ->select(
                DB::raw("DATE(create_time) as date"),
                DB::raw('COUNT(*) as calls'),
                DB::raw('SUM(CASE WHEN success=1 THEN 1 ELSE 0 END) as success'),
                DB::raw('SUM(total_tokens) as tokens')
            )
            ->groupBy(DB::raw("DATE(create_time)"))
            ->orderBy('date')
            ->get();

        $dailyTrend = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $date = now()->subDays($i)->format('Y-m-d');
            $stat = $daily->firstWhere('date', $date);
            $dailyTrend[] = [
                'date' => $date,
                'calls' => $stat ? (int) $stat->calls : 0,
                'success' => $stat ? (int) $stat->success : 0,
                'tokens' => $stat ? (int) $stat->tokens : 0,
            ];
        }

        // 按模型统计
        $byModel = DB::table('app_cmspro_aistock_ai_usage_logs')
            ->where('create_time', '>=', $startDate)
            ->select('model', DB::raw('COUNT(*) as calls'), DB::raw('SUM(total_tokens) as tokens'))
            ->groupBy('model')
            ->get();

        // 最近调用记录
        $recentLogs = DB::table('app_cmspro_aistock_ai_usage_logs')
            ->orderByDesc('id')
            ->limit(20)
            ->get();

        return [
            'total_calls' => (int) ($total->total_calls ?? 0),
            'success_calls' => (int) ($total->success_calls ?? 0),
            'fail_calls' => (int) ($total->fail_calls ?? 0),
            'total_prompt_tokens' => (int) ($total->total_prompt_tokens ?? 0),
            'total_completion_tokens' => (int) ($total->total_completion_tokens ?? 0),
            'total_tokens' => (int) ($total->total_tokens ?? 0),
            'success_rate' => ($total->total_calls ?? 0) > 0
                ? round(($total->success_calls ?? 0) / $total->total_calls * 100, 1) : 0,
            'daily_trend' => $dailyTrend,
            'by_model' => $byModel,
            'recent_logs' => $recentLogs,
            'days' => $days,
        ];
    }
}
