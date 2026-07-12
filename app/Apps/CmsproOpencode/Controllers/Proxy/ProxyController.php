<?php

namespace App\Apps\CmsproOpencode\Controllers\Proxy;

use App\Apps\CmsproOpencode\Services\ModelAliasService;
use App\Apps\CmsproOpencode\Services\TranslationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProxyController extends Controller
{
    protected TranslationService $translationService;
    protected ModelAliasService $modelAliasService;

    public function __construct()
    {
        $this->translationService = new TranslationService();
        $this->modelAliasService = new ModelAliasService();
    }

    /**
     * 处理 Chat Completions 请求
     */
    public function chatCompletions(Request $request): mixed
    {
        // 1. API 密钥鉴权
        $authResult = $this->authenticate($request);
        if ($authResult !== null) {
            return $authResult;
        }

        // 2. 从 JSON body 获取参数
        $json = $request->json()->all();
        $messages = $json['messages'] ?? [];

        if (empty($messages)) {
            return response()->json([
                'error' => ['message' => 'messages 参数不能为空', 'type' => 'invalid_request', 'code' => 400],
            ], 400);
        }

        // 3. 模型别名反向解析：display_name → model_name
        if (isset($json['model'])) {
            $json['model'] = $this->modelAliasService->resolveModel($json['model']);
        }

        // 4. 流式 / 非流式转发
        if (!empty($json['stream'])) {
            return $this->streamResponse($json);
        }

        $result = $this->translationService->chatCompletions($json);

        if (isset($result['error'])) {
            $httpCode = $result['error']['code'] ?? 502;
            return response()->json($result, $httpCode);
        }

        return response()->json($result);
    }

    /**
     * SSE 流式响应
     */
    protected function streamResponse(array $params): StreamedResponse
    {
        return response()->stream(function () use ($params) {
            // 客户端断开连接后继续执行，确保日志记录完成
            ignore_user_abort(true);
            // 取消 PHP 执行时间限制，避免长耗时流式请求被中断
            set_time_limit(0);
            // 关闭所有 PHP 输出缓冲层，确保 SSE 数据即时发送
            while (ob_get_level() > 0) {
                ob_end_flush();
            }
            ob_implicit_flush(true);

            $this->translationService->streamZenApi($params);
        }, 200, [
            'Content-Type' => 'text/event-stream',
            'Cache-Control' => 'no-cache',
            'X-Accel-Buffering' => 'no',
            'Connection' => 'keep-alive',
        ]);
    }

    /**
     * 获取可用模型列表（含别名映射）
     */
    public function listModels(Request $request): JsonResponse
    {
        $authResult = $this->authenticate($request);
        if ($authResult !== null) {
            return $authResult;
        }

        $models = $this->modelAliasService->getModelList();
        return response()->json([
            'object' => 'list',
            'data' => $models,
        ]);
    }

    /**
     * API 密钥鉴权
     */
    protected function authenticate(Request $request): ?JsonResponse
    {
        $proxyApiKey = config('apps.cmspro.opencode.proxy_api_key', '');
        if (empty($proxyApiKey)) {
            return null; // 未配置密钥则不鉴权
        }

        $bearerToken = $request->bearerToken();
        if (!$bearerToken || $bearerToken !== $proxyApiKey) {
            return response()->json([
                'error' => ['message' => '无效的 API 密钥', 'type' => 'auth_error', 'code' => 401],
            ], 401);
        }

        return null;
    }
}
