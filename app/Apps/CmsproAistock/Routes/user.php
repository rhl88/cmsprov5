<?php

/**
 * 用户端视图路由
 */
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect('/user/cmspro/aistock/hot-topics');
});

Route::get('hot-topics', [\App\Apps\CmsproAistock\Controllers\User\HotTopicController::class, 'index']);
Route::get('stock-pool', [\App\Apps\CmsproAistock\Controllers\User\StockPoolController::class, 'index']);
Route::get('alerts', [\App\Apps\CmsproAistock\Controllers\User\AlertController::class, 'index']);
Route::get('summaries', [\App\Apps\CmsproAistock\Controllers\User\SummaryController::class, 'index']);
Route::get('analysis', [\App\Apps\CmsproAistock\Controllers\User\AnalysisController::class, 'index']);
Route::get('dashboard', [\App\Apps\CmsproAistock\Controllers\User\DashboardController::class, 'index']);
Route::get('star-map', function () {
    return view('aistock::User.star_map.index');
});
