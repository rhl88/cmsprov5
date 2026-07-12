<?php

use Illuminate\Support\Facades\Route;

Route::get('/', 'IndexController@index')->name('admin.cmspro.opencode');
Route::get('/setting', 'SettingController@index')->name('admin.cmspro.opencode.setting');

Route::prefix('api')->group(function () {
    Route::post('setting/save', 'SettingController@save');

    Route::get('logs', 'IndexController@getLogs');
    Route::delete('logs', 'IndexController@clearLogs');

    // 模型别名管理
    Route::post('alias', 'SettingController@createAlias');
    Route::put('alias/{id}', 'SettingController@updateAlias');
    Route::delete('alias/{id}', 'SettingController@deleteAlias');
    Route::post('alias/{id}/toggle', 'SettingController@toggleAlias');
});
