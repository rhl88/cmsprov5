<?php

/**
 * 后台管理API路由
 */
use App\Apps\CmsproAistock\Controllers\Admin\AlertController;
use App\Apps\CmsproAistock\Controllers\Admin\AnalysisController;
use App\Apps\CmsproAistock\Controllers\Admin\ConfigController;
use App\Apps\CmsproAistock\Controllers\Admin\CrawlTaskController;
use App\Apps\CmsproAistock\Controllers\Admin\DashboardController;
use App\Apps\CmsproAistock\Controllers\Admin\HotTopicController;
use App\Apps\CmsproAistock\Controllers\Admin\KeywordController;
use App\Apps\CmsproAistock\Controllers\Admin\PlatformController;
use App\Apps\CmsproAistock\Controllers\Admin\ProxyController;
use App\Apps\CmsproAistock\Controllers\Admin\StockPoolController;
use App\Apps\CmsproAistock\Controllers\Admin\SummaryController;
use Illuminate\Support\Facades\Route;

// 采集平台管理
Route::prefix('platforms')->group(function () {
    Route::get('/', [PlatformController::class, 'list']);
    Route::get('/{id}', [PlatformController::class, 'show']);
    Route::post('/', [PlatformController::class, 'store']);
    Route::put('/{id}', [PlatformController::class, 'update']);
    Route::delete('/{id}', [PlatformController::class, 'destroy']);
    Route::post('/batch-destroy', [PlatformController::class, 'batchDestroy']);
    Route::post('/ai-generate-config', [PlatformController::class, 'aiGenerateConfig']);
    Route::post('/{id}/test', [PlatformController::class, 'test']);
});

// 关键词管理
Route::prefix('keywords')->group(function () {
    Route::get('/', [KeywordController::class, 'list']);
    Route::post('/', [KeywordController::class, 'store']);
    Route::put('/{id}', [KeywordController::class, 'update']);
    Route::delete('/{id}', [KeywordController::class, 'destroy']);
});

// 代理管理
Route::prefix('proxies')->group(function () {
    Route::get('/', [ProxyController::class, 'list']);
    Route::get('/settings', [ProxyController::class, 'getSettings']);
    Route::post('/settings', [ProxyController::class, 'saveSettings']);
    Route::get('/{id}', [ProxyController::class, 'show']);
    Route::post('/', [ProxyController::class, 'store']);
    Route::put('/{id}', [ProxyController::class, 'update']);
    Route::delete('/{id}', [ProxyController::class, 'destroy']);
    Route::post('/import', [ProxyController::class, 'import']);
    Route::post('/batch-check', [ProxyController::class, 'batchCheck']);
    Route::post('/batch-destroy', [ProxyController::class, 'batchDestroy']);
    Route::post('/{id}/check', [ProxyController::class, 'check']);
});

// 采集任务日志
Route::prefix('crawl-tasks')->group(function () {
    Route::get('/', [CrawlTaskController::class, 'list']);
    Route::get('/{id}', [CrawlTaskController::class, 'show']);
    Route::post('/trigger', [CrawlTaskController::class, 'trigger']);
    Route::post('/{id}/retry', [CrawlTaskController::class, 'retry']);
});

// 热点排名
Route::prefix('hot-topics')->group(function () {
    Route::get('/', [HotTopicController::class, 'list']);
    Route::post('/analyze', [HotTopicController::class, 'analyze']);
    Route::put('/{id}/status', [HotTopicController::class, 'updateStatus']);
});

// 个股池管理
Route::prefix('stock-pool')->group(function () {
    Route::get('/', [StockPoolController::class, 'list']);
    Route::post('/add', [StockPoolController::class, 'add']);
    Route::delete('/{id}', [StockPoolController::class, 'remove']);
    Route::post('/refresh', [StockPoolController::class, 'refresh']);
    Route::put('/{id}/monitoring', [StockPoolController::class, 'toggleMonitoring']);
});

// 异动消息
Route::prefix('alerts')->group(function () {
    Route::get('/', [AlertController::class, 'list']);
    Route::post('/', [AlertController::class, 'store']);
    Route::post('/trigger', [AlertController::class, 'trigger']);
    Route::put('/{id}/read', [AlertController::class, 'markRead']);
    Route::put('/read-all', [AlertController::class, 'markAllRead']);
});

// 午盘总结
Route::prefix('summaries')->group(function () {
    Route::get('/', [SummaryController::class, 'list']);
    Route::post('/', [SummaryController::class, 'store']);
    Route::post('/generate', [SummaryController::class, 'generate']);
    Route::get('/{id}', [SummaryController::class, 'show']);
    Route::put('/{id}', [SummaryController::class, 'update']);
    Route::put('/{id}/publish', [SummaryController::class, 'publish']);
});

// 系统配置
Route::prefix('config')->group(function () {
    Route::get('/', [ConfigController::class, 'show']);
    Route::put('/', [ConfigController::class, 'update']);
    Route::post('/import-tasks', [ConfigController::class, 'importTasks']);
    Route::get('/ai-usage', [ConfigController::class, 'aiUsageStats']);
    // AI配置档案
    Route::get('/profiles', [ConfigController::class, 'profileList']);
    Route::post('/profiles', [ConfigController::class, 'profileStore']);
    Route::put('/profiles/{id}', [ConfigController::class, 'profileUpdate']);
    Route::post('/profiles/{id}/activate', [ConfigController::class, 'profileActivate']);
    Route::delete('/profiles/{id}', [ConfigController::class, 'profileDestroy']);
    Route::post('/profiles/{id}/toggle-status', [ConfigController::class, 'profileToggleStatus']);
});

// 量化分析
Route::prefix('analysis')->group(function () {
    Route::get('/hot-topic-trend', [AnalysisController::class, 'hotTopicTrend']);
    Route::get('/concept-distribution', [AnalysisController::class, 'conceptDistribution']);
    Route::get('/stock-pool', [AnalysisController::class, 'stockPoolAnalysis']);
    Route::get('/alert-stats', [AnalysisController::class, 'alertStats']);
    Route::get('/crawl-efficiency', [AnalysisController::class, 'crawlEfficiency']);
    Route::get('/keyword-ranking', [AnalysisController::class, 'keywordRanking']);
});

// 数据大屏
Route::prefix('dashboard')->group(function () {
    Route::get('/overview', [DashboardController::class, 'overview']);
    Route::get('/hot-topic-trend', [DashboardController::class, 'hotTopicTrend']);
    Route::get('/concept-distribution', [DashboardController::class, 'conceptDistribution']);
    Route::get('/alert-stats', [DashboardController::class, 'alertStats']);
    Route::get('/crawl-efficiency', [DashboardController::class, 'crawlEfficiency']);
    Route::get('/recent-alerts', [DashboardController::class, 'recentAlerts']);
    Route::get('/stock-pool-top10', [DashboardController::class, 'stockPoolTop10']);
});
