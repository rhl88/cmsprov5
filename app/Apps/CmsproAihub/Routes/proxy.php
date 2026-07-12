<?php

use App\Apps\CmsproAihub\Controllers\Proxy\SimpleProxyController;
use Illuminate\Support\Facades\Route;

Route::any('/{path}', [SimpleProxyController::class, 'handle'])
    ->where('path', '.*');
