<?php

namespace App\Apps\CmsproFreebuffproxy\Controllers\Proxy;

use App\Apps\CmsproFreebuffproxy\Services\ModelService;
use App\Apps\CmsproFreebuffproxy\Services\ProxyService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * OpenAI 兼容 API 控制器（对外）
 *
 * 端点：
 * - POST /{prefix}/chat/completions  聊天补全（流式/非流式）
 * - GET  /{prefix}/models            模型列表
 */
class ProxyController extends Controller
{
    protected ProxyService $proxyService;
    protected ModelService $modelService;

    public function __construct()
    {
        $this->proxyService = app(ProxyService::class);
        $this->modelService = app(ModelService::class);
    }

    /**
     * 处理 Chat Completions 请求
     */
    public function chatCompletions(Request $request): mixed
    {
        $authResult = $this->authenticate($request);
        if ($authResult !== null) {
            return $authResult;
        }

        $json = $request->json()->all();
        $messages = $json['messages'] ?? [];

        if (empty($messages)) {
            return response()->json([
                'error' => ['message' => 'messages 参数不能为空', 'type' => 'invalid_request_error', 'code' => 400],
            ], 400);
        }

        if (empty($json['model'])) {
            $json['model'] = config('apps.cmspro.freebuffproxy.default_model', 'deepseek/deepseek-v4-flash');
        }

        $json['model'] = $this->modelService->resolveModel($json['model']);

        $clientIp = $request->ip();
        if (!empty($json['stream'])) {
            return $this->proxyService->streamChatCompletions($json, $clientIp);
        }

        $result = $this->proxyService->bufferedChatCompletions($json, $clientIp);

        if (isset($result['error'])) {
            $httpCode = $result['error']['code'] ?? 502;
            return response()->json($result, $httpCode);
        }

        return response()->json($result);
    }

    /**
     * 获取可用模型列表（OpenAI 兼容格式）
     */
    public function listModels(Request $request): JsonResponse
    {
        $authResult = $this->authenticate($request);
        if ($authResult !== null) {
            return $authResult;
        }

        $models = $this->modelService->getModelListForOpenAi();
        return response()->json([
            'object' => 'list',
            'data'   => $models,
        ]);
    }

    /**
     * API 密钥鉴权
     *
     * 注意：未配置 proxy_api_key 时不鉴权（仅限内网调试使用）。
     * 对外提供服务时务必在配置管理中设置 API 密钥，否则任何人可调用消耗配额。
     */
    protected function authenticate(Request $request): ?JsonResponse
    {
        $proxyApiKey = config('apps.cmspro.freebuffproxy.proxy_api_key', '');
        if (empty($proxyApiKey)) {
            // 未配置密钥则不鉴权（仅限内网调试使用）
            return null;
        }

        $bearerToken = $request->bearerToken();
        if (!$bearerToken || $bearerToken !== $proxyApiKey) {
            return response()->json([
                'error' => ['message' => '无效的 API 密钥', 'type' => 'authentication_error', 'code' => 401],
            ], 401);
        }

        return null;
    }
}
