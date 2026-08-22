<?php

namespace App\Helpers;

/**
 * 应用相关路径解析助手
 *
 * 数据库统一存储相对路径：
 *  - apps.path 相对项目根（如 app/Apps/Appstore）
 *  - 备份/升级包路径相对 storage/（如 app_backups/...、app_versionmgr/...、app_versionsvr/...）
 *
 * 换服务器后无需再修改数据库；兼容存量绝对路径：
 * 当前环境存在直接使用，不存在（旧服务器残留）自动剥取项目内片段回退。
 */
class AppPathHelper
{
    /**
     * 判断是否为绝对路径
     */
    public static function isAbsolute(string $path): bool
    {
        return str_starts_with($path, '/')
            || str_starts_with($path, '\\')
            || preg_match('/^[A-Za-z]:[\\\\\/]/', $path);
    }

    /**
     * 解析应用目录路径（apps.path，相对项目根）
     *
     * @param string|null $path 数据库存储的路径
     * @param string|null $fallbackSub 无法解析时回退的项目内相对目录（如 app/Apps/Appstore）
     */
    public static function appDir(?string $path, ?string $fallbackSub = null): string
    {
        $fallback = $fallbackSub ? base_path($fallbackSub) : base_path();

        if (empty($path)) {
            return $fallback;
        }

        // 相对路径：基于项目根拼接
        if (! self::isAbsolute($path)) {
            return base_path($path);
        }

        // 绝对路径当前环境存在则直接使用
        if (file_exists($path)) {
            return $path;
        }

        // 绝对路径在当前环境不存在（换服务器残留旧路径）：剥取 /app/Apps/ 之后的片段
        $normalized = str_replace('\\', '/', $path);
        $pos = strpos($normalized, '/app/Apps/');
        if ($pos !== false) {
            return base_path('app/Apps/' . substr($normalized, $pos + strlen('/app/Apps/')));
        }

        return $fallback;
    }

    /**
     * 解析 storage 下的文件路径（备份/升级包等，相对 storage/）
     */
    public static function storage(?string $path): ?string
    {
        if (empty($path)) {
            return null;
        }

        // 相对路径：基于 storage 根拼接
        if (! self::isAbsolute($path)) {
            return storage_path($path);
        }

        // 绝对路径当前环境存在则直接使用
        if (file_exists($path)) {
            return $path;
        }

        // 绝对路径在当前环境不存在（换服务器残留旧路径）：剥取 /storage/ 之后的片段
        $normalized = str_replace('\\', '/', $path);
        $pos = strpos($normalized, '/storage/');
        if ($pos !== false) {
            return storage_path(substr($normalized, $pos + strlen('/storage/')));
        }

        return null;
    }

    /**
     * 将绝对路径转为相对项目根的路径（用于 apps.path 入库）
     */
    public static function toAppDirRelative(?string $path): string
    {
        if (empty($path)) {
            return '';
        }
        $base = str_replace('\\', '/', base_path('app/Apps'));
        $normalized = str_replace('\\', '/', $path);
        if (str_starts_with($normalized, $base . '/')) {
            return 'app/Apps/' . substr($normalized, strlen($base) + 1);
        }
        return $path;
    }

    /**
     * 将绝对路径转为相对 storage/ 的路径（用于备份/升级包入库）
     */
    public static function toStorageRelative(?string $path): ?string
    {
        if (empty($path)) {
            return $path;
        }
        $storageBase = str_replace('\\', '/', storage_path());
        $normalized = str_replace('\\', '/', $path);
        if (str_starts_with($normalized, $storageBase . '/')) {
            return substr($normalized, strlen($storageBase) + 1);
        }
        return $path;
    }
}
