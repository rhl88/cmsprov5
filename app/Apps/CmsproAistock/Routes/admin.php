<?php

/**
 * 后台管理视图路由
 */
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect('/admin/cmspro/aistock/hot-topics');
});

Route::get('hot-topics', [\App\Apps\CmsproAistock\Controllers\Admin\HotTopicController::class, 'index']);
Route::get('stock-pool', [\App\Apps\CmsproAistock\Controllers\Admin\StockPoolController::class, 'index']);
Route::get('alerts', [\App\Apps\CmsproAistock\Controllers\Admin\AlertController::class, 'index']);
Route::get('summaries', [\App\Apps\CmsproAistock\Controllers\Admin\SummaryController::class, 'index']);
Route::get('summaries/edit', [\App\Apps\CmsproAistock\Controllers\Admin\SummaryController::class, 'edit']);
Route::get('platforms', [\App\Apps\CmsproAistock\Controllers\Admin\PlatformController::class, 'index']);
Route::get('keywords', [\App\Apps\CmsproAistock\Controllers\Admin\KeywordController::class, 'index']);
Route::get('crawl-tasks', [\App\Apps\CmsproAistock\Controllers\Admin\CrawlTaskController::class, 'index']);
Route::get('proxies', [\App\Apps\CmsproAistock\Controllers\Admin\ProxyController::class, 'index']);
Route::get('analysis', [\App\Apps\CmsproAistock\Controllers\Admin\AnalysisController::class, 'index']);
Route::get('dashboard', [\App\Apps\CmsproAistock\Controllers\Admin\DashboardController::class, 'index']);
Route::get('star-map', function () {
    return view('aistock::Admin.star_map.index');
});
Route::get('config', [\App\Apps\CmsproAistock\Controllers\Admin\ConfigController::class, 'index']);
