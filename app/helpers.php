<?php

use Illuminate\Support\Facades\Cache;

if (!function_exists('main_url')) {
    /**
     * 生成主站URL
     *
     * 当当前请求在绑定子域名上时（如 bbs.cmspro.com），
     * 生成指向主站域名的绝对URL（用于跨应用跳转，如用户中心、签到等）。
     * 否则返回相对路径。
     *
     * @param string $path 相对路径（如 'user'、'api/user/cmspro/signin/status'）
     * @return string 绝对URL或相对路径
     */
    function main_url(string $path = ''): string
    {
        $currentHost = request()->getHost();
        $boundDomains = \App\Providers\AppServiceProvider::getBoundDomains();

        if (in_array($currentHost, $boundDomains)) {
            $scheme = request()->isSecure() ? 'https' : 'http';
            $mainHost = parse_url(config('app.url'), PHP_URL_HOST);
            $base = rtrim($scheme . '://' . $mainHost, '/');
            return $path !== '' ? $base . '/' . ltrim($path, '/') : $base;
        }

        return '/' . ltrim($path, '/');
    }
}

if (!function_exists('system_version')) {
    function system_version(): string
    {
        return Cache::remember('system_current_version', 86400, function () {
            try {
                $record = \DB::table('app_versionmgr_system_version')
                    ->where('status', 1)
                    ->orderBy('id', 'desc')
                    ->first();

                if ($record) {
                    return $record->version;
                }
            } catch (\Throwable) {
            }

            return config('app.version', '5.0.1');
        });
    }
}

if (!function_exists('system_build')) {
    function system_build(): string
    {
        return Cache::remember('system_current_build', 86400, function () {
            try {
                $record = \DB::table('app_versionmgr_system_version')
                    ->where('status', 1)
                    ->orderBy('id', 'desc')
                    ->first();

                if ($record) {
                    return $record->build;
                }
            } catch (\Throwable) {
            }

            return '';
        });
    }
}

if (!function_exists('update_env_app_version')) {
    /**
     * 同步 .env 中的 APP_VERSION（系统升级/回滚后调用）
     *
     * 背景：install.php 安装时会把版本号写入 .env 的 APP_VERSION，
     * 而 config('app.version') 优先读取该值；升级包不携带 .env，若不
     * 同步更新，升级后 config('app.version') 仍返回旧版本，导致应用
     * 安装时的版本依赖检测（AppInstallerService::checkRequirements）误判失败。
     *
     * @param  string      $version 目标版本号（如 5.1.1）
     * @param  string|null $envPath .env 文件路径，默认项目根 .env（测试时可指定临时文件）
     * @return bool 写入成功返回 true；文件不存在或读写失败返回 false
     */
    function update_env_app_version(string $version, ?string $envPath = null): bool
    {
        $envPath ??= base_path('.env');

        if (!is_file($envPath) || !is_readable($envPath)) {
            return false;
        }

        $content = file_get_contents($envPath);
        if ($content === false) {
            return false;
        }

        // 精确匹配行首 APP_VERSION=，避免误伤 APP_VERSION_XXX 等其他变量
        if (preg_match('/^APP_VERSION=.*$/m', $content)) {
            $updated = preg_replace('/^APP_VERSION=.*$/m', "APP_VERSION={$version}", $content);
        } else {
            $updated = rtrim($content) . "\nAPP_VERSION={$version}\n";
        }

        return file_put_contents($envPath, $updated) !== false;
    }
}

if (!function_exists('is_active_menu')) {
    function is_active_menu(string $path): bool
    {
        $current = '/' . ltrim(request()->path(), '/');
        $path = '/' . ltrim($path, '/');

        if ($path === '/') {
            return $current === '/';
        }

        return $current === $path || str_starts_with($current, $path . '/');
    }
}

if (!function_exists('menu_path')) {
    /**
     * 生成菜单链接 URL
     *
     * 当菜单所属应用为域名绑定模式时，返回该应用的绑定域名 URL；
     * 否则返回原始路径。
     *
     * @param string $path 菜单路径
     * @param \App\Models\AdminMenu|null $menu 菜单对象（可选，用于域名模式判断）
     */
    function menu_path(string $path, ?object $menu = null): string
    {
        if (!$path || $path === '#') {
            return '#';
        }

        if (str_starts_with($path, '//') || str_starts_with($path, 'http')) {
            return $path;
        }

        // 检查菜单所属应用是否为域名绑定模式
        if ($menu && isset($menu->app_id) && $menu->app_id && $menu->terminal_type === 'home') {
            try {
                $accessModeCode = 'app_' . str_replace('.', '_', $menu->app_id) . '_access_mode';
                $accessMode = \App\Models\ConfigItem::where('code', $accessModeCode)
                    ->where('status', \App\Enums\Status::ENABLED)
                    ->value('value');

                if ($accessMode === 'domain') {
                    $domainCode = 'app_' . str_replace('.', '_', $menu->app_id) . '_access_domain';
                    $domain = \App\Models\ConfigItem::where('code', $domainCode)
                        ->where('status', \App\Enums\Status::ENABLED)
                        ->value('value');

                    if ($domain) {
                        $scheme = request()->isSecure() ? 'https' : 'http';
                        return rtrim($scheme . '://' . $domain, '/') . '/';
                    }
                }
            } catch (\Throwable) {
            }
        }

        // 非域名绑定应用：在子域名上时生成主站绝对URL，避免被 catch-all 拦截
        return main_url(ltrim($path, '/'));
    }
}

/**
 * app_id → 目录名 / 命名空间片段（驼峰拼接）
 * 兼容旧格式和新格式
 * onlinepay       → Onlinepay
 * cmspro.blog     → CmsproBlog
 */
function app_id_to_class_name(string $appId): string
{
    $parts = explode('.', $appId);
    return implode('', array_map('ucfirst', $parts));
}

/**
 * app_id → 数据库表前缀
 * onlinepay       → app_onlinepay_
 * cmspro.blog     → app_cmspro_blog_
 */
function app_id_to_table_prefix(string $appId): string
{
    return 'app_' . str_replace('.', '_', $appId) . '_';
}

/**
 * app_id → 路由前缀
 * onlinepay       → onlinepay
 * cmspro.blog     → cmspro/blog
 */
function app_id_to_route_prefix(string $appId): string
{
    return str_replace('.', '/', $appId);
}

if (!function_exists('mail_configured')) {
    /**
     * 判断后台是否已配置邮箱（SMTP 参数已填写）
     *
     * 以 SMTP 用户名已填写为标准：未配置时注册页不要求邮箱验证码
     */
    function mail_configured(): bool
    {
        return ! empty(config('mail.mailers.smtp.username'));
    }
}

if (!function_exists('resolve_app_id_from_path')) {
    /**
     * 从请求路径反推应用 ID（兼容新旧格式）
     *
     * 支持旧格式（onlinepay）和新格式（cmspro.qrlink、niuren.distributor）。
     * 从路径第 2 段起，逐段累加为 app_id 候选（用 . 连接），
     * 从最长候选开始匹配数据库，避免短 app_id 误匹配长路径。
     *
     * 示例：
     *   admin/cmspro/qrlink            → cmspro.qrlink
     *   user/niuren/distributor/products → niuren.distributor
     *   admin/onlinepay                → onlinepay
     *
     * @param string $path 请求路径（如 admin/cmspro/qrlink）
     * @return string|null 匹配到的 app_id，未匹配返回 null
     */
    function resolve_app_id_from_path(string $path): ?string
    {
        $path = trim($path, '/');
        $segments = explode('/', $path);

        // 至少需要 终端(admin/user) + appId 两段
        if (count($segments) < 2) {
            return null;
        }

        // 从最长候选开始匹配，避免短 app_id 误匹配长路径
        for ($i = count($segments); $i >= 2; $i--) {
            $candidate = implode('.', array_slice($segments, 1, $i - 1));
            if (\App\Models\AppModel::where('app_id', $candidate)->exists()) {
                return $candidate;
            }
        }

        return null;
    }
}

if (!function_exists('resolve_app_id_from_domain')) {
    /**
     * 从请求域名反推应用 ID（用于子域名绑定模式，兼容新旧格式）
     *
     * 遍历所有 *_access_domain 配置，匹配当前请求域名，
     * 返回对应的 app_id（如 cmspro.qrlink、niuren.distributor）。
     *
     * @param string $host 请求域名（如 shop.example.com）
     * @return string|null 匹配到的 app_id，未匹配返回 null
     */
    function resolve_app_id_from_domain(string $host): ?string
    {
        try {
            $configs = \App\Models\ConfigItem::where('code', 'like', '%_access_domain')
                ->where('value', '!=', '')
                ->whereNotNull('value')
                ->get(['code', 'value']);

            foreach ($configs as $config) {
                $domains = array_filter(array_map('trim', explode(',', $config->value)));
                if (!in_array($host, $domains, true)) {
                    continue;
                }

                if (preg_match('/^app_(.+)_access_domain$/', $config->code, $matches)) {
                    return str_replace('_', '.', $matches[1]);
                }
            }
        } catch (\Throwable) {
        }

        return null;
    }
}
