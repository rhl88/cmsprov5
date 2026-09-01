<?php

namespace App\Apps\Versionmgr\Support;

/**
 * 应用内置路径解析助手（版本管理器自带，兼容旧版本框架）
 *
 * 目的：Versionmgr 作为操作系统的版本管理应用，需要能在「未部署框架级
 * app/Helpers/AppPathHelper.php」的旧版本系统上执行升级/回滚。因此将路径解析
 * 逻辑内置于本应用，避免对框架级 Helper 的硬依赖。
 *
 * 行为与新版框架的 App\Helpers\AppPathHelper 保持一致：
 *  - 升级包/备份文件路径相对 storage/ 存储
 *  - 数据库存量绝对路径自动剥取项目内片段回退，换服务器无需改库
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
     * 解析 storage 下的文件路径（升级包/备份等，相对 storage/）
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