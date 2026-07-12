<?php

use App\Apps\Payclient\Controllers\Api\NotifyController;
use Illuminate\Support\Facades\Route;

Route::post('/notify', [NotifyController::class, 'handle']);
