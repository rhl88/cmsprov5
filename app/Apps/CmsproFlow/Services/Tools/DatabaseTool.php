<?php

namespace App\Apps\CmsproFlow\Services\Tools;

use App\Apps\CmsproFlow\Services\NodeHandlers\DatabaseHandler;

/**
 * 数据库查询工具
 *
 * 让 LLM 能执行只读 SQL 查询获取系统数据。
 * 复用 DatabaseHandler，仅允许 SELECT，含危险关键词黑名单防护。
 */
class DatabaseTool extends AbstractTool
{
    protected string $name = 'database_query';
    protected string $description = '执行只读 SQL 查询（仅支持 SELECT）获取数据库数据。禁止增删改与 DDL 操作。';

    public function __construct()
    {
        parent::__construct(new DatabaseHandler());
    }

    public function getParameters(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'sql' => [
                    'type' => 'string',
                    'description' => '要执行的 SELECT 查询语句',
                ],
            ],
            'required' => ['sql'],
        ];
    }

    protected function mapArgumentsToFormData(array $arguments): array
    {
        return [
            'connection' => $arguments['connection'] ?? '默认',
            'sql' => $arguments['sql'] ?? '',
        ];
    }
}
