<?php

use App\Apps\CmsproVideoanalysis\Controllers\Admin\AsrConfigController;
use App\Apps\CmsproVideoanalysis\Controllers\Admin\BloggerController;
use App\Apps\CmsproVideoanalysis\Controllers\Admin\VideoController;

Route::get('/asr', [AsrConfigController::class, 'index']);
Route::get('/bloggers', [BloggerController::class, 'index']);
Route::get('/videos', [VideoController::class, 'index']);
Route::get('/videos/{id}', [VideoController::class, 'show']);
