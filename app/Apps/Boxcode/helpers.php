<?php

if (!function_exists('boxcode_url')) {
    /**
     * 生成盒码平台前端 URL
     * 根据访问模式（路径前缀/子域名绑定）动态生成正确的 URL
     */
    function boxcode_url(string $path = ''): string
    {
        $accessMode = \App\Models\ConfigItem::where('code', 'app_boxcode_access_mode')->value('value') ?? 'path';

        if ($accessMode === 'domain') {
            $domain = \App\Models\ConfigItem::where('code', 'app_boxcode_access_domain')->value('value') ?? '';
            if (!empty($domain)) {
                $scheme = request()->isSecure() ? 'https' : 'http';
                return rtrim("{$scheme}://{$domain}", '/') . '/' . ltrim($path, '/');
            }
        }

        $prefix = \App\Models\ConfigItem::where('code', 'app_boxcode_access_path')->value('value') ?? 'boxcode';
        $basePath = '/' . trim($prefix, '/');
        if ($path === '') {
            return $basePath;
        }
        return $basePath . '/' . ltrim($path, '/');
    }
}
