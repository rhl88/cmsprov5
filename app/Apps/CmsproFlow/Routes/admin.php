<?php

use Illuminate\Support\Facades\Route;

// 流程管理
Route::get('/', 'FlowController@index')->name('cmspro.flow.admin.flow.index');
Route::get('flow/form', 'FlowController@form')->name('cmspro.flow.admin.flow.form');
Route::get('flow/list', 'FlowController@list')->name('cmspro.flow.admin.flow.list');
Route::post('flow/save', 'FlowController@save')->name('cmspro.flow.admin.flow.save');
Route::post('flow/delete', 'FlowController@delete')->name('cmspro.flow.admin.flow.delete');
Route::post('flow/toggle', 'FlowController@toggle')->name('cmspro.flow.admin.flow.toggle');

// 流程分类管理
Route::get('flow/categories', 'FlowController@categories')->name('cmspro.flow.admin.flow.categories');
Route::post('flow/category/save', 'FlowController@saveCategory')->name('cmspro.flow.admin.flow.category.save');
Route::post('flow/category/delete', 'FlowController@deleteCategory')->name('cmspro.flow.admin.flow.category.delete');

// 节点应用库管理
Route::get('node-apps', 'NodeAppController@index')->name('cmspro.flow.admin.node_app.index');
Route::get('node-apps/form', 'NodeAppController@form')->name('cmspro.flow.admin.node_app.form');
Route::get('node-apps/list', 'NodeAppController@list')->name('cmspro.flow.admin.node_app.list');
Route::post('node-apps/save', 'NodeAppController@save')->name('cmspro.flow.admin.node_app.save');
Route::post('node-apps/delete', 'NodeAppController@delete')->name('cmspro.flow.admin.node_app.delete');
Route::post('node-apps/toggle', 'NodeAppController@toggle')->name('cmspro.flow.admin.node_app.toggle');

// 节点应用分类管理
Route::get('node-apps/classes', 'NodeAppController@classes')->name('cmspro.flow.admin.node_app.classes');
Route::post('node-apps/class/save', 'NodeAppController@saveClass')->name('cmspro.flow.admin.node_app.class.save');
Route::post('node-apps/class/delete', 'NodeAppController@deleteClass')->name('cmspro.flow.admin.node_app.class.delete');

// 用户授权管理
Route::get('authorizes', 'AuthorizeController@index')->name('cmspro.flow.admin.authorize.index');
Route::get('authorizes/form', 'AuthorizeController@form')->name('cmspro.flow.admin.authorize.form');
Route::get('authorizes/list', 'AuthorizeController@list')->name('cmspro.flow.admin.authorize.list');
Route::post('authorizes/save', 'AuthorizeController@save')->name('cmspro.flow.admin.authorize.save');
Route::post('authorizes/delete', 'AuthorizeController@delete')->name('cmspro.flow.admin.authorize.delete');
Route::post('authorizes/toggle', 'AuthorizeController@toggle')->name('cmspro.flow.admin.authorize.toggle');
Route::post('authorizes/generate-key', 'AuthorizeController@generateKey')->name('cmspro.flow.admin.authorize.generate_key');

// 执行日志
Route::get('logs', 'LogController@index')->name('cmspro.flow.admin.log.index');
Route::get('logs/list', 'LogController@list')->name('cmspro.flow.admin.log.list');
Route::get('logs/detail', 'LogController@detail')->name('cmspro.flow.admin.log.detail');
Route::post('logs/delete', 'LogController@delete')->name('cmspro.flow.admin.log.delete');
Route::post('logs/clear', 'LogController@clear')->name('cmspro.flow.admin.log.clear');

// WS 服务配置
Route::get('websocket', 'WebSocketController@index')->name('cmspro.flow.admin.websocket.index');
Route::get('websocket/config', 'WebSocketController@getConfig')->name('cmspro.flow.admin.websocket.config');
Route::post('websocket/config', 'WebSocketController@saveConfig')->name('cmspro.flow.admin.websocket.config.save');
Route::get('websocket/status', 'WebSocketController@status')->name('cmspro.flow.admin.websocket.status');
Route::post('websocket/start', 'WebSocketController@start')->name('cmspro.flow.admin.websocket.start');
Route::post('websocket/stop', 'WebSocketController@stop')->name('cmspro.flow.admin.websocket.stop');

// Agent 模板管理
Route::get('templates', 'TemplateController@index')->name('cmspro.flow.admin.template.index');
Route::get('templates/form', 'TemplateController@form')->name('cmspro.flow.admin.template.form');
Route::get('templates/list', 'TemplateController@list')->name('cmspro.flow.admin.template.list');
Route::post('templates/save', 'TemplateController@save')->name('cmspro.flow.admin.template.save');
Route::post('templates/delete', 'TemplateController@delete')->name('cmspro.flow.admin.template.delete');
Route::post('templates/toggle', 'TemplateController@toggle')->name('cmspro.flow.admin.template.toggle');
Route::get('templates/categories', 'TemplateController@categories')->name('cmspro.flow.admin.template.categories');

// AI 系统模型管理（全员可用的系统级模型）
Route::get('models', 'ModelController@index')->name('cmspro.flow.admin.model.index');
Route::get('models/form', 'ModelController@form')->name('cmspro.flow.admin.model.form');
Route::get('models/list', 'ModelController@list')->name('cmspro.flow.admin.model.list');
Route::get('models/detail', 'ModelController@detail')->name('cmspro.flow.admin.model.detail');
Route::post('models/fetch-models', 'ModelController@fetchModels')->name('cmspro.flow.admin.model.fetch_models');
Route::post('models/save', 'ModelController@save')->name('cmspro.flow.admin.model.save');
Route::post('models/delete', 'ModelController@delete')->name('cmspro.flow.admin.model.delete');
Route::post('models/set-default', 'ModelController@setDefault')->name('cmspro.flow.admin.model.set_default');
Route::post('models/toggle', 'ModelController@toggle')->name('cmspro.flow.admin.model.toggle');
