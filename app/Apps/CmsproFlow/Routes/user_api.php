<?php

use Illuminate\Support\Facades\Route;

// 流程管理 API
Route::get('flow/list', 'FlowController@list')->name('cmspro.flow.user_api.flow.list');
Route::post('flow/save', 'FlowController@save')->name('cmspro.flow.user_api.flow.save');
Route::post('flow/delete', 'FlowController@delete')->name('cmspro.flow.user_api.flow.delete');
Route::post('flow/toggle', 'FlowController@toggle')->name('cmspro.flow.user_api.flow.toggle');

// 流程分类 API（用户自建）
Route::get('flow/categories', 'FlowController@categories')->name('cmspro.flow.user_api.flow.categories');
Route::post('flow/category/save', 'FlowController@saveCategory')->name('cmspro.flow.user_api.flow.category_save');
Route::post('flow/category/delete', 'FlowController@deleteCategory')->name('cmspro.flow.user_api.flow.category_delete');

// 执行历史 API
Route::get('history/list', 'FlowController@historyList')->name('cmspro.flow.user_api.history.list');

// 设计器 API
Route::get('designer/node-apps', 'DesignerController@nodeApps')->name('cmspro.flow.user_api.designer.node_apps');
Route::get('designer/flow/{flowId}', 'DesignerController@getFlow')->name('cmspro.flow.user_api.designer.get_flow');
Route::post('designer/save-nodes', 'DesignerController@saveNodes')->name('cmspro.flow.user_api.designer.save_nodes');
Route::post('designer/save-node', 'DesignerController@saveNode')->name('cmspro.flow.user_api.designer.save_node');
Route::post('designer/save-code', 'DesignerController@saveCode')->name('cmspro.flow.user_api.designer.save_code');
Route::get('designer/get-code', 'DesignerController@getCode')->name('cmspro.flow.user_api.designer.get_code');
Route::get('designer/tools', 'DesignerController@tools')->name('cmspro.flow.user_api.designer.tools');

// 设计器 · 运行日志 / 运行调试 API
Route::get('designer/run-log-dates/{flowId}', 'DesignerController@runLogDates')->name('cmspro.flow.user_api.designer.run_log_dates');
Route::get('designer/run-logs/{flowId}', 'DesignerController@runLogs')->name('cmspro.flow.user_api.designer.run_logs');
Route::get('designer/debug-instances/{flowId}', 'DesignerController@debugInstances')->name('cmspro.flow.user_api.designer.debug_instances');
Route::get('designer/trace-detail/{flowId}', 'DesignerController@traceDetail')->name('cmspro.flow.user_api.designer.trace_detail');

// 流程执行 API
Route::post('execute/online/{flowId}', 'ExecuteController@executeOnline')->name('cmspro.flow.user_api.execute.online');
Route::post('execute/desktop/{flowId}', 'ExecuteController@executeDesktop')->name('cmspro.flow.user_api.execute.desktop');
Route::get('execute/logs/{flowId}', 'ExecuteController@logs')->name('cmspro.flow.user_api.execute.logs');
Route::post('execute/schedule/{flowId}', 'ExecuteController@createSchedule')->name('cmspro.flow.user_api.execute.schedule');
Route::post('execute/feedback/{flowId}', 'ExecuteController@feedback')->name('cmspro.flow.user_api.execute.feedback');
Route::get('execute/feedback/{flowId}', 'ExecuteController@getFeedback')->name('cmspro.flow.user_api.execute.get_feedback');

// 桌面端独立客户端 API（下发 DAG 快照 + 回传运行结果）
Route::get('client/pull/{flowId}', 'ClientController@pull')->name('cmspro.flow.user_api.client.pull');
Route::post('client/report/{flowId}', 'ClientController@report')->name('cmspro.flow.user_api.client.report');

// 应用调用节点 API
Route::get('app-call/apps', 'ExecuteController@apps')->name('cmspro.flow.user_api.app_call.apps');
Route::get('app-call/apis', 'ExecuteController@apis')->name('cmspro.flow.user_api.app_call.apis');

// AI 创建工作流
Route::post('agent/create', 'AgentController@create')->name('cmspro.flow.user_api.agent.create');
Route::post('agent/optimize', 'AgentController@optimize')->name('cmspro.flow.user_api.agent.optimize');
Route::get('agent/detail', 'AgentController@detail')->name('cmspro.flow.user_api.agent.detail');
Route::get('agent/templates', 'AgentController@templates')->name('cmspro.flow.user_api.agent.templates');
Route::get('agent/validate', 'AgentController@validateFlow')->name('cmspro.flow.user_api.agent.validate');
Route::post('agent/suggest', 'AgentController@suggest')->name('cmspro.flow.user_api.agent.suggest');
Route::post('agent/refine', 'AgentController@refine')->name('cmspro.flow.user_api.agent.refine');

// AI 模型管理 API（我的模型 + 设计器可选模型下拉）
Route::get('models/list', 'ModelController@list')->name('cmspro.flow.user_api.model.list');
Route::get('models/detail', 'ModelController@detail')->name('cmspro.flow.user_api.model.detail');
Route::get('models/options', 'ModelController@options')->name('cmspro.flow.user_api.model.options');
Route::post('models/fetch-models', 'ModelController@fetchModels')->name('cmspro.flow.user_api.model.fetch_models');
Route::post('models/save', 'ModelController@save')->name('cmspro.flow.user_api.model.save');
Route::post('models/delete', 'ModelController@delete')->name('cmspro.flow.user_api.model.delete');
Route::post('models/set-default', 'ModelController@setDefault')->name('cmspro.flow.user_api.model.set_default');
Route::post('models/toggle', 'ModelController@toggle')->name('cmspro.flow.user_api.model.toggle');

// Agent 自主运行（Agent Runtime · P0-1）
Route::post('agent-run/start', 'AgentRunController@start')->name('cmspro.flow.user_api.agent_run.start');
Route::post('agent-run/resume', 'AgentRunController@resume')->name('cmspro.flow.user_api.agent_run.resume');
Route::post('agent-run/approve', 'AgentRunController@approve')->name('cmspro.flow.user_api.agent_run.approve');
Route::get('agent-run/detail', 'AgentRunController@detail')->name('cmspro.flow.user_api.agent_run.detail');
Route::get('agent-run/list', 'AgentRunController@list')->name('cmspro.flow.user_api.agent_run.list');

// Agent 会话记忆（Agent Runtime · P0-3）
Route::get('agent-run/memories', 'AgentRunController@memories')->name('cmspro.flow.user_api.agent_run.memories');
Route::post('agent-run/clear-memory', 'AgentRunController@clearMemory')->name('cmspro.flow.user_api.agent_run.clear_memory');

// Agent 触发器管理（Agent Runtime · P1-7 真实调度）
Route::get('agent-trigger/list', 'AgentTriggerController@list')->name('cmspro.flow.user_api.agent_trigger.list');
Route::post('agent-trigger/save', 'AgentTriggerController@save')->name('cmspro.flow.user_api.agent_trigger.save');
Route::post('agent-trigger/delete', 'AgentTriggerController@delete')->name('cmspro.flow.user_api.agent_trigger.delete');
Route::post('agent-trigger/toggle', 'AgentTriggerController@toggle')->name('cmspro.flow.user_api.agent_trigger.toggle');
Route::post('agent-trigger/test', 'AgentTriggerController@test')->name('cmspro.flow.user_api.agent_trigger.test');

// 可复用 Agent 实体管理（Agent Runtime · P2-9）
Route::get('agent-def/list', 'AgentDefController@list')->name('cmspro.flow.user_api.agent_def.list');
Route::get('agent-def/detail', 'AgentDefController@detail')->name('cmspro.flow.user_api.agent_def.detail');
Route::get('agent-def/options', 'AgentDefController@options')->name('cmspro.flow.user_api.agent_def.options');
Route::post('agent-def/save', 'AgentDefController@save')->name('cmspro.flow.user_api.agent_def.save');
Route::post('agent-def/delete', 'AgentDefController@delete')->name('cmspro.flow.user_api.agent_def.delete');
Route::post('agent-def/toggle', 'AgentDefController@toggle')->name('cmspro.flow.user_api.agent_def.toggle');
