<?php

namespace App\Apps\CmsproFlow\Services\NodeHandlers;

use Illuminate\Support\Facades\Http;

/**
 * API 接口节点处理器
 *
 * 调用外部 API 接口，支持 JSON 参数传递。
 * 与 HttpHandler 的区别：本处理器面向业务接口调用，自动处理 JSON 编解码，
 * 参数以 JSON 对象传递而非原始请求体。
 */
class ApiHandler extends AbstractNodeHandler
{
    protected string $alias = 'api_interface';
    protected string $name = 'API接口';

    public function execute(array $formData, array $context): array
    {
        $url = $this->getField($formData, 'url', '');
        $method = strtoupper($this->getField($formData, 'method', 'GET'));
        $params = $this->getField($formData, 'params', '');
        $timeout = (int) $this->getField($formData, 'timeout', 30);

        if (empty($url)) {
            return $this->failure('接口地址不能为空');
        }

        // 解析参数 JSON
        $parsedParams = [];
        if (!empty($params)) {
            $parsedParams = json_decode($params, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                return $this->failure('参数 JSON 格式错误：' . json_last_error_msg());
            }
        }

        $allowedMethods = ['GET', 'POST', 'PUT', 'DELETE', 'PATCH'];
        if (!in_array($method, $allowedMethods, true)) {
            return $this->failure('不支持的请求方法：' . $method);
        }

        try {
            $request = Http::timeout($timeout)->acceptJson();

            if ($method === 'GET') {
                $response = $request->get($url, $parsedParams);
            } else {
                $response = $request->{strtolower($method)}($url, $parsedParams);
            }

            $body = $response->body();
            $jsonBody = json_decode($body, true);

            $result = [
                'status' => $response->status(),
                'body' => $jsonBody !== null ? $jsonBody : $body,
                'is_json' => $jsonBody !== null,
            ];

            $message = "API 调用 HTTP {$response->status()} - " . ($response->successful() ? '成功' : '失败');
            return $response->successful()
                ? $this->success($message, $result)
                : $this->failure($message, $result);
        } catch (\Throwable $e) {
            $this->log('error', 'API 调用异常', ['url' => $url, 'error' => $e->getMessage()]);
            return $this->failure('API 调用异常：' . $e->getMessage());
        }
    }
}
