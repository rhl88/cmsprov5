<?php

namespace App\Apps\CmsproFlow\Services;

use App\Models\AppModel;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\File;

/**
 * 应用扫描服务
 *
 * 扫描已安装应用的 API 端点，用于设计器中 app_call 节点配置。
 * 通过读取 Laravel 路由表和应用 manifest 获取端点信息。
 */
class AppScannerService
{
    /**
     * 扫描所有已启用应用的 API 端点
     *
     * @return array 应用列表，每个应用含 apis 字段
     */
    public function scanAllApps(): array
    {
        $apps = AppModel::where('status', 1)->get();
        $result = [];

        foreach ($apps as $app) {
            $appId = $app->app_id;
            // 排除自身
            if ($appId === 'cmspro.flow') {
                continue;
            }

            $apis = $this->scanAppApis($appId);
            if (empty($apis)) {
                continue;
            }

            $result[] = [
                'app_id' => $appId,
                'name' => $app->name,
                'icon' => $app->icon,
                'apis' => $apis,
            ];
        }

        return $result;
    }

    /**
     * 扫描指定应用的 API 端点
     *
     * 从 Laravel 路由表中过滤属于该应用的路由。
     * 应用路由前缀格式通常为 admin/cmspro/{name} 或 user/api/cmspro/{name}。
     *
     * @param string $appId 应用ID（如 cmspro.taskmgr）
     * @return array API 端点列表
     */
    public function scanAppApis(string $appId): array
    {
        $appName = $this->extractAppName($appId);
        if (empty($appName)) {
            return [];
        }

        $routes = Route::getRoutes();
        $apis = [];
        $seen = [];

        foreach ($routes as $route) {
            $uri = $route->uri();
            $methods = $route->methods();

            // 跳过 HEAD 方法
            $methods = array_diff($methods, ['HEAD']);

            // 匹配应用路由前缀：cmspro/{appName}/
            if (preg_match('#(admin|user)/cmspro/' . preg_quote($appName, '#') . '/#', $uri)) {
                $key = implode('|', $methods) . ' ' . $uri;
                if (isset($seen[$key])) {
                    continue;
                }
                $seen[$key] = true;

                // 过滤掉视图路由（GET 且不含 /api/），只保留 API 端点
                $isApi = strpos($uri, '/api/') !== false;
                if (!$isApi && count($methods) === 1 && in_array('GET', $methods)) {
                    // 跳过纯页面路由，但保留含参数的 API 路由
                    continue;
                }

                $apis[] = [
                    'method' => implode('|', $methods),
                    'uri' => '/' . $uri,
                    'name' => $route->getName() ?: '',
                    'description' => $this->guessApiDescription($uri, $methods),
                ];
            }
        }

        return $apis;
    }

    /**
     * 从 app_id 提取应用名
     *
     * cmspro.taskmgr → taskmgr
     * cmspro.flow → flow
     *
     * @param string $appId
     * @return string
     */
    protected function extractAppName(string $appId): string
    {
        $parts = explode('.', $appId);
        return $parts[1] ?? '';
    }

    /**
     * 根据 URI 和方法猜测 API 描述
     *
     * @param string $uri
     * @param array $methods
     * @return string
     */
    protected function guessApiDescription(string $uri, array $methods): string
    {
        $method = implode('|', $methods);

        // 从 URI 最后一段猜测功能
        $segments = explode('/', $uri);
        $last = end($segments);

        if (strpos($uri, '/list') !== false || ($method === 'GET' && empty($last))) {
            return '列表查询';
        }
        if (strpos($uri, '/save') !== false || in_array('POST', $methods)) {
            return '保存/创建';
        }
        if (strpos($uri, '/delete') !== false || in_array('DELETE', $methods)) {
            return '删除';
        }
        if (strpos($uri, '/toggle') !== false) {
            return '切换状态';
        }
        if (strpos($uri, '/execute') !== false) {
            return '执行';
        }

        return $method . ' ' . $uri;
    }

    /**
     * 读取应用的 manifest.json
     *
     * @param string $appId
     * @return array|null
     */
    public function readManifest(string $appId): ?array
    {
        $appName = $this->extractAppName($appId);
        if (empty($appName)) {
            return null;
        }

        // 查找应用目录（Cmspro 前缀 + 首字母大写）
        $appDir = app_path('Apps/Cmspro' . ucfirst($appName));
        if (!is_dir($appDir)) {
            // 尝试其他命名方式
            $appsPath = app_path('Apps');
            $dirs = File::directories($appsPath);
            foreach ($dirs as $dir) {
                $manifestPath = $dir . '/manifest.json';
                if (file_exists($manifestPath)) {
                    $manifest = json_decode(file_get_contents($manifestPath), true);
                    if (($manifest['id'] ?? '') === $appId) {
                        return $manifest;
                    }
                }
            }
            return null;
        }

        $manifestPath = $appDir . '/manifest.json';
        if (!file_exists($manifestPath)) {
            return null;
        }

        return json_decode(file_get_contents($manifestPath), true);
    }
}
