<?php

use App\Apps\CmsproBangfan\Controllers\HomeApi\ProjectApiController;
use Illuminate\Support\Facades\Route;

Route::get('/projects', [ProjectApiController::class, 'index']);
