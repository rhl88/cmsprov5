<?php

use Illuminate\Support\Facades\Route;

// Agent Webhook 触发入口（免登录、无状态）
Route::post('agent/{token}', 'AgentWebhookController@trigger')
    ->name('cmspro.flow.webhook.agent.trigger');
