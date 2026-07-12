<?php

namespace Tests\Unit\CmsproAihub;

use App\Apps\CmsproAihub\Controllers\Proxy\SimpleProxyController;
use Tests\TestCase;

class SimpleProxyControllerTest extends TestCase
{
    /**
     * 反射调用 protected 方法
     */
    protected function callProtected(SimpleProxyController $controller, string $method, array $args = []): mixed
    {
        $ref = new \ReflectionMethod($controller, $method);
        $ref->setAccessible(true);

        return $ref->invokeArgs($controller, $args);
    }

    public function test_filter_headers_removes_hop_by_hop_headers()
    {
        $controller = new SimpleProxyController();

        $input = [
            'host' => ['example.com'],
            'content-length' => ['123'],
            'connection' => ['keep-alive'],
            'transfer-encoding' => ['chunked'],
            'keep-alive' => ['timeout=5'],
            'authorization' => ['Bearer sk-xxx'],
            'x-api-key' => ['sk-ant-xxx'],
            'anthropic-version' => ['2023-06-01'],
            'content-type' => ['application/json'],
        ];

        $result = $this->callProtected($controller, 'filterHeaders', [$input]);

        $this->assertArrayNotHasKey('host', $result);
        $this->assertArrayNotHasKey('content-length', $result);
        $this->assertArrayNotHasKey('connection', $result);
        $this->assertArrayNotHasKey('transfer-encoding', $result);
        $this->assertArrayNotHasKey('keep-alive', $result);
        $this->assertEquals('Bearer sk-xxx', $result['authorization']);
        $this->assertEquals('sk-ant-xxx', $result['x-api-key']);
        $this->assertEquals('2023-06-01', $result['anthropic-version']);
        $this->assertEquals('application/json', $result['content-type']);
    }

    public function test_filter_headers_normalizes_value_to_string()
    {
        $controller = new SimpleProxyController();

        $input = [
            'authorization' => ['Bearer token'],
            'accept' => ['application/json'],
        ];

        $result = $this->callProtected($controller, 'filterHeaders', [$input]);

        $this->assertSame('Bearer token', $result['authorization']);
        $this->assertSame('application/json', $result['accept']);
    }

    public function test_filter_response_headers_removes_stream_unsafe_headers()
    {
        $controller = new SimpleProxyController();

        $input = [
            'Content-Type' => ['text/event-stream'],
            'Content-Length' => ['9999'],
            'Transfer-Encoding' => ['chunked'],
            'Connection' => ['keep-alive'],
            'Keep-Alive' => ['timeout=5'],
            'Cache-Control' => ['no-cache'],
        ];

        $result = $this->callProtected($controller, 'filterResponseHeaders', [$input]);

        $this->assertArrayNotHasKey('Content-Length', $result);
        $this->assertArrayNotHasKey('Transfer-Encoding', $result);
        $this->assertArrayNotHasKey('Connection', $result);
        $this->assertArrayNotHasKey('Keep-Alive', $result);
        $this->assertEquals('text/event-stream', $result['Content-Type']);
        $this->assertEquals('no-cache', $result['Cache-Control']);
    }

    public function test_filter_response_headers_normalizes_value_to_string()
    {
        $controller = new SimpleProxyController();

        $input = [
            'X-Request-Id' => ['abc-123'],
        ];

        $result = $this->callProtected($controller, 'filterResponseHeaders', [$input]);

        $this->assertSame('abc-123', $result['X-Request-Id']);
    }

    public function test_resolve_upstream_url_returns_valid_url()
    {
        $controller = new SimpleProxyController();

        $result = $this->callProtected($controller, 'resolveUpstreamUrl', [
            'https:%2F%2Fapi.openai.com%2Fv1%2Fchat%2Fcompletions',
        ]);

        $this->assertSame('https://api.openai.com/v1/chat/completions', $result);
    }

    public function test_resolve_upstream_url_trims_trailing_slash()
    {
        $controller = new SimpleProxyController();

        $result = $this->callProtected($controller, 'resolveUpstreamUrl', [
            'https://api.openai.com/v1/chat/completions/',
        ]);

        $this->assertSame('https://api.openai.com/v1/chat/completions', $result);
    }

    public function test_resolve_upstream_url_returns_null_for_invalid_url()
    {
        $controller = new SimpleProxyController();

        $result = $this->callProtected($controller, 'resolveUpstreamUrl', ['not-a-url']);
        $this->assertNull($result);

        $result = $this->callProtected($controller, 'resolveUpstreamUrl', ['']);
        $this->assertNull($result);
    }

    public function test_build_options_uses_raw_body_content()
    {
        $controller = new SimpleProxyController();

        $request = \Illuminate\Http\Request::create(
            'https://example.com/api/aiproxy/https://api.openai.com/v1/chat/completions',
            'POST',
            [],
            [],
            [],
            ['HTTP_CONTENT_TYPE' => 'application/json'],
            '{"model":"gpt-4o","stream":true}'
        );

        $options = $this->callProtected($controller, 'buildOptions', [$request]);

        $this->assertSame('{"model":"gpt-4o","stream":true}', $options['body']);
    }

    public function test_build_options_enables_stream_mode_and_no_timeout()
    {
        $controller = new SimpleProxyController();

        $request = \Illuminate\Http\Request::create(
            'https://example.com/api/aiproxy/https://api.openai.com/v1/chat/completions',
            'POST',
            [],
            [],
            [],
            ['HTTP_CONTENT_TYPE' => 'application/json'],
            '{}'
        );

        $options = $this->callProtected($controller, 'buildOptions', [$request]);

        $this->assertTrue($options['stream']);
        $this->assertSame(0, $options['timeout']);
        $this->assertSame(10, $options['connect_timeout']);
        $this->assertFalse($options['verify']);
    }

    public function test_build_options_filters_request_headers()
    {
        $controller = new SimpleProxyController();

        $request = \Illuminate\Http\Request::create(
            'https://example.com/api/aiproxy/https://api.openai.com/v1/chat/completions',
            'POST',
            [],
            [],
            [],
            [
                'HTTP_HOST' => 'example.com',
                'HTTP_AUTHORIZATION' => 'Bearer sk-xxx',
                'HTTP_CONTENT_TYPE' => 'application/json',
            ],
            '{}'
        );

        $options = $this->callProtected($controller, 'buildOptions', [$request]);

        $this->assertArrayNotHasKey('host', $options['headers']);
        $this->assertEquals('Bearer sk-xxx', $options['headers']['authorization']);
    }
}
