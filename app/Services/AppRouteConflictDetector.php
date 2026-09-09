<?php

namespace App\Services;

use App\Enums\AppStatus;
use App\Http\Responses\ApiResponse;
use App\Models\AppModel;
use App\Models\ConfigItem;

/**
 * 应用前台路由冲突检测器
 *
 * manifest 中的 home_routes 是应用空间内的相对路由清单，实际是否与主站路径
 * 冲突取决于应用配置的访问模式（access_mode）：
 * - root：路由注册在站点根路径下，绝对 URI 即 home_routes 的键
 * - path：路由注册在 /{access_path} 前缀下，绝对 URI = 前缀 + 相对路由
 * - domain：路由注册在绑定子域名下，与主站路径空间隔离，仅与其他 domain
 *   应用的绑定域名比对
 */
class AppRouteConflictDetector
{
    /**
     * 检测待安装/启用应用的 home_routes 与所有已启用应用的实际路由占用是否冲突
     *
     * @param  string  $incomingAppId  待检测应用 ID
     * @param  array  $incomingManifest  待检测应用 manifest
     * @param  string  $tail  冲突提示尾句（如「请先禁用冲突应用后再启用本应用。」）
     * @return array|null 无冲突返回 null；有冲突返回 ApiResponse 错误结构（code 50019）
     */
    public function detect(string $incomingAppId, array $incomingManifest, string $tail): ?array
    {
        $incomingRoutes = $incomingManifest['home_routes'] ?? [];
        if (empty($incomingRoutes) || ! is_array($incomingRoutes)) {
            return null;
        }

        $conflicts = [];

        // 仅检查已启用的应用（禁用/未启用的应用路由不会注册，不构成实际冲突）
        $enabledApps = AppModel::where('status', AppStatus::ENABLED)
            ->where('app_id', '!=', $incomingAppId)
            ->get();

        $incoming = $this->resolveOccupancy($incomingAppId, $incomingManifest, $incomingRoutes);

        foreach ($enabledApps as $otherApp) {
            $otherManifest = $otherApp->manifest ?? [];
            $otherRoutes = $otherManifest['home_routes'] ?? [];
            if (empty($otherRoutes) || ! is_array($otherRoutes)) {
                continue;
            }

            $other = $this->resolveOccupancy($otherApp->app_id, $otherManifest, $otherRoutes);

            $incomingName = $incomingManifest['name'] ?? $incomingAppId;
            $otherName = $otherManifest['name'] ?? $otherApp->app_id;

            // 任一方为子域名模式时，与路径空间相互隔离：仅当双方均为 domain 时按绑定域名比对
            if ($incoming['mode'] === 'domain' || $other['mode'] === 'domain') {
                if ($incoming['mode'] === 'domain' && $other['mode'] === 'domain') {
                    foreach (array_intersect($incoming['domains'], $other['domains']) as $domain) {
                        $conflicts[] = [
                            'path' => $domain,
                            'current_app' => $otherName,
                            'current_title' => $otherRoutes['/'] ?? '域名绑定',
                            'incoming_app' => $incomingName,
                            'incoming_title' => $incomingRoutes['/'] ?? '域名绑定',
                        ];
                    }
                }
                continue;
            }

            // 路径空间：按映射后的绝对 URI 集合求交集
            foreach (array_intersect_key($incoming['uris'], $other['uris']) as $uri => $title) {
                $conflicts[] = [
                    'path' => $uri,
                    'current_app' => $otherName,
                    'current_title' => $other['uris'][$uri],
                    'incoming_app' => $incomingName,
                    'incoming_title' => $title,
                ];
            }
        }

        if (empty($conflicts)) {
            return null;
        }

        // 构建冲突提示信息
        $lines = [];
        foreach ($conflicts as $i => $c) {
            $lines[] = ($i + 1) . ". 路由 {$c['path']}：已被「{$c['current_app']}」占用（{$c['current_title']}），与「{$c['incoming_app']}」冲突（{$c['incoming_title']}）";
        }
        $message = "检测到前台路由冲突：\n" . implode("\n", $lines) . "\n" . $tail;

        return ApiResponse::error(50019, $message, ['conflicts' => $conflicts]);
    }

    /**
     * 解析应用的实际前台路由占用
     *
     * @param  string  $appId  应用 ID
     * @param  array  $manifest  应用 manifest
     * @param  array  $homeRoutes  manifest 中的 home_routes（相对路由 => 名称）
     * @return array{mode: string, domains: array<int, string>, uris: array<string, string>}
     *         mode 为 domain 时 domains 为绑定的域名列表；否则 uris 为绝对 URI => 名称映射
     */
    protected function resolveOccupancy(string $appId, array $manifest, array $homeRoutes): array
    {
        $mode = $this->getAccessConfig($appId, $manifest, 'access_mode', 'path');

        if ($mode === 'domain') {
            $domainConfig = $this->getAccessConfig($appId, $manifest, 'access_domain', '');
            $domains = array_values(array_filter(array_map('trim', explode(',', (string) $domainConfig))));

            return ['mode' => 'domain', 'domains' => $domains, 'uris' => []];
        }

        if ($mode === 'path') {
            $prefix = trim((string) $this->getAccessConfig($appId, $manifest, 'access_path', ''), '/');
            if ($prefix !== '') {
                $uris = [];
                foreach ($homeRoutes as $route => $title) {
                    $suffix = '/' . ltrim((string) $route, '/');
                    $uris['/' . $prefix . ($suffix === '/' ? '' : $suffix)] = $title;
                }

                return ['mode' => 'path', 'domains' => [], 'uris' => $uris];
            }
        }

        // root 模式（或 path 前缀为空时视同 root）
        $uris = [];
        foreach ($homeRoutes as $route => $title) {
            $uris['/' . ltrim((string) $route, '/')] = $title;
        }

        return ['mode' => 'root', 'domains' => [], 'uris' => $uris];
    }

    /**
     * 读取应用访问配置（access_mode / access_path / access_domain）
     *
     * 读取口径与运行时路由注册一致（ConfigItem 按 code 取值，不做 status 过滤），
     * 优先读数据库已保存值，回退 manifest 访问设置组的默认值。
     *
     * @param  string  $default  两处均未配置时的兜底值
     */
    protected function getAccessConfig(string $appId, array $manifest, string $key, string $default): string
    {
        $code = 'app_' . str_replace('.', '_', $appId) . '_' . $key;
        try {
            $value = ConfigItem::where('code', $code)->value('value');
            if ($value !== null && $value !== '') {
                return (string) $value;
            }
        } catch (\Throwable) {
            // 数据库不可用时回退 manifest 默认值
        }

        foreach ($manifest['config_groups'] ?? [] as $group) {
            if (($group['name'] ?? '') !== 'access_settings') {
                continue;
            }
            foreach ($group['items'] ?? [] as $item) {
                if (($item['name'] ?? '') === $key) {
                    $itemValue = (string) ($item['value'] ?? '');

                    return $itemValue !== '' ? $itemValue : $default;
                }
            }
        }

        return $default;
    }
}
