<?php

namespace App\Http\Middleware;

use App\Http\Responses\ApiResponse;
use Closure;
use Illuminate\Http\Request;

class CheckPermission
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        if (! $user) {
            return response()->json(ApiResponse::error(40003, '登录已过期，请重新登录'), 401);
        }

        if ($user->isSuperAdmin()) {
            return $next($request);
        }

        $route = $request->route();
        $permissionCode = $route?->getAction('permission');

        if (! $permissionCode) {
            return $next($request);
        }

        $permissions = cache()->remember(
            "user:{$user->id}:permissions",
            config('cmspro.cache.permission_ttl', 3600),
            fn () => $user->getAllPermissions()
        );

        if (! in_array($permissionCode, $permissions)) {
            return response()->json(ApiResponse::error(40101, '无访问权限'), 403);
        }

        return $next($request);
    }
}
