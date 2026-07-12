<?php

use App\Apps\Unilogin\Controllers\DashboardController;
use App\Apps\Unilogin\Controllers\ChannelController;
use App\Apps\Unilogin\Controllers\AppController;
use App\Apps\Unilogin\Controllers\LoginLogController;
use App\Apps\Unilogin\Controllers\SessionController;
use App\Apps\Unilogin\Controllers\IpBlacklistController;
use App\Apps\Unilogin\Controllers\IpWhitelistController;
use App\Apps\Unilogin\Controllers\RiskRuleController;
use App\Apps\Unilogin\Controllers\MessageTemplateController;
use App\Apps\Unilogin\Controllers\NotificationConfigController;
use App\Apps\Unilogin\Controllers\SystemSettingController;
use Illuminate\Support\Facades\Route;

Route::get('/', [DashboardController::class, 'index']);
Route::get('/channels', [ChannelController::class, 'index']);
Route::get('/apps', [AppController::class, 'index']);
Route::get('/logs', [LoginLogController::class, 'index']);
Route::get('/sessions', [SessionController::class, 'index']);
Route::get('/ip-blacklist', [IpBlacklistController::class, 'index']);
Route::get('/ip-whitelist', [IpWhitelistController::class, 'index']);
Route::get('/risk-rules', [RiskRuleController::class, 'index']);
Route::get('/message-templates', [MessageTemplateController::class, 'index']);
Route::get('/notification-config', [NotificationConfigController::class, 'index']);
Route::get('/settings', [SystemSettingController::class, 'index']);
