<?php

namespace App\Apps\CmsproAihub\Controllers\Proxy;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;
use Psr\Http\Message\ResponseInterface;

class SimpleProxyController extends Controller
{
    /**
     * Guzzle 客户端（测试时可注入 mock）
     */
    public ?Client $client = null;

    /**
     * 流式 1:1 转发：原始字节透传请求体，流式输出响应
     */
    public function handle(Request $request, string $path)
    {
        $upstream = $this->resolveUpstreamUrl($path);

        if ($upstream === null) {
            return response()->json([
                'error' => [
                    'message' => 'Invalid upstream URL',
                    'type' => 'invalid_url',
                    'code' => 400,
                ],
            ], 400);
        }

        $client = $this->client ?? new Client([
            'timeout' => 0,
            'connect_timeout' => 10,
            'verify' => false,
        ]);

        try {
            $response = $client->request($request->getMethod(), $upstream, $this->buildOptions($request));

            return $this->streamResponse($response);
        } catch (RequestException $e) {
            if ($e->hasResponse()) {
                return $this->streamResponse($e->getResponse());
            }

            return response()->json([
                'error' => [
                    'message' => $e->getMessage(),
                    'type' => 'proxy_error',
                    'code' => 502,
                ],
            ], 502);
        } catch (\Throwable $e) {
            return response()->json([
                'error' => [
                    'message' => $e->getMessage(),
                    'type' => 'server_error',
                    'code' => 500,
                ],
            ], 500);
        }
    }

    /**
     * 流式输出上游响应：用 StreamedResponse 逐块 echo，确保 SSE 实时性，
     * 同时返回标准 Response 对象便于测试与中间件链处理
     */
    protected function streamResponse(ResponseInterface $response)
    {
        $headers = $this->filterResponseHeaders($response->getHeaders());
        $headers['Cache-Control'] = 'no-cache, no-store, must-revalidate';
        $headers['X-Accel-Buffering'] = 'no';

        $body = $response->getBody();

        return response()->stream(function () use ($body) {
            // 关闭所有 PHP 输出缓冲层，确保 SSE 流式数据即时发送
            // PHP-FPM 默认 output_buffering=4096，会缓冲小块数据导致客户端收不到实时数据
            while (ob_get_level() > 0) {
                ob_end_flush();
            }

            while (!$body->eof()) {
                echo $body->read(8192);
                flush();
            }
        }, $response->getStatusCode(), $headers);
    }

    /**
     * 过滤请求头，移除 hop-by-hop 头与 host
     */
    protected function filterHeaders(array $headers): array
    {
        $drop = [
            'host', 'content-length', 'connection', 'transfer-encoding',
            'keep-alive', 'proxy-authenticate', 'proxy-authorization',
            'te', 'trailers', 'upgrade',
        ];

        $result = [];
        foreach ($headers as $key => $value) {
            $key = strtolower($key);
            if (in_array($key, $drop, true)) {
                continue;
            }
            $result[$key] = is_array($value) ? ($value[0] ?? '') : $value;
        }

        return $result;
    }

    /**
     * 过滤响应头：移除流式不安全的头（content-length/transfer-encoding/connection/keep-alive），
     * 由 web server 根据实际输出方式重新设置
     */
    protected function filterResponseHeaders(array $headers): array
    {
        $drop = ['content-length', 'transfer-encoding', 'connection', 'keep-alive'];

        $result = [];
        foreach ($headers as $key => $value) {
            if (in_array(strtolower($key), $drop, true)) {
                continue;
            }
            $result[$key] = is_array($value) ? ($value[0] ?? '') : $value;
        }

        return $result;
    }

    /**
     * 还原并校验上游 URL
     *
     * @return string|null 合法 URL 返回字符串，非法返回 null
     */
    protected function resolveUpstreamUrl(string $path): ?string
    {
        $url = rtrim(urldecode($path), '/');

        if (empty($url) || !filter_var($url, FILTER_VALIDATE_URL)) {
            return null;
        }

        return $url;
    }

    /**
     * 构造 Guzzle 请求选项
     */
    protected function buildOptions(Request $request): array
    {
        return [
            'stream' => true,
            'headers' => $this->filterHeaders($request->headers->all()),
            'body' => $request->getContent(),
            'query' => $request->query(),
            'timeout' => 0,
            'connect_timeout' => 10,
            'verify' => false,
        ];
    }
}
