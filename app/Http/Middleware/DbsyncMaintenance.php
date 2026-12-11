<?php

namespace App\Http\Middleware;

use App\Http\Responses\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * 正式库同步 · 维护拦截
 *
 * 同步锁 storage/framework/dbsync.lock 存在时：
 * - 静态资源、后台登录/退出放行（否则维护页与后台页面丢样式、超管无法重新登录）；
 * - 后台页面与后台 API 仅 super_admin 角色放行；
 * - 前台、用户端、客户端 API 一律 503。
 *
 * 框架侧只读通用锁文件，不引用任何应用类，保持单向依赖。
 * 锁的写入与删除由维护工具（CmsproDevtool）的同步任务负责。
 */
class DbsyncMaintenance
{
    /** 锁文件（相对 storage 目录，与 DbsyncState::LOCK_FILE 保持一致） */
    private const LOCK_FILE = 'framework/dbsync.lock';

    public function handle(Request $request, Closure $next): Response
    {
        $lock = storage_path(self::LOCK_FILE);
        if (! is_file($lock)) {
            return $next($request);
        }

        // 锁内容损坏时安全优先，按维护中处理
        $meta = [];
        $raw = @file_get_contents($lock);
        if (is_string($raw) && trim($raw) !== '') {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                $meta = $decoded;
            }
        }

        if ($this->isStaticAsset($request) || $request->is('admin/login', 'admin/logout')) {
            return $next($request);
        }

        // 后台页面/后台 API：仅超管放行
        if ($request->is('admin', 'admin/*', 'api/admin', 'api/admin/*') && $this->isSuperAdmin($request)) {
            return $next($request);
        }

        $message = '测试环境数据同步中，请稍后访问';

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json(ApiResponse::error(50301, $message), 503);
        }

        return response()->view('errors.503', [
            'startedAt' => (string) ($meta['started_at'] ?? ''),
            'operatorName' => (string) ($meta['operator_name'] ?? ''),
        ], 503);
    }

    /** 静态资源放行：后台样式/脚本/图标与上传资源，避免维护页与后台页面无样式 */
    private function isStaticAsset(Request $request): bool
    {
        $path = $request->path();

        foreach (['Admin/', 'CmsProUi/', 'Uploads/'] as $prefix) {
            if (str_starts_with($path, $prefix)) {
                return true;
            }
        }

        if ($path === 'favicon.ico') {
            return true;
        }

        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        return in_array($extension, [
            'css', 'js', 'png', 'jpg', 'jpeg', 'gif', 'svg', 'ico', 'webp',
            'woff', 'woff2', 'ttf', 'eot', 'map',
        ], true);
    }

    /** 当前后台登录用户是否为超级管理员（api 组无 session 时直接返回 false） */
    private function isSuperAdmin(Request $request): bool
    {
        if (! $request->hasSession()) {
            return false;
        }

        try {
            $user = auth('admin')->user();
        } catch (\Throwable) {
            return false;
        }

        return $user !== null && method_exists($user, 'isSuperAdmin') && $user->isSuperAdmin();
    }
}
