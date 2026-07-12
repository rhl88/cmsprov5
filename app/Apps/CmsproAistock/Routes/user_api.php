<?php

/**
 * 用户端API路由
 */
use App\Apps\CmsproAistock\Controllers\User\AlertController;
use App\Apps\CmsproAistock\Controllers\User\AnalysisController;
use App\Apps\CmsproAistock\Controllers\User\DashboardController;
use App\Apps\CmsproAistock\Controllers\User\HotTopicController;
use App\Apps\CmsproAistock\Controllers\User\StockPoolController;
use App\Apps\CmsproAistock\Controllers\User\SummaryController;
use Illuminate\Support\Facades\Route;

Route::get('hot-topics', [HotTopicController::class, 'list']);
Route::get('stock-pool', [StockPoolController::class, 'list']);
Route::get('alerts', [AlertController::class, 'list']);
Route::post('alerts', [AlertController::class, 'store']);
Route::get('alerts/unread-count', [AlertController::class, 'unreadCount']);
Route::put('alerts/{id}/read', [AlertController::class, 'markRead']);
Route::get('summaries', [SummaryController::class, 'list']);
Route::get('summaries/latest', [SummaryController::class, 'latest']);

// 量化分析
Route::prefix('analysis')->group(function () {
    Route::get('/hot-topic-trend', [AnalysisController::class, 'hotTopicTrend']);
    Route::get('/concept-distribution', [AnalysisController::class, 'conceptDistribution']);
    Route::get('/stock-pool', [AnalysisController::class, 'stockPoolAnalysis']);
    Route::get('/alert-stats', [AnalysisController::class, 'alertStats']);
    Route::get('/keyword-ranking', [AnalysisController::class, 'keywordRanking']);
});

// 数据大屏
Route::prefix('dashboard')->group(function () {
    Route::get('/overview', [DashboardController::class, 'overview']);
    Route::get('/hot-topic-trend', [DashboardController::class, 'hotTopicTrend']);
    Route::get('/concept-distribution', [DashboardController::class, 'conceptDistribution']);
    Route::get('/alert-stats', [DashboardController::class, 'alertStats']);
    Route::get('/recent-alerts', [DashboardController::class, 'recentAlerts']);
    Route::get('/stock-pool-top10', [DashboardController::class, 'stockPoolTop10']);
    Route::get('/crawl-efficiency', [DashboardController::class, 'crawlEfficiency']);
});
