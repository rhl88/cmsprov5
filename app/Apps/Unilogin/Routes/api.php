<?php

use App\Apps\Unilogin\Controllers\AuthController;
use App\Apps\Unilogin\Controllers\SocialAuthController;
use App\Apps\Unilogin\Controllers\TwoFactorController;
use App\Apps\Unilogin\Controllers\VerifyCodeController;
use App\Apps\Unilogin\Controllers\UserController;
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
use App\Apps\Unilogin\Controllers\OpenPlatformController;
use Illuminate\Support\Facades\Route;

Route::prefix('api/auth')->group(function () {
    Route::post('login', [AuthController::class, 'login']);
    Route::post('register', [AuthController::class, 'register']);
    Route::post('logout', [AuthController::class, 'logout']);
    Route::post('refresh', [AuthController::class, 'refresh']);
    Route::get('channels', [AuthController::class, 'channels']);
    Route::get('social/{channel}/authorize', [SocialAuthController::class, 'authorize']);
    Route::get('social/{channel}/callback', [SocialAuthController::class, 'callback']);
    Route::post('email/code', [VerifyCodeController::class, 'emailCode']);
    Route::post('phone/code', [VerifyCodeController::class, 'phoneCode']);
    Route::post('email/login', [AuthController::class, 'emailLogin']);
    Route::post('phone/login', [AuthController::class, 'phoneLogin']);
    Route::post('2fa/verify', [TwoFactorController::class, 'verify']);
    Route::post('password/reset', [AuthController::class, 'passwordReset']);
});

Route::prefix('api/user')->middleware('auth:web')->group(function () {
    Route::get('info', [UserController::class, 'info']);
    Route::put('profile', [UserController::class, 'profile']);
    Route::put('password', [UserController::class, 'password']);
    Route::get('sessions', [UserController::class, 'sessions']);
    Route::delete('sessions/{id}', [UserController::class, 'deleteSession']);
    Route::post('social/{channel}/bind', [UserController::class, 'bindSocial']);
    Route::delete('social/{channel}/unbind', [UserController::class, 'unbindSocial']);
    Route::get('social/bindings', [UserController::class, 'socialBindings']);
    Route::post('2fa/setup', [TwoFactorController::class, 'setup']);
});

Route::prefix('api/admin/unilogin')->middleware('auth:admin')->group(function () {
    Route::apiResource('channels', ChannelController::class)->except(['show']);
    Route::put('channels/{id}/status', [ChannelController::class, 'status']);

    Route::apiResource('apps', AppController::class)->except(['show']);
    Route::put('apps/{id}/status', [AppController::class, 'status']);
    Route::put('apps/{id}/secret', [AppController::class, 'secret']);

    Route::get('logs', [LoginLogController::class, 'index']);
    Route::get('logs/stats', [LoginLogController::class, 'stats']);

    Route::get('sessions', [SessionController::class, 'index']);
    Route::delete('sessions/{id}', [SessionController::class, 'destroy']);
    Route::post('sessions/cleanup', [SessionController::class, 'cleanup']);

    Route::get('ip-blacklist', [IpBlacklistController::class, 'index']);
    Route::post('ip-blacklist', [IpBlacklistController::class, 'store']);
    Route::delete('ip-blacklist/{id}', [IpBlacklistController::class, 'destroy']);

    Route::get('ip-whitelist', [IpWhitelistController::class, 'index']);
    Route::post('ip-whitelist', [IpWhitelistController::class, 'store']);
    Route::delete('ip-whitelist/{id}', [IpWhitelistController::class, 'destroy']);

    Route::apiResource('risk-rules', RiskRuleController::class)->except(['show']);
    Route::apiResource('message-templates', MessageTemplateController::class)->except(['show']);

    Route::get('notification-config', [NotificationConfigController::class, 'show']);
    Route::put('notification-config/{type}', [NotificationConfigController::class, 'update']);
    Route::post('notification-config/{type}/test', [NotificationConfigController::class, 'test']);
    Route::get('notification-logs', [NotificationConfigController::class, 'logs']);

    Route::get('settings', [SystemSettingController::class, 'index']);
    Route::put('settings', [SystemSettingController::class, 'update']);
    Route::post('settings/backup', [SystemSettingController::class, 'backup']);
    Route::post('settings/reset', [SystemSettingController::class, 'reset']);
});

Route::prefix('oauth')->group(function () {
    Route::get('authorize', [OpenPlatformController::class, 'authorize']);
    Route::post('token', [OpenPlatformController::class, 'token']);
    Route::get('userinfo', [OpenPlatformController::class, 'userinfo']);
});
