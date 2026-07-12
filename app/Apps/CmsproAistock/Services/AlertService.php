<?php

namespace App\Apps\CmsproAistock\Services;

use App\Apps\CmsproAistock\Models\Alert;
use App\Apps\CmsproAistock\Models\StockPool;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * 异动监控服务
 * 交易时间内监控个股池异动，生成异动消息
 */
class AlertService
{
    public function __construct(
        protected AiService $aiService
    ) {}

    /**
     * 执行异动监控
     */
    public function monitor(): array
    {
        $stats = ['monitored' => 0, 'alerts' => 0, 'errors' => 0];

        // 检查是否开启监控
        $enabled = $this->getConfigValue('alert_monitor_enabled', '1');
        if ($enabled !== '1') {
            return $stats;
        }

        // 获取正在监控的个股
        $stocks = StockPool::monitoring()->get();
        $stats['monitored'] = $stocks->count();

        foreach ($stocks as $stock) {
            try {
                // 获取实时行情数据
                $stockData = $this->getStockQuote($stock->stock_code);
                if (empty($stockData)) {
                    continue;
                }

                // 先做基础异动判断（基于阈值）
                $basicAlert = $this->checkBasicAlert($stock, $stockData);
                if ($basicAlert) {
                    $this->createAlert($stock, $basicAlert);
                    $stats['alerts']++;
                    continue;
                }

                // 调用AI分析异动
                $aiResult = $this->aiService->analyzeAlert(
                    $stock->stock_code,
                    $stock->stock_name,
                    $stockData
                );

                if ($aiResult && !empty($aiResult['has_alert'])) {
                    $this->createAlertFromAi($stock, $aiResult);
                    $stats['alerts']++;
                }
            } catch (\Throwable $e) {
                $stats['errors']++;
                Log::error('异动监控异常', [
                    'stock' => $stock->stock_code,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        Log::info('异动监控完成', $stats);
        return $stats;
    }

    /**
     * 获取股票实时行情
     */
    protected function getStockQuote(string $stockCode): ?array
    {
        try {
            // 判断交易所前缀
            $prefix = $this->getStockPrefix($stockCode);
            $url = "http://push2.eastmoney.com/api/qt/stock/get?secid={$prefix}{$stockCode}&fields=f43,f44,f45,f46,f47,f48,f57,f58,f170";

            $response = Http::timeout(10)->withHeaders([
                'Referer' => 'https://quote.eastmoney.com',
            ])->get($url);

            if (!$response->successful()) {
                return null;
            }

            $data = $response->json();
            $stock = $data['data'] ?? null;
            if (!$stock) {
                return null;
            }

            return [
                'code' => $stock['f57'] ?? $stockCode,
                'name' => $stock['f58'] ?? '',
                'price' => ($stock['f43'] ?? 0) / 100,
                'high' => ($stock['f44'] ?? 0) / 100,
                'low' => ($stock['f45'] ?? 0) / 100,
                'open' => ($stock['f46'] ?? 0) / 100,
                'volume' => $stock['f47'] ?? 0,
                'amount' => $stock['f48'] ?? 0,
                'change_percent' => ($stock['f170'] ?? 0) / 100,
            ];
        } catch (\Throwable $e) {
            Log::error('获取行情失败', ['code' => $stockCode, 'error' => $e->getMessage()]);
            return null;
        }
    }

    /**
     * 基础异动判断（基于阈值）
     */
    protected function checkBasicAlert(StockPool $stock, array $stockData): ?array
    {
        $changePercent = $stockData['change_percent'] ?? 0;
        $threshold = (float) config('apps.cmspro.aistock.alert.price_change_threshold', 5);

        // 大涨
        if ($changePercent >= $threshold) {
            return [
                'alert_type' => Alert::TYPE_RISE,
                'title' => sprintf('%s 大涨 %.2f%%', $stock->stock_name, $changePercent),
                'content' => sprintf('股票 %s(%s) 当前涨幅 %.2f%%，超过阈值 %.2f%%', $stock->stock_name, $stock->stock_code, $changePercent, $threshold),
                'alert_level' => $changePercent >= $threshold * 2 ? Alert::LEVEL_URGENT : Alert::LEVEL_IMPORTANT,
            ];
        }

        // 大跌
        if ($changePercent <= -$threshold) {
            return [
                'alert_type' => Alert::TYPE_FALL,
                'title' => sprintf('%s 大跌 %.2f%%', $stock->stock_name, abs($changePercent)),
                'content' => sprintf('股票 %s(%s) 当前跌幅 %.2f%%，超过阈值 %.2f%%', $stock->stock_name, $stock->stock_code, abs($changePercent), $threshold),
                'alert_level' => $changePercent <= -$threshold * 2 ? Alert::LEVEL_URGENT : Alert::LEVEL_IMPORTANT,
            ];
        }

        return null;
    }

    /**
     * 创建异动消息
     */
    protected function createAlert(StockPool $stock, array $alertData): void
    {
        // 防止短时间内重复告警（同股票同类型1小时内只告警一次）
        $exists = Alert::where('stock_code', $stock->stock_code)
            ->where('alert_type', $alertData['alert_type'])
            ->where('alert_time', '>', now()->subHour())
            ->exists();

        if ($exists) {
            return;
        }

        Alert::create([
            'user_id'     => 0,
            'source'      => Alert::SOURCE_SYSTEM,
            'stock_code'  => $stock->stock_code,
            'stock_name'  => $stock->stock_name,
            'alert_type'  => $alertData['alert_type'],
            'title'       => $alertData['title'],
            'content'     => $alertData['content'],
            'alert_level' => $alertData['alert_level'],
            'is_read'     => 0,
            'alert_time'  => now(),
        ]);
    }

    /**
     * 从AI分析结果创建异动消息
     */
    protected function createAlertFromAi(StockPool $stock, array $aiResult): void
    {
        $this->createAlert($stock, [
            'alert_type' => (int) ($aiResult['alert_type'] ?? Alert::TYPE_CONCEPT),
            'title' => $aiResult['title'] ?? sprintf('%s 异动', $stock->stock_name),
            'content' => $aiResult['content'] ?? '',
            'alert_level' => (int) ($aiResult['alert_level'] ?? Alert::LEVEL_NORMAL),
        ]);
    }

    /**
     * 获取股票交易所前缀
     */
    protected function getStockPrefix(string $stockCode): string
    {
        // 6开头：上海主板（1）；0开头：深圳主板（0）；3开头：创业板（0）
        if (str_starts_with($stockCode, '6')) {
            return '1.';
        }
        return '0.';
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
