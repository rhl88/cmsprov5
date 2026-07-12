<?php

namespace App\Apps\CmsproFlow\Services\NodeHandlers;

use App\Models\AppModel;
use Illuminate\Support\Facades\Http;

/**
 * 应用调用节点处理器
 *
 * 调用 CmsPro 平台上其他已安装应用的 API 接口，
 * 实现工作流与所有应用间的零代码互通。
 *
 * 调用方式：通过内部 HTTP 请求访问目标应用的路由端点。
 */
class AppCallHandler extends AbstractNodeHandler
{
    protected string $alias = 'app_call';
    protected string $name = '应用调用';

    public function execute(array $formData, array $context): array
    {
        $appId = $this->getField($formData, 'app_id', '');
        $endpoint = $this->getField($formData, 'api_endpoint', '');
        $method = strtoupper($this->getField($formData, 'method', 'GET'));
        $params = $this->getField($formData, 'params', '');
        $timeout = (int) $this->getField($formData, 'timeout', 30);

        if (empty($appId)) {
            return $this->failure('目标应用不能为空');
        }
        if (empty($endpoint)) {
            return $this->failure('API 端点不能为空');
        }

        // 校验目标应用已安装且启用
        $app = AppModel::where('app_id', $appId)->where('status', 1)->first();
        if (!$app) {
            return $this->failure("目标应用 {$appId} 未安装或未启用");
        }

        // 解析参数 JSON
        $parsedParams = [];
        if (!empty($params)) {
            $parsedParams = json_decode($params, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                return $this->failure('参数 JSON 格式错误：' . json_last_error_msg());
            }
        }

        // 构建内部请求 URL
        $url = $this->buildInternalUrl($endpoint);

        $allowedMethods = ['GET', 'POST', 'PUT', 'DELETE', 'PATCH'];
        if (!in_array($method, $allowedMethods, true)) {
            return $this->failure('不支持的请求方法：' . $method);
        }

        try {
            $request = Http::timeout($timeout)
                ->acceptJson()
                ->withHeaders([
                    'X-Internal-Call' => 'cmspro.flow',
                    'X-Target-App' => $appId,
                ]);

            if ($method === 'GET') {
                $response = $request->get($url, $parsedParams);
            } else {
                $response = $request->{strtolower($method)}($url, $parsedParams);
            }

            $body = $response->body();
            $jsonBody = json_decode($body, true);

            $result = [
                'app_id' => $appId,
                'endpoint' => $endpoint,
                'status' => $response->status(),
                'body' => $jsonBody !== null ? $jsonBody : $body,
                'is_json' => $jsonBody !== null,
            ];

            $message = "应用调用 {$appId} HTTP {$response->status()} - " . ($response->successful() ? '成功' : '失败');
            return $response->successful()
                ? $this->success($message, $result)
                : $this->failure($message, $result);
        } catch (\Throwable $e) {
            $this->log('error', '应用调用异常', [
                'app_id' => $appId,
                'endpoint' => $endpoint,
                'error' => $e->getMessage(),
            ]);
            return $this->failure('应用调用异常：' . $e->getMessage());
        }
    }

    /**
     * 构建内部请求 URL
     *
     * @param string $endpoint 目标 API 端点路径（如 /admin/cmspro/taskmgr/api/tasks）
     * @return string 完整 URL
     */
    protected function buildInternalUrl(string $endpoint): string
    {
        $endpoint = '/' . ltrim($endpoint, '/');

        // 优先使用配置的内部 URL 前缀，否则使用当前请求的 host
        $baseUrl = config('app.url', 'http://127.0.0.1');

        // 移除尾部斜杠
        $baseUrl = rtrim($baseUrl, '/');

        return $baseUrl . $endpoint;
    }
}
