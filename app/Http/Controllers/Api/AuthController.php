<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ChangePasswordRequest;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Responses\ApiResponse;
use App\Services\AuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function __construct(protected AuthService $authService) {}

    public function login(LoginRequest $request): JsonResponse
    {
        $result = $this->authService->login(
            $request->input('username'),
            $request->input('password')
        );

        if ($result['code'] !== 0) {
            return response()->json($result, $result['code'] === 40001 ? 401 : 400);
        }

        return response()->json($result);
    }

    public function logout(Request $request): JsonResponse
    {
        $user = $request->user();

        // 仅注销 admin guard 认证，不销毁整个 Session，避免影响前台 web 端的登录状态
        Auth::guard('admin')->logout();
        $request->session()->regenerateToken();

        return response()->json(
            $this->authService->logout($user)
        );
    }

    public function user(Request $request): JsonResponse
    {
        return response()->json(
            $this->authService->getUser($request->user())
        );
    }

    public function changePassword(ChangePasswordRequest $request): JsonResponse
    {
        $result = $this->authService->changePassword(
            $request->user(),
            $request->input('old_password'),
            $request->input('new_password')
        );

        if ($result['code'] !== 0) {
            return response()->json($result, 400);
        }

        return response()->json($result);
    }

    public function refresh(Request $request): JsonResponse
    {
        return response()->json(
            $this->authService->refresh($request->user())
        );
    }

    /**
     * 返回当前会话的 CSRF Token：GET 请求不经过 CSRF 校验，供 WebOS 桌面
     * 在会话恢复（重新登录）后获取新 Token，实现不刷新页面的会话恢复
     */
    public function csrfToken(): JsonResponse
    {
        return response()->json(
            ApiResponse::success(['token' => csrf_token()])
        );
    }
}
