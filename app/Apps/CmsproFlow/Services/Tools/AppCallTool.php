<?php

namespace App\Apps\CmsproFlow\Services\Tools;

use App\Apps\CmsproFlow\Services\NodeHandlers\AppCallHandler;

/**
 * 应用调用工具
 *
 * 让 LLM 能调用 CmsPro 平台上其他已安装应用的 API 接口，
 * 实现智能体与平台所有应用间的互通。
 * 复用 AppCallHandler，含应用启用校验。
 */
class AppCallTool extends AbstractTool
{
    protected string $name = 'app_call';
    protected string $description = '调用 CmsPro 平台上其他已安装应用的 API 接口，用于读取或操作平台内的应用数据。';

    public function __construct()
    {
        parent::__construct(new AppCallHandler());
    }

    public function getParameters(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'app_id' => [
                    'type' => 'string',
                    'description' => '目标应用 ID（如 cmspro.taskmgr）',
                ],
                'api_endpoint' => [
                    'type' => 'string',
                    'description' => '目标 API 端点路径（如 /admin/cmspro/taskmgr/api/tasks）',
                ],
                'method' => [
                    'type' => 'string',
                    'enum' => ['GET', 'POST', 'PUT', 'DELETE', 'PATCH'],
                    'description' => '请求方法，默认 GET',
                ],
                'params' => [
                    'type' => 'string',
                    'description' => '请求参数（JSON 字符串），可选',
                ],
            ],
            'required' => ['app_id', 'api_endpoint'],
        ];
    }

    protected function mapArgumentsToFormData(array $arguments): array
    {
        return [
            'app_id' => $arguments['app_id'] ?? '',
            'api_endpoint' => $arguments['api_endpoint'] ?? '',
            'method' => $arguments['method'] ?? 'GET',
            'params' => $arguments['params'] ?? '',
        ];
    }
}
