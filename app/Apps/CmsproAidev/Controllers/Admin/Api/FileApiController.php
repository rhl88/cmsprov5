<?php

namespace App\Apps\CmsproAidev\Controllers\Admin\Api;

use App\Apps\CmsproAidev\Services\ProjectService;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

/**
 * 文件管理 API 控制器
 * 负责项目文件树的读取、保存、安全路径校验
 */
class FileApiController extends Controller
{
    public function __construct(
        protected ProjectService $projectService
    ) {}

    /**
     * 获取项目应用的文件树
     */
    public function fileTree(Request $request): array
    {
        $request->validate([
            'project_id' => 'required|integer|exists:app_cmspro_aidev_projects,id',
        ]);

        $projectId = $request->input('project_id');
        $rootPath = $this->projectService->getAppRootPath($projectId);

        if (!$rootPath) {
            return ApiResponse::error(400, '项目应用目录不存在');
        }

        $tree = $this->scanDirectory($rootPath, '');

        return ApiResponse::success($tree);
    }

    /**
     * 读取项目应用中的文件内容
     */
    public function fileRead(Request $request): array
    {
        $request->validate([
            'project_id' => 'required|integer|exists:app_cmspro_aidev_projects,id',
            'path' => 'required|string|max:500',
        ]);

        $projectId = $request->input('project_id');
        $relativePath = $request->input('path');
        $fullPath = $this->resolveSecurePath($projectId, $relativePath);

        if ($fullPath === null) {
            return ApiResponse::error(400, '非法文件路径');
        }

        if (!file_exists($fullPath) || !is_file($fullPath)) {
            return ApiResponse::error(400, '文件不存在');
        }

        $content = file_get_contents($fullPath);

        return ApiResponse::success([
            'path' => $relativePath,
            'content' => $content,
            'size' => filesize($fullPath),
        ]);
    }

    /**
     * 保存项目应用中的文件
     */
    public function fileSave(Request $request): array
    {
        $request->validate([
            'project_id' => 'required|integer|exists:app_cmspro_aidev_projects,id',
            'path' => 'required|string|max:500',
            'content' => 'required|string',
        ]);

        $projectId = $request->input('project_id');
        $relativePath = $request->input('path');
        $content = $request->input('content');
        $fullPath = $this->resolveSecurePath($projectId, $relativePath);

        if ($fullPath === null) {
            return ApiResponse::error(400, '非法文件路径');
        }

        // 备份已有文件
        if (file_exists($fullPath)) {
            $backupDir = storage_path('aidev_backups/' . date('Ymd_His'));
            if (!is_dir($backupDir)) {
                mkdir($backupDir, 0755, true);
            }
            $backupPath = $backupDir . '/' . str_replace(['/', '\\'], '_', $relativePath);
            copy($fullPath, $backupPath);
        }

        // 确保目录存在
        $dir = dirname($fullPath);
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        file_put_contents($fullPath, $content);

        return ApiResponse::success([
            'path' => $relativePath,
            'message' => '保存成功',
        ]);
    }

    /**
     * 安全校验：解析并验证文件路径在允许范围内
     */
    private function resolveSecurePath(int $projectId, string $relativePath): ?string
    {
        // 禁止路径穿越
        if (str_contains($relativePath, '..') || str_starts_with($relativePath, '/')) {
            return null;
        }

        $rootPath = $this->projectService->getAppRootPath($projectId);
        if (!$rootPath) {
            return null;
        }

        $fullPath = $rootPath . '/' . $relativePath;
        $appsRoot = realpath(base_path('app/Apps'));

        // 文件已存在：验证 realpath 在允许范围内
        if (file_exists($fullPath)) {
            $realPath = realpath($fullPath);
            if (!$realPath || !str_starts_with($realPath, $appsRoot)) {
                return null;
            }
            return $realPath;
        }

        // 文件不存在：验证目录在允许范围内
        $dir = dirname($fullPath);
        if (is_dir($dir)) {
            $realDir = realpath($dir);
            if (!$realDir || !str_starts_with($realDir, $appsRoot)) {
                return null;
            }
        } else {
            // 目录也不存在：字符串前缀校验
            $normalizedDir = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $dir);
            $normalizedApps = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $appsRoot);
            if (!str_starts_with($normalizedDir, $normalizedApps)) {
                return null;
            }
        }

        return $fullPath;
    }

    /**
     * 递归扫描目录，构建文件树
     */
    private function scanDirectory(string $dirPath, string $relativePath): array
    {
        $excludeDirs = ['.git', 'node_modules', '__pycache__', '.idea', '.vscode'];
        $excludeFiles = ['.gitkeep', '.DS_Store', 'Thumbs.db'];
        $result = [];

        $items = scandir($dirPath);

        foreach ($items as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }

            $fullPath = $dirPath . '/' . $item;
            $itemRelativePath = ($relativePath !== '' ? $relativePath . '/' : '') . $item;

            if (is_dir($fullPath)) {
                if (in_array($item, $excludeDirs)) {
                    continue;
                }
                $children = $this->scanDirectory($fullPath, $itemRelativePath);
                $result[] = [
                    'type' => 'directory',
                    'name' => $item,
                    'path' => $itemRelativePath,
                    'children' => $children,
                ];
            } else {
                if (in_array($item, $excludeFiles)) {
                    continue;
                }
                $result[] = [
                    'type' => 'file',
                    'name' => $item,
                    'path' => $itemRelativePath,
                    'size' => filesize($fullPath),
                ];
            }
        }

        // 排序：目录在前，文件在后；同类型按名称排序
        usort($result, function ($a, $b) {
            if ($a['type'] !== $b['type']) {
                return $a['type'] === 'directory' ? -1 : 1;
            }
            return strcasecmp($a['name'], $b['name']);
        });

        return $result;
    }
}
