<?php

use App\Apps\CmsproVideoanalysis\Controllers\Admin\AsrConfigController;
use App\Apps\CmsproVideoanalysis\Controllers\Admin\BloggerController;
use App\Apps\CmsproVideoanalysis\Controllers\Admin\VideoController;

Route::prefix('asr')->group(function () {
    Route::get('/config', [AsrConfigController::class, 'show']);
    Route::post('/save', [AsrConfigController::class, 'save']);
    Route::get('/status', [AsrConfigController::class, 'status']);
    Route::post('/test', [AsrConfigController::class, 'test']);
});

Route::prefix('bloggers')->group(function () {
    Route::get('/', [BloggerController::class, 'list']);
    Route::post('/', [BloggerController::class, 'store']);
    Route::get('/{id}', [BloggerController::class, 'show']);
    Route::put('/{id}', [BloggerController::class, 'update']);
    Route::delete('/{id}', [BloggerController::class, 'destroy']);
    Route::post('/{id}/crawl', [BloggerController::class, 'crawl']);
});

Route::prefix('videos')->group(function () {
    Route::get('/', [VideoController::class, 'list']);
    Route::get('/{id}', [VideoController::class, 'detail']);
    Route::post('/{id}/analyze', [VideoController::class, 'analyze']);
});
