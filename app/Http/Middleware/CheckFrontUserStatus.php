<?php

namespace App\Http\Middleware;

use App\Enums\Status;
use App\Http\Responses\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CheckFrontUserStatus
{
    /**
     * 前台用户状态校验：账号被禁用后立即终止会话。
     * 与后台 CheckPermission 中的禁用校验语义保持一致（明确 DISABLED 才拦截）。
     */
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user('web');

        if ($user && $user->status === Status::DISABLED) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->expectsJson()) {
                return response()->json(ApiResponse::error(40102, '账号已被禁用'), 401);
            }

            return redirect('/user/login')->with('error', '账号已被禁用');
        }

        return $next($request);
    }
}
