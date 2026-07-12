<?php

use App\Apps\CmsproUsercenter\Controllers\Master\AuthorizeController;
use Illuminate\Support\Facades\Route;

Route::get('/authorize', [AuthorizeController::class, 'authorize']);
Route::post('/authorize', [AuthorizeController::class, 'approve']);
