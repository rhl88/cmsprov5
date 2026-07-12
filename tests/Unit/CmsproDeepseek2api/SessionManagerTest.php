<?php

namespace Tests\Unit\CmsproDeepseek2api;

use App\Apps\CmsproDeepseek2api\Services\SessionManager;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SessionManagerTest extends TestCase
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

    public function test_find_existing_session_returns_null_for_first_turn_messages(): void
    {
        $manager = new SessionManager();

        $result = $manager->findExistingSession([
            ['role' => 'user', 'content' => '你好'],
        ], 'deepseek-chat', '127.0.0.1');

        $this->assertNull($result);
    }

    public function test_store_response_context_matches_next_request_prefix(): void
    {
        $manager = new SessionManager();

        $manager->storeResponseContext(
            [['role' => 'user', 'content' => '你好']],
            '您好',
            'deepseek-chat',
            '127.0.0.1',
            'session-1',
            2
        );

        $matched = $manager->findExistingSession([
            ['role' => 'user', 'content' => '你好'],
            ['role' => 'assistant', 'content' => '您好'],
            ['role' => 'user', 'content' => '继续'],
        ], 'deepseek-chat', '127.0.0.1');

        $this->assertNotNull($matched);
        $this->assertSame('session-1', $matched->chat_session_id);
        $this->assertSame('2', $matched->parent_message_id);
    }

    public function test_store_response_context_persists_upstream_title(): void
    {
        $manager = new SessionManager();

        $manager->storeResponseContext(
            [['role' => 'user', 'content' => '帮我总结会议纪要']],
            '好的，这是总结……',
            'deepseek-chat',
            '127.0.0.1',
            'session-2',
            4,
            '会议纪要总结'
        );

        $matched = $manager->findExistingSession([
            ['role' => 'user', 'content' => '帮我总结会议纪要'],
            ['role' => 'assistant', 'content' => '好的，这是总结……'],
            ['role' => 'user', 'content' => '再精简一点'],
        ], 'deepseek-chat', '127.0.0.1');

        $this->assertNotNull($matched);
        $this->assertSame('会议纪要总结', $matched->title);
    }

    public function test_store_response_context_falls_back_to_first_user_message_when_title_missing(): void
    {
        $manager = new SessionManager();

        $firstUserMessage = '请用三段话介绍 Laravel 框架的核心特性，包括依赖注入、服务容器和门面';
        $manager->storeResponseContext(
            [['role' => 'user', 'content' => $firstUserMessage]],
            'Laravel 是……',
            'deepseek-chat',
            '127.0.0.1',
            'session-3',
            6,
            null
        );

        $matched = $manager->findExistingSession([
            ['role' => 'user', 'content' => $firstUserMessage],
            ['role' => 'assistant', 'content' => 'Laravel 是……'],
            ['role' => 'user', 'content' => '继续'],
        ], 'deepseek-chat', '127.0.0.1');

        $this->assertNotNull($matched);
        // 内容不足 50 字时取完整字符串作为兜底标题
        $this->assertSame($firstUserMessage, $matched->title);
    }

    public function test_store_response_context_truncates_long_first_user_message_to_50_chars(): void
    {
        $manager = new SessionManager();

        $longMessage = str_repeat('一二三四五六七八九十', 8); // 80 字符
        $manager->storeResponseContext(
            [['role' => 'user', 'content' => $longMessage]],
            '回复',
            'deepseek-chat',
            '127.0.0.1',
            'session-truncate',
            6,
            null
        );

        $matched = $manager->findExistingSession([
            ['role' => 'user', 'content' => $longMessage],
            ['role' => 'assistant', 'content' => '回复'],
            ['role' => 'user', 'content' => '继续'],
        ], 'deepseek-chat', '127.0.0.1');

        $this->assertNotNull($matched);
        $this->assertSame(mb_substr($longMessage, 0, 50), $matched->title);
        $this->assertSame(50, mb_strlen($matched->title));
    }

    public function test_store_response_context_updates_response_message_id_for_next_turn(): void
    {
        $manager = new SessionManager();

        // 第一轮：parent_message_id=2 写入
        $manager->storeResponseContext(
            [['role' => 'user', 'content' => '第一问']],
            '第一答',
            'deepseek-chat',
            '127.0.0.1',
            'session-4',
            2
        );

        // 第二轮续问命中后，将新的 response_message_id=5 写入
        $manager->storeResponseContext(
            [
                ['role' => 'user', 'content' => '第一问'],
                ['role' => 'assistant', 'content' => '第一答'],
                ['role' => 'user', 'content' => '第二问'],
            ],
            '第二答',
            'deepseek-chat',
            '127.0.0.1',
            'session-4',
            5
        );

        $matched = $manager->findExistingSession([
            ['role' => 'user', 'content' => '第一问'],
            ['role' => 'assistant', 'content' => '第一答'],
            ['role' => 'user', 'content' => '第二问'],
            ['role' => 'assistant', 'content' => '第二答'],
            ['role' => 'user', 'content' => '第三问'],
        ], 'deepseek-chat', '127.0.0.1');

        $this->assertNotNull($matched);
        $this->assertSame('5', $matched->parent_message_id);
        // 第二轮落库时 messages=[第一问,第一答,第二问] 共 3 条 + 第二答 1 条 = 4 条
        $this->assertSame(4, $matched->message_count);
    }

    /**
     * 关键场景：客户端回传的 assistant 内容与服务端存储的不一致也能匹配
     *
     * 客户端（如 Trae）可能对 SSE 输出做格式化（去空白、规范化换行等），
     * 旧的"完整 messages 前缀哈希"机制会导致失配。
     * 新机制只依赖第一条 user 消息，因此客户端的 assistant 内容差异不影响匹配。
     */
    public function test_find_matches_even_when_client_assistant_content_differs(): void
    {
        $manager = new SessionManager();

        // 服务端第一轮存的 assistant 内容
        $manager->storeResponseContext(
            [['role' => 'user', 'content' => '你好']],
            "您好！\n\n有什么可以帮您的吗？",  // 服务端原始输出（含空行）
            'deepseek-chat',
            '127.0.0.1',
            'session-reuse-1',
            100
        );

        // 第二轮客户端回传的 assistant 内容被格式化（空行被压缩）
        $matched = $manager->findExistingSession([
            ['role' => 'user', 'content' => '你好'],
            ['role' => 'assistant', 'content' => '您好！有什么可以帮您的吗？'],  // 客户端格式化后
            ['role' => 'user', 'content' => '1+1等于几'],
        ], 'deepseek-chat', '127.0.0.1');

        $this->assertNotNull($matched, '客户端 assistant 内容差异不应导致失配');
        $this->assertSame('session-reuse-1', $matched->chat_session_id);
        $this->assertSame('100', $matched->parent_message_id);
    }

    /**
     * 不同第一条 user 消息视为不同会话
     */
    public function test_find_does_not_match_different_first_user_message(): void
    {
        $manager = new SessionManager();

        $manager->storeResponseContext(
            [['role' => 'user', 'content' => '你好']],
            '您好',
            'deepseek-chat',
            '127.0.0.1',
            'session-A',
            1
        );

        $matched = $manager->findExistingSession([
            ['role' => 'user', 'content' => '这是另一个会话的开头'],
            ['role' => 'assistant', 'content' => '好的'],
            ['role' => 'user', 'content' => '继续'],
        ], 'deepseek-chat', '127.0.0.1');

        $this->assertNull($matched);
    }

    /**
     * 不同客户端 IP 视为不同会话
     */
    public function test_find_does_not_match_different_client_ip(): void
    {
        $manager = new SessionManager();

        $manager->storeResponseContext(
            [['role' => 'user', 'content' => '你好']],
            '您好',
            'deepseek-chat',
            '127.0.0.1',
            'session-ip-1',
            1
        );

        $matched = $manager->findExistingSession([
            ['role' => 'user', 'content' => '你好'],
            ['role' => 'assistant', 'content' => '您好'],
            ['role' => 'user', 'content' => '继续'],
        ], 'deepseek-chat', '192.168.1.1');

        $this->assertNull($matched);
    }

    /**
     * 不同模型视为不同会话
     */
    public function test_find_does_not_match_different_model(): void
    {
        $manager = new SessionManager();

        $manager->storeResponseContext(
            [['role' => 'user', 'content' => '你好']],
            '您好',
            'deepseek-chat',
            '127.0.0.1',
            'session-model-1',
            1
        );

        $matched = $manager->findExistingSession([
            ['role' => 'user', 'content' => '你好'],
            ['role' => 'assistant', 'content' => '您好'],
            ['role' => 'user', 'content' => '继续'],
        ], 'deepseek-reasoner', '127.0.0.1');

        $this->assertNull($matched);
    }
}
