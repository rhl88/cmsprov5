<?php

use Illuminate\Support\Facades\Route;

// 后台管理路由
Route::get('/', 'IndexController@index');
Route::get('/statistics', 'IndexController@statistics');

// 账号管理
Route::get('/accounts', 'AccountController@index');
Route::get('/accounts/list', 'AccountController@list');
Route::get('/accounts/create', 'AccountController@create');
Route::post('/accounts', 'AccountController@store');
Route::get('/accounts/{id}/edit', 'AccountController@edit');
Route::put('/accounts/{id}', 'AccountController@update');
Route::delete('/accounts/{id}', 'AccountController@destroy');
Route::post('/accounts/{id}/test', 'AccountController@test');
Route::post('/accounts/test-all', 'AccountController@testAll');
Route::put('/accounts/{id}/priority', 'AccountController@setPriority');
Route::post('/accounts/{id}/refresh-streak', 'AccountController@refreshStreak');

// 槽位管理
Route::get('/slots', 'SlotController@index');
Route::get('/slots/list', 'SlotController@list');
Route::post('/slots/{id}/release', 'SlotController@release');

// 模型管理
Route::get('/models', 'ModelController@index');
Route::get('/models/list', 'ModelController@list');
Route::post('/models/refresh', 'ModelController@refresh');
Route::get('/models/{id}/edit', 'ModelController@edit');
Route::put('/models/{id}/toggle', 'ModelController@toggle');
Route::put('/models/{id}', 'ModelController@update');

// 配置管理
Route::get('/setting', 'SettingController@index');
Route::post('/setting', 'SettingController@save');

// 调用日志
Route::get('/logs', 'LogController@index');
Route::get('/logs/list', 'LogController@list');
Route::get('/logs/{id}', 'LogController@show');
Route::delete('/logs/clear', 'LogController@clear');
