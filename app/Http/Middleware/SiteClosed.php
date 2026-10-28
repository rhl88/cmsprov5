<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * 站点关闭中间件
 *
 * 当 config_items.code = site_closed = '1' 时，拦截所有前端页面访问，
 * 统一返回「系统关闭升级中…」提示页（HTTP 503）。
 *
 * 放行规则：
 * - 后台（/admin、/api/admin）：站点关闭不影响后台操作
 * - API 请求（/api/*）：站点关闭仅拦截页面请求
 * - 静态资源（css/js/图片等）：保证提示页及已缓存资源正常加载
 */
class SiteClosed
{
    /** 常见静态资源扩展名 */
    private const STATIC_EXTENSIONS = [
        'css', 'js', 'png', 'jpg', 'jpeg', 'gif', 'svg', 'webp', 'ico',
        'woff', 'woff2', 'ttf', 'eot', 'otf', 'map', 'txt', 'mp4', 'webm',
        'json', 'webmanifest', 'xml', 'pdf',
    ];

    public function handle(Request $request, Closure $next)
    {
        // 站点未关闭，直接放行
        if (! $this->isClosed()) {
            return $next($request);
        }

        $path = $request->path();

        // 后台及 API 请求放行（站点关闭不影响后台操作，仅拦截前端页面）
        if (str_starts_with($path, 'admin') || str_starts_with($path, 'api')) {
            return $next($request);
        }

        // 静态资源放行，避免提示页之外的必要资源被 503
        if ($this->isStaticAsset($path)) {
            return $next($request);
        }

        // 前端页面统一返回站点关闭提示页
        return response()->view('errors.site-closed', [], 503);
    }

    /**
     * 读取站点关闭开关
     *
     * 直接查表避免依赖模型缓存（与 ForceWwwRedirect 中间件同样的模式）
     */
    protected function isClosed(): bool
    {
        try {
            return DB::table('config_items')
                ->where('code', 'site_closed')
                ->where('status', 1)
                ->value('value') === '1';
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * 判断路径是否为静态资源
     */
    protected function isStaticAsset(string $path): bool
    {
        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        if ($extension !== '' && in_array($extension, self::STATIC_EXTENSIONS, true)) {
            return true;
        }

        // 公共资源目录放行（如 CmsProUi、Admin、Uploads 等）
        $firstSegment = strtolower(explode('/', $path)[0]);

        return in_array($firstSegment, ['cmsproui', 'admin', 'uploads', 'storage'], true);
    }
}
