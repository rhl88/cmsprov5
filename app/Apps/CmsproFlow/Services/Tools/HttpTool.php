<?php

namespace App\Apps\CmsproFlow\Services\Tools;

use App\Apps\CmsproFlow\Services\NodeHandlers\HttpHandler;

/**
 * HTTP 请求工具
 *
 * 让 LLM 能发起 HTTP/HTTPS 请求获取网页或接口数据。
 * 复用 HttpHandler，含内网 SSRF 防护。
 */
class HttpTool extends AbstractTool
{
    protected string $name = 'http_request';
    protected string $description = '发起 HTTP/HTTPS 请求，获取网页或调用外部 API 接口。禁止访问内网地址。';

    public function __construct()
    {
        parent::__construct(new HttpHandler());
    }

    public function getParameters(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'url' => [
                    'type' => 'string',
                    'description' => '请求的完整 URL（http:// 或 https:// 开头）',
                ],
                'method' => [
                    'type' => 'string',
                    'enum' => ['GET', 'POST', 'PUT', 'DELETE', 'PATCH', 'HEAD'],
                    'description' => '请求方法，默认 GET',
                ],
                'headers' => [
                    'type' => 'string',
                    'description' => '请求头，每行一个 "Key: Value"，可选',
                ],
                'body' => [
                    'type' => 'string',
                    'description' => '请求体（POST/PUT/PATCH 时使用），可为 JSON 字符串，可选',
                ],
            ],
            'required' => ['url'],
        ];
    }

    protected function mapArgumentsToFormData(array $arguments): array
    {
        return [
            'url' => $arguments['url'] ?? '',
            'method' => $arguments['method'] ?? 'GET',
            'headers' => $arguments['headers'] ?? '',
            'body' => $arguments['body'] ?? '',
        ];
    }
}
