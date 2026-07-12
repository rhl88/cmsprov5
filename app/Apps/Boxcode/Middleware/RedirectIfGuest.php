<?php

namespace App\Apps\Boxcode\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * 前端用户认证中间件
 * 未登录时跳转到用户登录页，而非后台登录页
 */
class RedirectIfGuest
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!auth('web')->check()) {
            if ($request->expectsJson()) {
                return response()->json(['code' => 40003, 'msg' => '请先登录'], 401);
            }
            return redirect('/user/login');
        }

        return $next($request);
    }
}
