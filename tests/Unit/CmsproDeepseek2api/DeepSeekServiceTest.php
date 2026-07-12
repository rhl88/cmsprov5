<?php

namespace Tests\Unit\CmsproDeepseek2api;

use App\Apps\CmsproDeepseek2api\Services\DeepSeekService;
use Tests\TestCase;

class DeepSeekServiceTest extends TestCase
{
    protected function callProtected(DeepSeekService $service, string $method, array $args = []): mixed
    {
        $reflectionMethod = new \ReflectionMethod($service, $method);
        $reflectionMethod->setAccessible(true);

        return $reflectionMethod->invokeArgs($service, $args);
    }

    public function test_parse_stream_line_extracts_response_message_id_from_ready_event(): void
    {
        $service = new DeepSeekService();

        $result = $this->callProtected($service, 'parseStreamLine', [
            'data: {"request_message_id":1,"response_message_id":2,"model_type":"default"}',
        ]);

        $this->assertSame(1, $result['request_message_id'] ?? null);
        $this->assertSame(2, $result['response_message_id'] ?? null);
    }

    public function test_extract_latest_user_message_returns_last_user_content(): void
    {
        $service = new DeepSeekService();

        $result = $this->callProtected($service, 'extractLatestUserMessage', [[
            ['role' => 'system', 'content' => '你是助手'],
            ['role' => 'user', 'content' => '第一问'],
            ['role' => 'assistant', 'content' => '第一答'],
            ['role' => 'user', 'content' => '继续分析'],
        ]]);

        $this->assertSame('继续分析', $result);
    }

    public function test_parse_stream_line_extracts_title_from_set_path(): void
    {
        $service = new DeepSeekService();

        $result = $this->callProtected($service, 'parseStreamLine', [
            'data: {"p":"session/title","o":"SET","v":"会议纪要总结"}',
        ]);

        $this->assertSame('会议纪要总结', $result['title'] ?? null);
    }

    public function test_parse_stream_line_extracts_title_from_bare_string_after_event_title(): void
    {
        $service = new DeepSeekService();

        // 先发送 event: title 让 lastEvent 被记录
        $this->callProtected($service, 'parseStreamLine', ['event: title']);
        // 紧跟一个裸字符串 data
        $result = $this->callProtected($service, 'parseStreamLine', ['data: "裸字符串标题"']);

        $this->assertSame('裸字符串标题', $result['title'] ?? null);
    }

    public function test_parse_stream_line_extracts_response_message_id_from_set_path(): void
    {
        $service = new DeepSeekService();

        $result = $this->callProtected($service, 'parseStreamLine', [
            'data: {"p":"response/message_id","o":"SET","v":7}',
        ]);

        $this->assertSame(7, $result['response_message_id'] ?? null);
    }

    public function test_parse_stream_line_extracts_parent_message_id_from_set_path(): void
    {
        $service = new DeepSeekService();

        $result = $this->callProtected($service, 'parseStreamLine', [
            'data: {"p":"response/parent_id","o":"SET","v":5}',
        ]);

        $this->assertSame(5, $result['parent_message_id'] ?? null);
    }

    public function test_parse_stream_line_normalizes_string_message_id(): void
    {
        $service = new DeepSeekService();

        $result = $this->callProtected($service, 'parseStreamLine', [
            'data: {"p":"response/message_id","o":"SET","v":"9"}',
        ]);

        $this->assertSame(9, $result['response_message_id'] ?? null);
    }
}
