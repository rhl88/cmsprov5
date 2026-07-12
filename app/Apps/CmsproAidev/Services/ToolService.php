<?php

namespace App\Apps\CmsproAidev\Services;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;

/**
 * AI 工具服务 - 提供 OpenAI function calling 协议的工具定义与执行
 */
class ToolService
{
    /**
     * 允许执行的 Artisan 命令白名单
     */
    private const COMMAND_WHITELIST = [
        // 迁移相关
        'migrate', 'migrate:status', 'migrate:rollback',
        // 缓存与清理
        'cache:clear', 'config:clear', 'view:clear', 'route:clear', 'optimize',
        // 路由与存储
        'route:list', 'storage:link',
        // 测试
        'test',
        // 数据库查看
        'db:show', 'db:table',
        // 代码生成（仅限测试和迁移，不包含 model/controller 以遵守应用模块化架构）
        'make:test', 'make:migration',
    ];

    /**
     * 获取工具定义（OpenAI function calling 格式）
     */
    public function getToolDefinitions(): array
    {
        return [
            [
                'type' => 'function',
                'function' => [
                    'name' => 'file_search',
                    'description' => '在项目目录中搜索文件名，返回匹配的文件列表',
                    'parameters' => [
                        'type' => 'object',
                        'properties' => [
                            'keyword' => [
                                'type' => 'string',
                                'description' => '搜索关键词，用于模糊匹配文件名',
                            ],
                        ],
                        'required' => ['keyword'],
                    ],
                ],
            ],
            [
                'type' => 'function',
                'function' => [
                    'name' => 'file_read',
                    'description' => '读取项目中指定文件的完整内容',
                    'parameters' => [
                        'type' => 'object',
                        'properties' => [
                            'path' => [
                                'type' => 'string',
                                'description' => '相对于项目根目录的文件路径',
                            ],
                        ],
                        'required' => ['path'],
                    ],
                ],
            ],
            [
                'type' => 'function',
                'function' => [
                    'name' => 'file_write',
                    'description' => '创建或覆盖项目中的文件（仅限 app/Apps/ 目录），写入前自动备份已有文件',
                    'parameters' => [
                        'type' => 'object',
                        'properties' => [
                            'path' => [
                                'type' => 'string',
                                'description' => '相对于项目根目录的文件路径',
                            ],
                            'content' => [
                                'type' => 'string',
                                'description' => '要写入的文件内容',
                            ],
                        ],
                        'required' => ['path', 'content'],
                    ],
                ],
            ],
            [
                'type' => 'function',
                'function' => [
                    'name' => 'code_search',
                    'description' => '在项目文件中搜索包含指定文本的内容，返回匹配的文件、行号和行内容',
                    'parameters' => [
                        'type' => 'object',
                        'properties' => [
                            'query' => [
                                'type' => 'string',
                                'description' => '要搜索的文本内容',
                            ],
                            'file_pattern' => [
                                'type' => 'string',
                                'description' => '文件名过滤模式，如 *.php（可选，默认搜索所有文件）',
                            ],
                        ],
                        'required' => ['query'],
                    ],
                ],
            ],
            [
                'type' => 'function',
                'function' => [
                    'name' => 'run_command',
                    'description' => '执行白名单内的 Artisan 命令，支持附带参数（如 test --filter=TestName）。白名单：migrate, migrate:status, migrate:rollback, cache:clear, config:clear, view:clear, route:clear, optimize, route:list, storage:link, test, db:show, db:table, make:test, make:migration',
                    'parameters' => [
                        'type' => 'object',
                        'properties' => [
                            'command' => [
                                'type' => 'string',
                                'description' => '要执行的 Artisan 命令名称',
                            ],
                        ],
                        'required' => ['command'],
                    ],
                ],
            ],
            [
                'type' => 'function',
                'function' => [
                    'name' => 'list_directory',
                    'description' => '列出指定目录下的文件和子目录（仅一级）',
                    'parameters' => [
                        'type' => 'object',
                        'properties' => [
                            'path' => [
                                'type' => 'string',
                                'description' => '相对于项目根目录的路径（可选，默认为项目根目录）',
                            ],
                        ],
                        'required' => [],
                    ],
                ],
            ],
        ];
    }

    /**
     * 执行工具调用
     */
    public function executeTool(string $toolName, array $arguments, int $projectId): array
    {
        try {
            $rootPath = $this->resolveProjectPath($projectId);
            if (!$rootPath && $toolName !== 'run_command') {
                return ['success' => false, 'error' => '项目路径未找到'];
            }

            return match ($toolName) {
                'file_search' => $this->executeFileSearch($rootPath, $arguments),
                'file_read' => $this->executeFileRead($rootPath, $arguments),
                'file_write' => $this->executeFileWrite($rootPath, $arguments),
                'code_search' => $this->executeCodeSearch($rootPath, $arguments),
                'run_command' => $this->executeRunCommand($arguments),
                'list_directory' => $this->executeListDirectory($rootPath, $arguments),
                default => ['success' => false, 'error' => "未知工具：{$toolName}"],
            };
        } catch (\Throwable $e) {
            Log::error('工具执行失败', ['tool' => $toolName, 'error' => $e->getMessage()]);
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * 搜索文件名
     */
    private function executeFileSearch(string $rootPath, array $arguments): array
    {
        $keyword = $arguments['keyword'] ?? '';
        if (empty($keyword)) {
            return ['success' => false, 'error' => '搜索关键词不能为空'];
        }

        $results = [];
        $limit = 20;
        $keywordLower = strtolower($keyword);
        $this->searchFilesRecursive($rootPath, $keywordLower, $results, '', $limit);

        return ['success' => true, 'results' => $results, 'count' => count($results)];
    }

    /**
     * 递归搜索文件
     */
    private function searchFilesRecursive(string $dir, string $keyword, array &$results, string $relativePath, int $limit): void
    {
        if (count($results) >= $limit) {
            return;
        }

        $items = scandir($dir);
        foreach ($items as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }

            $fullPath = $dir . DIRECTORY_SEPARATOR . $item;
            $relPath = $relativePath === '' ? $item : $relativePath . '/' . $item;

            if (is_dir($fullPath)) {
                $this->searchFilesRecursive($fullPath, $keyword, $results, $relPath, $limit);
            } else {
                if (stripos($item, $keyword) !== false) {
                    $results[] = [
                        'path' => $relPath,
                        'name' => $item,
                        'is_dir' => false,
                    ];
                    if (count($results) >= $limit) {
                        return;
                    }
                }
            }
        }
    }

    /**
     * 读取文件内容
     */
    private function executeFileRead(string $rootPath, array $arguments): array
    {
        $path = $arguments['path'] ?? '';
        if (empty($path)) {
            return ['success' => false, 'error' => '文件路径不能为空'];
        }

        $fullPath = $this->resolveSecurePath($rootPath, $path);
        if ($fullPath === null || !file_exists($fullPath) || !is_file($fullPath)) {
            return ['success' => false, 'error' => '文件不存在或路径非法'];
        }

        $fileSize = filesize($fullPath);
        if ($fileSize > 1048576) {
            return ['success' => false, 'error' => '文件超过1MB，无法读取'];
        }

        $content = file_get_contents($fullPath);

        return [
            'success' => true,
            'path' => $path,
            'content' => $content,
            'size' => $fileSize,
        ];
    }

    /**
     * 写入文件（仅限 app/Apps/ 目录）
     */
    private function executeFileWrite(string $rootPath, array $arguments): array
    {
        $path = $arguments['path'] ?? '';

        if (empty($path)) {
            return ['success' => false, 'error' => '文件路径不能为空'];
        }
        if (!array_key_exists('content', $arguments)) {
            return ['success' => false, 'error' => '文件内容不能为空'];
        }
        $content = $arguments['content'];

        // 校验路径必须在 app/Apps/ 目录下
        $appsRoot = realpath(base_path('app/Apps'));
        if ($appsRoot === false) {
            return ['success' => false, 'error' => 'app/Apps/ 目录不存在'];
        }

        $fullPath = $this->resolveSecurePath($rootPath, $path);
        if ($fullPath === null) {
            return ['success' => false, 'error' => '非法文件路径'];
        }

        // 二次校验：写入路径必须在 app/Apps/ 下
        $normalizedFull = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $fullPath);
        $normalizedApps = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $appsRoot);
        if (!str_starts_with($normalizedFull, $normalizedApps)) {
            return ['success' => false, 'error' => '只能写入 app/Apps/ 目录下的文件'];
        }

        // 备份已有文件
        $backup = null;
        if (file_exists($fullPath)) {
            $backupDir = storage_path('aidev_backups/' . date('Ymd_His'));
            if (!is_dir($backupDir)) {
                mkdir($backupDir, 0755, true);
            }
            $backupPath = $backupDir . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], '_', $path) . '.bak';
            copy($fullPath, $backupPath);
            $backup = $backupPath;
        }

        // 创建不存在的目录
        $dir = dirname($fullPath);
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        file_put_contents($fullPath, $content);

        return [
            'success' => true,
            'path' => $path,
            'size' => strlen($content),
            'backup' => $backup,
        ];
    }

    /**
     * 在文件内容中搜索指定文本
     */
    private function executeCodeSearch(string $rootPath, array $arguments): array
    {
        $query = $arguments['query'] ?? '';
        $filePattern = $arguments['file_pattern'] ?? '';

        if (empty($query)) {
            return ['success' => false, 'error' => '搜索内容不能为空'];
        }

        $results = [];
        $limit = 30;
        $excludeDirs = ['.git', 'vendor', 'node_modules'];

        $this->searchCodeRecursive($rootPath, $query, $filePattern, $excludeDirs, $results, '', $limit);

        return ['success' => true, 'results' => $results, 'count' => count($results)];
    }

    /**
     * 递归搜索代码内容
     */
    private function searchCodeRecursive(
        string $dir,
        string $query,
        string $filePattern,
        array $excludeDirs,
        array &$results,
        string $relativePath,
        int $limit
    ): void {
        if (count($results) >= $limit) {
            return;
        }

        $items = scandir($dir);
        foreach ($items as $item) {
            if (count($results) >= $limit) {
                return;
            }
            if ($item === '.' || $item === '..') {
                continue;
            }

            $fullPath = $dir . DIRECTORY_SEPARATOR . $item;
            $relPath = $relativePath === '' ? $item : $relativePath . '/' . $item;

            if (is_dir($fullPath)) {
                if (in_array($item, $excludeDirs)) {
                    continue;
                }
                $this->searchCodeRecursive($fullPath, $query, $filePattern, $excludeDirs, $results, $relPath, $limit);
                continue;
            }

            // 文件名过滤
            if (!empty($filePattern) && !fnmatch($filePattern, $item)) {
                continue;
            }

            // 跳过1MB以上文件
            if (filesize($fullPath) > 1048576) {
                continue;
            }

            // 搜索文件内容
            $content = file_get_contents($fullPath);
            $lines = explode("\n", $content);
            foreach ($lines as $lineNum => $line) {
                if (count($results) >= $limit) {
                    return;
                }
                if (strpos($line, $query) !== false) {
                    $results[] = [
                        'path' => $relPath,
                        'line_number' => $lineNum + 1,
                        'line_content' => trim($line),
                    ];
                }
            }
        }
    }

    /**
     * 执行 Artisan 命令（白名单机制）
     */
    private function executeRunCommand(array $arguments): array
    {
        $command = trim($arguments['command'] ?? '');
        if (empty($command)) {
            return ['success' => false, 'error' => '命令不能为空'];
        }

        // 去除 "php artisan " 前缀
        $command = preg_replace('/^php\s+artisan\s+/i', '', $command);

        // 解析命令名
        $parts = preg_split('/\s+/', $command);
        $commandName = $parts[0] ?? '';

        // 白名单校验
        if (!in_array($commandName, self::COMMAND_WHITELIST, true)) {
            return ['success' => false, 'error' => '命令不在白名单内，禁止执行：' . $commandName];
        }

        // 解析参数
        $params = array_slice($parts, 1);
        $parameters = [];
        $options = [];
        foreach ($params as $arg) {
            if (str_starts_with($arg, '--')) {
                if (str_contains($arg, '=')) {
                    [$key, $value] = explode('=', $arg, 2);
                    $options[$key] = $value;
                } else {
                    $options[$arg] = true;
                }
            } else {
                $parameters[] = $arg;
            }
        }
        $finalParams = array_merge($parameters, $options);

        try {
            $exitCode = Artisan::call($commandName, $finalParams);
            $output = Artisan::output();

            return [
                'success' => true,
                'command' => $commandName,
                'output' => $output,
                'exit_code' => $exitCode,
            ];
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => '命令执行失败：' . $e->getMessage()];
        }
    }

    /**
     * 列出目录下的文件和子目录（一级）
     */
    private function executeListDirectory(string $rootPath, array $arguments): array
    {
        $relativePath = $arguments['path'] ?? '';
        $targetPath = $relativePath === '' ? $rootPath : $this->resolveSecurePath($rootPath, $relativePath);

        if ($targetPath === null || !is_dir($targetPath)) {
            return ['success' => false, 'error' => '目录不存在或路径非法'];
        }

        $results = [];
        $items = scandir($targetPath);

        foreach ($items as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }

            $fullPath = $targetPath . DIRECTORY_SEPARATOR . $item;
            $itemRelPath = $relativePath === '' ? $item : $relativePath . '/' . $item;

            $results[] = [
                'name' => $item,
                'path' => $itemRelPath,
                'is_dir' => is_dir($fullPath),
                'size' => is_file($fullPath) ? filesize($fullPath) : null,
            ];
        }

        return ['success' => true, 'results' => $results, 'count' => count($results)];
    }

    /**
     * 解析项目根路径
     */
    private function resolveProjectPath(int $projectId): ?string
    {
        $projectService = app(ProjectService::class);
        return $projectService->getAppRootPath($projectId);
    }

    /**
     * 路径安全校验：防止路径穿越，确保路径在项目根目录内
     */
    private function resolveSecurePath(string $rootPath, string $relativePath): ?string
    {
        // 禁止路径穿越
        if (str_contains($relativePath, '..')) {
            return null;
        }

        // 路径以 app/Apps/ 开头时，视为相对于 Laravel 项目根目录
        $normalizedRelative = str_replace('\\', '/', ltrim($relativePath, '/\\'));
        if (str_starts_with($normalizedRelative, 'app/Apps/')) {
            $rootPath = base_path();
        }

        $fullPath = rtrim($rootPath, '/\\') . DIRECTORY_SEPARATOR . ltrim($relativePath, '/\\');
        $realRoot = realpath($rootPath);

        // 文件已存在时直接校验 realpath
        if (file_exists($fullPath)) {
            $realFull = realpath($fullPath);
            if ($realRoot === false || $realFull === false) {
                return null;
            }
            if (!str_starts_with($realFull, $realRoot)) {
                return null;
            }
            return $realFull;
        }

        // 文件不存在时校验目录
        $dir = dirname($fullPath);
        if (is_dir($dir)) {
            $realDir = realpath($dir);
            if ($realRoot === false || $realDir === false) {
                return null;
            }
            if (!str_starts_with($realDir, $realRoot)) {
                return null;
            }
        } else {
            // 目录也不存在，做字符串前缀校验
            $normalizedDir = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $dir);
            $normalizedRoot = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $realRoot ?: $rootPath);
            if (!str_starts_with($normalizedDir, $normalizedRoot)) {
                return null;
            }
        }

        return $fullPath;
    }
}
