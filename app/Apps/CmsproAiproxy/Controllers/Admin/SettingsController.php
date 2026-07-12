<?php

namespace App\Apps\CmsproAiproxy\Controllers\Admin;

use App\Http\Responses\ApiResponse;
use App\Models\ConfigGroup;
use App\Models\ConfigItem;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\ConnectException;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class SettingsController extends Controller
{
    public function index(): array
    {
        $settings = [];
        $keys = ['api_key', 'global_timeout', 'max_fallback_channels', 'log_retention_days', 'enable_stats', 'verify_ssl',
                 'user_key_enabled', 'user_key_max_count'];

        foreach ($keys as $key) {
            $item = ConfigItem::where('code', 'app_cmspro_aiproxy_' . $key)->first();
            $settings[$key] = $item ? $item->value : '';
        }

        // api_key 脱敏（保留完整值供前端回填）
        if (!empty($settings['api_key']) && strlen($settings['api_key']) >= 8) {
            $settings['api_key_masked'] = substr($settings['api_key'], 0, 4) . '****' . substr($settings['api_key'], -4);
        } else {
            $settings['api_key_masked'] = empty($settings['api_key']) ? '' : '****';
        }

        // 同步用户端菜单显隐状态
        $userKeyEnabled = (string) ($settings['user_key_enabled'] ?? '') === '1';
        \App\Models\AdminMenu::where('app_id', 'cmspro.aiproxy')
            ->where('terminal_type', 'user')
            ->update(['visible' => $userKeyEnabled ? 1 : 0, 'status' => $userKeyEnabled ? 1 : 0]);

        return ApiResponse::success($settings);
    }

    public function update(Request $request): array
    {
        $data = $request->all();

        $group = ConfigGroup::firstOrCreate(
            ['code' => 'cmspro_aiproxy'],
            ['name' => 'AI聚合代理配置', 'sort' => 99]
        );

        foreach ($data as $key => $value) {
            if (in_array($key, ['api_key', 'global_timeout', 'max_fallback_channels', 'log_retention_days', 'enable_stats', 'verify_ssl',
                                 'user_key_enabled', 'user_key_max_count'])) {
                $type = match ($key) {
                    'api_key' => 'password',
                    'global_timeout', 'max_fallback_channels', 'log_retention_days', 'user_key_max_count' => 'number',
                    default => 'text',
                };

                ConfigItem::updateOrCreate(
                    ['code' => 'app_cmspro_aiproxy_' . $key],
                    [
                        'group_id' => $group->id,
                        'value' => (string) $value,
                        'type' => $type,
                        'name' => $key,
                    ]
                );
            }
        }

        // 同步用户端菜单显隐：user_key_enabled 开启时显示，关闭时隐藏
        if (array_key_exists('user_key_enabled', $data)) {
            $enabled = (string) $data['user_key_enabled'] === '1';
            \App\Models\AdminMenu::where('app_id', 'cmspro.aiproxy')
                ->where('terminal_type', 'user')
                ->update(['visible' => $enabled ? 1 : 0, 'status' => $enabled ? 1 : 0]);
        }

        return ApiResponse::success();
    }

    /**
     * 接口测试：由后端 PHP 代理请求上游接口并转发 SSE 流式响应
     * 避免浏览器直接请求上游时因 CORS / Mixed Content 被拦截
     */
    public function testChat(Request $request)
    {
        $data = $request->validate([
            'protocol' => 'required|in:openai,gemini,anthropic',
            'base_url' => 'required|string',
            'api_key' => 'nullable|string',
            'model' => 'required|string',
            'messages' => 'required|array',
        ]);

        [$url, $headers, $body] = $this->buildTestRequest(
            $data['protocol'],
            rtrim($data['base_url'], '/'),
            $data['api_key'] ?? '',
            $data['model'],
            $data['messages']
        );

        return response()->stream(
            function () use ($url, $headers, $body) {
                $this->forwardUpstreamStream($url, $headers, $body);
            },
            200,
            [
                'Content-Type' => 'text/event-stream',
                'Cache-Control' => 'no-cache',
                'X-Accel-Buffering' => 'no',
            ]
        );
    }

    /**
     * 接口测试：测试连接并获取上游模型列表
     * 由后端 PHP 请求上游 /models 接口，避免浏览器 CORS 限制
     */
    public function testConnection(Request $request): array
    {
        $data = $request->validate([
            'protocol' => 'required|in:openai,gemini,anthropic',
            'base_url' => 'required|string',
            'api_key' => 'nullable|string',
        ]);

        [$url, $headers] = $this->buildModelsRequest(
            $data['protocol'],
            rtrim($data['base_url'], '/'),
            $data['api_key'] ?? ''
        );

        try {
            $client = new Client([
                'timeout' => 30,
                'connect_timeout' => 10,
                'http_errors' => false,
                'verify' => $this->shouldVerifySsl(),
            ]);

            $response = $client->get($url, ['headers' => $headers]);
            $statusCode = $response->getStatusCode();
            $body = $response->getBody()->getContents();

            if ($statusCode >= 400) {
                return ApiResponse::error(50003, '上游返回 HTTP ' . $statusCode . '：' . $body);
            }

            $models = $this->parseModelsResponse($data['protocol'], $body);

            if (empty($models)) {
                return ApiResponse::error(50004, '未能获取到模型列表，请检查接口地址和协议');
            }

            return ApiResponse::success([
                'models' => $models,
                'count' => count($models),
            ]);
        } catch (ConnectException $e) {
            return ApiResponse::error(50005, '连接上游失败：' . $e->getMessage());
        } catch (\Throwable $e) {
            return ApiResponse::error(50006, '测试请求异常：' . $e->getMessage());
        }
    }

    /**
     * 根据协议构造上游测试请求的 URL、headers、body
     */
    protected function buildTestRequest(string $protocol, string $baseUrl, string $apiKey, string $model, array $messages): array
    {
        switch ($protocol) {
            case 'gemini':
                $url = $baseUrl . '/' . $model . ':streamGenerateContent?alt=sse';
                $body = [
                    'contents' => array_map(function ($m) {
                        return [
                            'role' => ($m['role'] ?? 'user') === 'assistant' ? 'model' : 'user',
                            'parts' => [['text' => $m['content'] ?? '']],
                        ];
                    }, $messages),
                ];
                $headers = [
                    'Content-Type' => 'application/json',
                    'Authorization' => 'Bearer ' . $apiKey,
                ];
                break;
            case 'anthropic':
                $url = $baseUrl . '/messages';
                $filtered = array_values(array_filter(
                    $messages,
                    fn ($m) => ($m['role'] ?? '') !== 'system'
                ));
                $body = [
                    'model' => $model,
                    'messages' => $filtered,
                    'max_tokens' => 4096,
                    'stream' => true,
                ];
                $headers = [
                    'Content-Type' => 'application/json',
                    'x-api-key' => $apiKey,
                    'anthropic-version' => '2023-06-01',
                ];
                break;
            default: // openai
                $url = $baseUrl . '/chat/completions';
                $body = [
                    'model' => $model,
                    'messages' => $messages,
                    'stream' => true,
                ];
                $headers = [
                    'Content-Type' => 'application/json',
                    'Authorization' => 'Bearer ' . $apiKey,
                ];
        }

        return [$url, $headers, $body];
    }

    /**
     * 发起 Guzzle 流式请求并转发 SSE 数据到客户端
     */
    protected function forwardUpstreamStream(string $url, array $headers, array $body): void
    {
        try {
            $client = new Client([
                'timeout' => 60,
                'connect_timeout' => 10,
                'http_errors' => false,
                'verify' => $this->shouldVerifySsl(),
            ]);

            $response = $client->post($url, [
                'headers' => $headers,
                'json' => $body,
                'stream' => true,
            ]);

            $statusCode = $response->getStatusCode();
            if ($statusCode >= 400) {
                $errorBody = '';
                try {
                    $errorBody = $response->getBody()->getContents();
                } catch (\Throwable) {
                }
                $this->emitSseError('上游返回 HTTP ' . $statusCode, 'upstream_error', $statusCode, $errorBody);
                return;
            }

            $stream = $response->getBody();
            while (!$stream->eof()) {
                $chunk = $stream->read(1024);
                if ($chunk !== '') {
                    echo $chunk;
                    ob_flush();
                    flush();
                }
            }
        } catch (ConnectException $e) {
            $this->emitSseError('连接上游失败：' . $e->getMessage(), 'connect_error');
        } catch (\Throwable $e) {
            $this->emitSseError('测试请求异常：' . $e->getMessage(), 'test_error');
        }
    }

    /**
     * 输出 SSE 格式的错误事件并结束流
     */
    protected function emitSseError(string $message, string $type, int $code = 0, string $detail = ''): void
    {
        $payload = [
            'error' => [
                'message' => $message,
                'type' => $type,
                'code' => $code,
            ],
        ];
        if ($detail !== '') {
            $payload['error']['detail'] = $detail;
        }
        echo 'data: ' . json_encode($payload, JSON_UNESCAPED_UNICODE) . "\n\n";
        echo 'data: [DONE]' . "\n\n";
        ob_flush();
        flush();
    }

    /**
     * 根据协议构造获取模型列表的请求 URL 和 headers
     */
    protected function buildModelsRequest(string $protocol, string $baseUrl, string $apiKey): array
    {
        $url = $baseUrl . '/models';
        $headers = ['Accept' => 'application/json'];

        switch ($protocol) {
            case 'anthropic':
                $headers['x-api-key'] = $apiKey;
                $headers['anthropic-version'] = '2023-06-01';
                break;
            case 'gemini':
            default: // openai
                $headers['Authorization'] = 'Bearer ' . $apiKey;
        }

        return [$url, $headers];
    }

    /**
     * 按协议解析上游模型列表响应，统一返回 [{id, name, type}] 格式
     */
    protected function parseModelsResponse(string $protocol, string $body): array
    {
        $data = json_decode($body, true);
        if (!is_array($data)) {
            return [];
        }

        $models = [];

        switch ($protocol) {
            case 'gemini':
                // Gemini: { "models": [{ "name": "models/gemini-pro", "displayName": "Gemini Pro" }] }
                foreach ($data['models'] ?? [] as $m) {
                    $name = (string) ($m['name'] ?? '');
                    if (str_starts_with($name, 'models/')) {
                        $name = substr($name, 7);
                    }
                    if ($name !== '') {
                        $models[] = [
                            'id' => $name,
                            'name' => (string) ($m['displayName'] ?? $name),
                            'type' => '',
                        ];
                    }
                }
                break;
            case 'anthropic':
                // Anthropic: { "data": [{ "id": "claude-3-5-sonnet-20241022", "display_name": "Claude 3.5 Sonnet" }] }
                foreach ($data['data'] ?? [] as $m) {
                    $id = (string) ($m['id'] ?? '');
                    if ($id !== '') {
                        $models[] = [
                            'id' => $id,
                            'name' => (string) ($m['display_name'] ?? $id),
                            'type' => (string) ($m['type'] ?? ''),
                        ];
                    }
                }
                break;
            default: // openai
                // OpenAI: { "data": [{ "id": "gpt-4", "owned_by": "openai" }] }
                foreach ($data['data'] ?? [] as $m) {
                    $id = (string) ($m['id'] ?? '');
                    if ($id !== '') {
                        $models[] = [
                            'id' => $id,
                            'name' => $id,
                            'type' => (string) ($m['owned_by'] ?? ''),
                        ];
                    }
                }
        }

        return $models;
    }

    /**
     * 是否启用 SSL 证书校验
     * 生产环境必须开启；本地开发若遇 cURL error 60 可临时关闭
     */
    protected function shouldVerifySsl(): bool
    {
        try {
            $value = ConfigItem::where('code', 'app_cmspro_aiproxy_verify_ssl')->value('value');
            return (bool) (int) ($value ?? 1);
        } catch (\Throwable $e) {
            return true;
        }
    }
}
