<?php

namespace Tests\Feature\CmsproAihub;

use App\Apps\CmsproAihub\Controllers\Proxy\SimpleProxyController;
use App\Apps\CmsproAihub\ServiceProvider;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use Tests\TestCase;

class ProxyForwardTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // CmsproAihub 应用未在数据库启用，手动注册路由
        $this->app->register(ServiceProvider::class);
    }

    /**
     * 注入带 mock handler 的 Guzzle Client 到控制器实例，并绑定到容器
     * 使路由解析控制器时复用同一实例
     */
    protected function bindMockClient(array $mockResponses): void
    {
        $mock = new MockHandler($mockResponses);
        $client = new Client(['handler' => HandlerStack::create($mock)]);

        $controller = new SimpleProxyController();
        $controller->client = $client;

        $this->app->instance(SimpleProxyController::class, $controller);
    }

    public function test_non_streaming_response_is_forwarded_as_is()
    {
        $mockBody = json_encode(['choices' => [['message' => ['content' => 'hi']]]]);
        $this->bindMockClient([
            new Response(200, ['Content-Type' => 'application/json'], $mockBody),
        ]);

        $response = $this->call(
            'POST',
            '/api/aiproxy/https://api.openai.com/v1/chat/completions',
            [],
            [],
            [],
            ['HTTP_AUTHORIZATION' => 'Bearer sk-xxx', 'HTTP_CONTENT_TYPE' => 'application/json'],
            '{"model":"gpt-4o","messages":[]}'
        );

        $this->assertEquals(200, $response->getStatusCode());
        // StreamedResponse 内容在 sendContent 时产生，getContent() 为空，需手动捕获
        $content = $this->captureStreamedContent($response);
        $this->assertStringContainsString('hi', $content);
    }

    public function test_upstream_error_is_forwarded_as_is()
    {
        $errorBody = json_encode(['error' => ['message' => 'Invalid API key', 'type' => 'invalid_request_error']]);
        $this->bindMockClient([
            new Response(401, ['Content-Type' => 'application/json'], $errorBody),
        ]);

        $response = $this->call(
            'POST',
            '/api/aiproxy/https://api.openai.com/v1/chat/completions',
            [],
            [],
            [],
            ['HTTP_AUTHORIZATION' => 'Bearer wrong', 'HTTP_CONTENT_TYPE' => 'application/json'],
            '{"model":"gpt-4o"}'
        );

        $this->assertEquals(401, $response->getStatusCode());
        $content = $this->captureStreamedContent($response);
        $this->assertStringContainsString('Invalid API key', $content);
    }

    /**
     * 捕获 StreamedResponse 的流式输出
     *
     * 双层 ob：内层吸收 callback 中的 ob_flush()，外层捕获实际内容
     */
    protected function captureStreamedContent($response): string
    {
        ob_start();
        ob_start();
        $response->baseResponse->sendContent();
        ob_end_clean();

        return (string) ob_get_clean();
    }

    public function test_invalid_url_returns_400()
    {
        $response = $this->call(
            'POST',
            '/api/aiproxy/not-a-valid-url',
            [],
            [],
            [],
            [],
            '{}'
        );

        $this->assertEquals(400, $response->getStatusCode());
        $this->assertStringContainsString('invalid_url', $response->getContent());
    }
}
