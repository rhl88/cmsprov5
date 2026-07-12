<?php

use Illuminate\Support\Facades\Route;

// 我的流程
Route::get('/', 'FlowController@index')->name('cmspro.flow.user.flow.index');
Route::get('flows', 'FlowController@tabIndex')->name('cmspro.flow.user.flow.tab_index');
Route::get('flow/form', 'FlowController@form')->name('cmspro.flow.user.flow.form');
Route::get('history', 'FlowController@history')->name('cmspro.flow.user.flow.history');

// 流程设计器
Route::get('designer/{flowId}', 'DesignerController@index')->name('cmspro.flow.user.designer.index');

// 流程执行
Route::get('execute/{flowId}', 'ExecuteController@index')->name('cmspro.flow.user.execute.index');

// AI 创建工作流视图
Route::get('agent/create', 'AgentController@createView')->name('cmspro.flow.user.agent.create');

// AI 模型管理视图（我的模型）
Route::get('models', 'ModelController@index')->name('cmspro.flow.user.model.index');
Route::get('models/form', 'ModelController@form')->name('cmspro.flow.user.model.form');

// Agent 自主运行视图（Agent Runtime · P0-1）
Route::get('agent/run', 'AgentRunController@runView')->name('cmspro.flow.user.agent.run');

// 可复用 Agent 实体管理视图（Agent Runtime · P2-9）
Route::get('agent/defs', 'AgentDefController@defView')->name('cmspro.flow.user.agent.defs');
