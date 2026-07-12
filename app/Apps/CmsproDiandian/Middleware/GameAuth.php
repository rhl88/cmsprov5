<?php

namespace App\Apps\CmsproDiandian\Middleware;

use App\Apps\CmsproDiandian\Services\GameAuthService;
use Closure;
use Illuminate\Http\Request;

class GameAuth
{
    protected GameAuthService $authService;

    public function __construct(GameAuthService $authService)
    {
        $this->authService = $authService;
    }

    public function handle(Request $request, Closure $next)
    {
        $token = $request->bearerToken();

        if (!$token) {
            return response()->json([
                'code' => 401,
                'message' => '未提供认证Token',
            ], 401);
        }

        $user = $this->authService->getUserByToken($token);

        if (!$user) {
            return response()->json([
                'code' => 401,
                'message' => 'Token无效或已过期',
            ], 401);
        }

        // 将用户实例注入请求，供控制器使用
        $request->attributes->set('game_user', $user);

        return $next($request);
    }
}
