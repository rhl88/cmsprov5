<?php

namespace App\Services;

use App\Models\AppModel;
use Illuminate\Support\Facades\Log;

/**
 * 应用图标静态化服务
 *
 * 背景：应用图标原由 /api/app/{app_id}/icon 动态输出，每次请求都要扫描
 * app/Apps 目录并逐个解析 manifest.json 才能定位图标文件。WebOS 桌面一次
 * 渲染会并发请求几十个图标，大量占用 PHP-FPM，导致首屏明显变慢。
 *
 * 方案：安装/升级时把应用目录内的 icon.svg / icon.png 复制到 public/app-icons，
 * 列表接口返回静态 URL，由 Nginx 直接输出；存量应用在首次生成列表时惰性补齐。
 * 复制失败时回退到原动态接口，保证老环境与特殊目录结构仍可正常显示。
 */
class AppIconService
{
    /** 静态图标发布目录（相对 public 根目录） */
    public const DIRECTORY = 'app-icons';

    /** 支持的图标文件，按优先级排列（与 AppController::icon 一致：svg 优先） */
    private const EXTENSIONS = ['svg', 'png'];

    /** @var array<string, string|null> 单次请求内的解析结果缓存：app_id => 相对 public 路径 */
    private array $resolved = [];

    /**
     * @param  string|null  $directoryOverride  发布目录绝对路径，为空时使用 public/app-icons（测试可指定临时目录）
     */
    public function __construct(private readonly ?string $directoryOverride = null)
    {
    }

    /**
     * 返回已安装应用的图标 URL；静态文件不可用时使用指定回退地址，未指定则回退原动态接口。
     */
    public function urlFor(AppModel $app, ?string $fallbackUrl = null): string
    {
        $relative = $this->ensure($app);

        return $this->buildUrl((string) $app->app_id, $relative, (string) $app->version, $fallbackUrl);
    }

    /**
     * 返回指定应用目录的图标 URL（用于未入库的本地应用列表）。
     */
    public function urlForDirectory(
        string $appId,
        string $directory,
        string $version = '',
        ?string $fallbackUrl = null
    ): string {
        $relative = $this->ensureFromDirectory($appId, $directory);

        return $this->buildUrl($appId, $relative, $version, $fallbackUrl);
    }

    /**
     * 确保单个已安装应用的静态图标存在；源文件比目标新时重新复制。
     */
    public function ensure(AppModel $app): ?string
    {
        return $this->ensureFromDirectory((string) $app->app_id, $app->resolvePath());
    }

    /**
     * 强制把应用当前图标同步到静态目录（安装/升级完成后调用）。
     */
    public function sync(AppModel $app): ?string
    {
        $appId = (string) $app->app_id;
        if ($appId === '') {
            return null;
        }

        $source = $this->findSourceIcon($app->resolvePath());
        if ($source === null) {
            // 应用不再提供图标文件：保留历史静态文件，避免图标直接 404
            return $this->resolved[$appId] = $this->existingRelative($appId);
        }

        // 图标扩展名可能从 svg 切换为 png（或相反），清理另一份旧文件
        $this->removeOtherExtensions($appId, $source['extension']);

        $target = $this->targetPath($appId, $source['extension']);
        $this->copyIcon($source['path'], $target, $appId);

        return $this->resolved[$appId] = is_file($target) ? $this->relativePath($target) : null;
    }

    /**
     * 删除应用的静态图标（卸载或删除应用文件时调用）。
     */
    public function remove(string $appId): void
    {
        if ($appId === '') {
            return;
        }

        unset($this->resolved[$appId]);

        foreach (self::EXTENSIONS as $extension) {
            $path = $this->targetPath($appId, $extension);
            if (is_file($path)) {
                @unlink($path);
            }
        }
    }

    /**
     * 惰性补齐单个应用目录的静态图标。
     */
    private function ensureFromDirectory(string $appId, string $directory): ?string
    {
        if ($appId === '') {
            return null;
        }

        if (array_key_exists($appId, $this->resolved)) {
            return $this->resolved[$appId];
        }

        $source = $this->findSourceIcon($directory);
        if ($source === null) {
            return $this->resolved[$appId] = $this->existingRelative($appId);
        }

        $target = $this->targetPath($appId, $source['extension']);
        if ($this->shouldCopy($source['path'], $target)) {
            $this->copyIcon($source['path'], $target, $appId);
        }

        return $this->resolved[$appId] = is_file($target) ? $this->relativePath($target) : null;
    }

    /**
     * 定位应用目录内的源图标文件（优先 icon.svg，其次 icon.png）。
     *
     * @return array{path: string, extension: string}|null
     */
    private function findSourceIcon(string $directory): ?array
    {
        if ($directory === '' || ! is_dir($directory)) {
            return null;
        }

        foreach (self::EXTENSIONS as $extension) {
            $path = $directory . DIRECTORY_SEPARATOR . 'icon.' . $extension;
            if (is_file($path)) {
                return ['path' => $path, 'extension' => $extension];
            }
        }

        return null;
    }

    /**
     * 组装静态图标 URL；版本号与文件时间共同作为缓存键，升级覆盖后浏览器立即取新图。
     */
    private function buildUrl(
        string $appId,
        ?string $relative,
        string $version,
        ?string $fallbackUrl = null
    ): string {
        if ($relative === null) {
            return $fallbackUrl ?: url('/api/app/' . rawurlencode($appId) . '/icon');
        }

        $absolute = $this->directory() . DIRECTORY_SEPARATOR . basename($relative);
        $mtime = is_file($absolute) ? (int) filemtime($absolute) : 0;
        $cacheKey = trim($version . '-' . $mtime, '-');

        return url('/' . $relative) . ($cacheKey === '' ? '' : '?v=' . rawurlencode($cacheKey));
    }

    /**
     * 目标缺失或源文件更新时需要复制。
     */
    private function shouldCopy(string $source, string $target): bool
    {
        if (! is_file($target)) {
            return true;
        }

        return (int) filemtime($source) > (int) filemtime($target);
    }

    /**
     * 原子复制图标：先写同目录临时文件再重命名，避免 Nginx 读到写了一半的文件。
     */
    private function copyIcon(string $source, string $target, string $appId): void
    {
        $directory = dirname($target);
        if (! is_dir($directory) && ! @mkdir($directory, 0755, true) && ! is_dir($directory)) {
            Log::warning('应用图标静态化失败：发布目录不可创建', [
                'app' => $appId,
                'directory' => $directory,
            ]);

            return;
        }

        $temp = $target . '.' . getmypid() . '.tmp';
        if (! @copy($source, $temp)) {
            Log::warning('应用图标静态化失败：复制临时文件失败', [
                'app' => $appId,
                'source' => $source,
            ]);

            return;
        }

        @chmod($temp, 0644);
        if (@rename($temp, $target)) {
            return;
        }

        // Windows 下 rename 不能覆盖已存在文件，删除后重试一次
        @unlink($target);
        if (! @rename($temp, $target)) {
            @unlink($temp);
            Log::warning('应用图标静态化失败：重命名目标文件失败', [
                'app' => $appId,
                'target' => $target,
            ]);
        }
    }

    /**
     * 清理另一扩展名的旧静态图标，避免扩展名切换后继续命中旧图。
     */
    private function removeOtherExtensions(string $appId, string $keepExtension): void
    {
        foreach (self::EXTENSIONS as $extension) {
            if ($extension === $keepExtension) {
                continue;
            }

            $path = $this->targetPath($appId, $extension);
            if (is_file($path)) {
                @unlink($path);
            }
        }
    }

    /**
     * 已存在的静态图标（任一扩展名），用于源文件缺失时兜底。
     */
    private function existingRelative(string $appId): ?string
    {
        foreach (self::EXTENSIONS as $extension) {
            $path = $this->targetPath($appId, $extension);
            if (is_file($path)) {
                return $this->relativePath($path);
            }
        }

        return null;
    }

    /**
     * 静态图标目录绝对路径。
     */
    private function directory(): string
    {
        return $this->directoryOverride ?: public_path(self::DIRECTORY);
    }

    /**
     * 目标文件绝对路径；app_id 仅保留安全字符，防止路径穿越。
     */
    private function targetPath(string $appId, string $extension): string
    {
        return $this->directory() . DIRECTORY_SEPARATOR . $this->filename($appId, $extension);
    }

    /**
     * 静态文件名：app_id 仅保留字母数字与 ._-；发生替换时追加哈希避免撞名。
     */
    private function filename(string $appId, string $extension): string
    {
        $safe = preg_replace('/[^A-Za-z0-9._-]/', '_', $appId) ?: 'app';
        // 去掉首尾的点/横线/下划线：避免生成 . 开头（Nginx 常拦截点文件）或 .. 开头的危险名字
        $safe = trim($safe, '.-_') ?: 'app';
        if ($safe !== $appId) {
            $safe .= '-' . substr(sha1($appId), 0, 8);
        }

        return $safe . '.' . $extension;
    }

    /**
     * 相对 public 的路径。
     */
    private function relativePath(string $absolutePath): string
    {
        return self::DIRECTORY . '/' . basename($absolutePath);
    }
}
