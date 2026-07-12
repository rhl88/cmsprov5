<?php

namespace Tests\Unit\CmsproDeepseek2api;

use App\Apps\CmsproDeepseek2api\Controllers\Admin\ApiController;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Http\Request;
use Tests\TestCase;

class SessionControllerTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (!Schema::hasTable('app_cmspro_deepseek2api_sessions')) {
            Schema::create('app_cmspro_deepseek2api_sessions', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->string('session_key', 64)->unique();
                $table->string('chat_session_id', 100);
                $table->string('title', 255)->nullable();
                $table->string('parent_message_id', 100)->nullable();
                $table->string('model', 100);
                $table->string('client_ip', 45)->nullable();
                $table->unsignedInteger('message_count')->default(0);
                $table->dateTime('expires_at')->nullable();
                $table->timestamp('create_time')->nullable();
                $table->timestamp('update_time')->nullable();
                $table->index('title');
            });
        }
    }

    protected function tearDown(): void
    {
        if (Schema::hasTable('app_cmspro_deepseek2api_sessions')) {
            Schema::drop('app_cmspro_deepseek2api_sessions');
        }

        parent::tearDown();
    }

    /**
     * 直接通过 DB 写入并指定 update_time，绕过模型自动 timestamps
     * 避免排序测试因时间差太小而不稳定
     */
    protected function insertSessionWithFixedUpdateTime(array $data, string $updateTime): void
    {
        $now = now()->format('Y-m-d H:i:s');
        DB::table('app_cmspro_deepseek2api_sessions')->insert(array_merge([
            'session_key' => bin2hex(random_bytes(32)),
            'chat_session_id' => 'sid-' . uniqid(),
            'title' => null,
            'parent_message_id' => null,
            'model' => 'deepseek-chat',
            'client_ip' => '127.0.0.1',
            'message_count' => 2,
            'expires_at' => null,
            'create_time' => $now,
            'update_time' => $updateTime,
        ], $data));
    }

    public function test_sessions_list_returns_paginated_items_in_desc_order(): void
    {
        $this->insertSessionWithFixedUpdateTime([
            'chat_session_id' => 'old-session',
            'title' => '旧会话',
            'model' => 'deepseek-chat',
        ], '2026-06-29 10:00:00');

        $this->insertSessionWithFixedUpdateTime([
            'chat_session_id' => 'new-session',
            'title' => '新会话',
            'model' => 'deepseek-reasoner',
        ], '2026-06-29 12:00:00');

        $controller = new ApiController();
        $request = Request::create('/api/sessions', 'GET', ['per_page' => 10]);

        $response = $controller->sessions($request);

        $this->assertSame(0, $response['code']);
        $this->assertSame(2, count($response['data']['items']));
        $this->assertSame(2, $response['data']['pagination']['total']);
        // update_time 倒序：新会话在前
        $this->assertSame('new-session', $response['data']['items'][0]['chat_session_id']);
        $this->assertSame('旧会话', $response['data']['items'][1]['title']);
    }

    public function test_sessions_list_filters_by_title_with_like_match(): void
    {
        $this->insertSessionWithFixedUpdateTime([
            'chat_session_id' => 'session-c',
            'title' => 'Laravel 框架入门指南',
            'model' => 'deepseek-chat',
        ], '2026-06-29 10:00:00');

        $this->insertSessionWithFixedUpdateTime([
            'chat_session_id' => 'session-d',
            'title' => 'Vue3 组合式 API 笔记',
            'model' => 'deepseek-chat',
        ], '2026-06-29 11:00:00');

        $controller = new ApiController();
        $request = Request::create('/api/sessions', 'GET', ['title' => 'Laravel']);

        $response = $controller->sessions($request);

        $this->assertSame(1, count($response['data']['items']));
        $this->assertSame('session-c', $response['data']['items'][0]['chat_session_id']);
    }

    public function test_sessions_list_filters_by_model_and_client_ip(): void
    {
        $this->insertSessionWithFixedUpdateTime([
            'chat_session_id' => 'session-e',
            'title' => '会话 E',
            'model' => 'deepseek-reasoner',
            'client_ip' => '10.0.0.5',
        ], '2026-06-29 10:00:00');

        $this->insertSessionWithFixedUpdateTime([
            'chat_session_id' => 'session-f',
            'title' => '会话 F',
            'model' => 'deepseek-chat',
            'client_ip' => '10.0.0.6',
        ], '2026-06-29 11:00:00');

        $controller = new ApiController();

        $byModel = $controller->sessions(Request::create('/api/sessions', 'GET', ['model' => 'deepseek-reasoner']));
        $this->assertSame(1, count($byModel['data']['items']));
        $this->assertSame('session-e', $byModel['data']['items'][0]['chat_session_id']);

        $byIp = $controller->sessions(Request::create('/api/sessions', 'GET', ['client_ip' => '10.0.0.6']));
        $this->assertSame(1, count($byIp['data']['items']));
        $this->assertSame('session-f', $byIp['data']['items'][0]['chat_session_id']);
    }

    public function test_delete_session_returns_error_when_session_missing(): void
    {
        $controller = new ApiController();

        $response = $controller->deleteSession(99999);

        $this->assertSame(50002, $response['code']);
        $this->assertSame('会话不存在', $response['message']);
    }
}

