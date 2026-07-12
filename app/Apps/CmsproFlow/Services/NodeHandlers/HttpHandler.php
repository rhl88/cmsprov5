<?php

namespace App\Apps\CmsproFlow\Services\NodeHandlers;

use Illuminate\Support\Facades\Http;

/**
 * HTTP 请求节点处理器
 *
 * 发起 HTTP/HTTPS 请求，支持 GET/POST/PUT/DELETE 方法、自定义请求头与请求体。
 * 内置 SSRF 防护：禁止访问内网地址（可通过配置黑名单调整）。
 */
class HttpHandler extends AbstractNodeHandler
{
    protected string $alias = 'http';
    protected string $name = 'HTTP请求';

    /**
     * SSRF 黑名单网段（IPv4 私有地址）
     */
    protected array $ssrfBlacklist = [
        '10.0.0.0/8',
        '172.16.0.0/12',
        '192.168.0.0/16',
        '127.0.0.0/8',
        '169.254.0.0/16',
    ];

    public function execute(array $formData, array $context): array
    {
        $url = $this->getField($formData, 'url', '');
        $method = strtoupper($this->getField($formData, 'method', 'GET'));
        $headers = $this->parseHeaders($this->getField($formData, 'headers', ''));
        $body = $this->getField($formData, 'body', '');
        $timeout = (int) $this->getField($formData, 'timeout', 30);

        if (empty($url)) {
            return $this->failure('请求 URL 不能为空');
        }

        if (!$this->isUrlSafe($url)) {
            return $this->failure('请求地址不安全：禁止访问内网地址');
        }

        $allowedMethods = ['GET', 'POST', 'PUT', 'DELETE', 'PATCH', 'HEAD'];
        if (!in_array($method, $allowedMethods, true)) {
            return $this->failure('不支持的请求方法：' . $method);
        }

        try {
            $request = Http::timeout($timeout)->withHeaders($headers);

            if (in_array($method, ['POST', 'PUT', 'PATCH'], true) && !empty($body)) {
                // 尝试作为 JSON 解析
                $jsonBody = json_decode($body, true);
                if (json_last_error() === JSON_ERROR_NONE) {
                    $request = $request->withBody($body, 'application/json');
                } else {
                    $request = $request->withBody($body, 'text/plain');
                }
            }

            $response = $request->{strtolower($method)}($url);

            $result = [
                'status' => $response->status(),
                'headers' => $response->headers(),
                'body' => $response->body(),
            ];

            $message = "HTTP {$response->status()} - " . ($response->successful() ? '成功' : '失败');
            return $response->successful()
                ? $this->success($message, $result)
                : $this->failure($message, $result);
        } catch (\Throwable $e) {
            $this->log('error', 'HTTP 请求异常', ['url' => $url, 'error' => $e->getMessage()]);
            return $this->failure('HTTP 请求异常：' . $e->getMessage());
        }
    }

    /**
     * 解析请求头文本（每行一个 "Key: Value"）
     */
    protected function parseHeaders(string $text): array
    {
        $headers = [];
        $text = trim($text);
        if (empty($text)) {
            return $headers;
        }

        $lines = explode("\n", str_replace("\r\n", "\n", $text));
        foreach ($lines as $line) {
            $line = trim($line);
            if (empty($line) || strpos($line, ':') === false) {
                continue;
            }
            [$key, $value] = explode(':', $line, 2);
            $headers[trim($key)] = trim($value);
        }

        return $headers;
    }

    /**
     * SSRF 防护：检查 URL 是否安全
     */
    protected function isUrlSafe(string $url): bool
    {
        $parsed = parse_url($url);
        if (empty($parsed['host'])) {
            return false;
        }

        $host = $parsed['host'];
        $ip = gethostbyname($host);

        // gethostbyname 解析失败时返回原始字符串
        if ($ip === $host && !filter_var($host, FILTER_VALIDATE_IP)) {
            return false;
        }

        // 解析后的 IP 校验
        if (!filter_var($ip, FILTER_VALIDATE_IP)) {
            return false;
        }

        // 检查是否在黑名单网段
        foreach ($this->ssrfBlacklist as $cidr) {
            if ($this->ipInCidr($ip, $cidr)) {
                return false;
            }
        }

        return true;
    }

    /**
     * 检查 IP 是否在 CIDR 网段内
     */
    protected function ipInCidr(string $ip, string $cidr): bool
    {
        [$subnet, $mask] = explode('/', $cidr);
        $ipLong = ip2long($ip);
        $subnetLong = ip2long($subnet);
        $maskLong = -1 << (32 - (int) $mask);

        return ($ipLong & $maskLong) === ($subnetLong & $maskLong);
    }
}
