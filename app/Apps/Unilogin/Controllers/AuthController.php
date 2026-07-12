<?php

namespace App\Apps\Unilogin\Controllers;

use App\Apps\Unilogin\Services\AuthService;
use App\Apps\Unilogin\Services\ChannelManager;
use App\Apps\Unilogin\Services\SessionService;
use App\Apps\Unilogin\Models\Channel;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController
{
    protected AuthService $authService;

    protected SessionService $sessionService;

    public function __construct(AuthService $authService, SessionService $sessionService)
    {
        $this->authService = $authService;
        $this->sessionService = $sessionService;
    }

    public function login(Request $request)
    {
        $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
        ]);

        try {
            $result = $this->authService->login($request->only('username', 'password'));

            return response()->json(ApiResponse::success([
                'user' => $result['user'],
                'session_id' => $result['session_id'],
            ], '登录成功'));
        } catch (\RuntimeException $e) {
            return response()->json(ApiResponse::error(40001, $e->getMessage()));
        }
    }

    public function register(Request $request)
    {
        $request->validate([
            'username' => 'required|string|max:50|unique:users,username',
            'email' => 'nullable|email|max:100|unique:users,email',
            'phone' => 'nullable|string|max:20|unique:users,phone',
            'password' => 'required|string|min:6|max:50|confirmed',
        ]);

        try {
            $user = \App\Models\User::create([
                'username' => $request->input('username'),
                'email' => $request->input('email'),
                'phone' => $request->input('phone'),
                'password' => Hash::make($request->input('password')),
                'status' => 1,
            ]);

            $sessionId = $this->sessionService->create($user->id, 'password');

            return response()->json(ApiResponse::success([
                'user' => $user,
                'session_id' => $sessionId,
            ], '注册成功'));
        } catch (\Exception $e) {
            return response()->json(ApiResponse::error(40001, $e->getMessage()));
        }
    }

    public function logout(Request $request)
    {
        $sessionId = $request->input('session_id') ?? $request->bearerToken();

        if ($sessionId) {
            $this->sessionService->invalidate($sessionId);
        }

        return response()->json(ApiResponse::success(null, '退出成功'));
    }

    public function refresh(Request $request)
    {
        $sessionId = $request->input('session_id') ?? $request->bearerToken();

        if (!$sessionId || !$this->sessionService->validate($sessionId)) {
            return response()->json(ApiResponse::error(40001, '会话无效或已过期'));
        }

        $session = \App\Apps\Unilogin\Models\UserSession::where('session_id', $sessionId)
            ->where('status', 1)
            ->first();

        if (!$session) {
            return response()->json(ApiResponse::error(40001, '会话不存在'));
        }

        $newSessionId = $this->sessionService->create($session->user_id, $session->login_type, $session->login_channel);
        $this->sessionService->invalidate($sessionId);

        return response()->json(ApiResponse::success([
            'session_id' => $newSessionId,
        ], '刷新成功'));
    }

    public function channels()
    {
        $channels = Channel::where('status', 1)
            ->orderBy('sort_order', 'asc')
            ->get(['id', 'channel_code', 'channel_name', 'channel_type', 'icon']);

        return response()->json(ApiResponse::success($channels));
    }

    public function emailLogin(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'code' => 'required|string|size:6',
        ]);

        try {
            $result = $this->authService->loginByEmailCode(
                $request->input('email'),
                $request->input('code')
            );

            return response()->json(ApiResponse::success([
                'user' => $result['user'],
                'session_id' => $result['session_id'],
            ], '登录成功'));
        } catch (\RuntimeException $e) {
            return response()->json(ApiResponse::error(40001, $e->getMessage()));
        }
    }

    public function phoneLogin(Request $request)
    {
        $request->validate([
            'phone' => 'required|string',
            'code' => 'required|string|size:6',
        ]);

        try {
            $result = $this->authService->loginByPhoneCode(
                $request->input('phone'),
                $request->input('code')
            );

            return response()->json(ApiResponse::success([
                'user' => $result['user'],
                'session_id' => $result['session_id'],
            ], '登录成功'));
        } catch (\RuntimeException $e) {
            return response()->json(ApiResponse::error(40001, $e->getMessage()));
        }
    }

    public function passwordReset(Request $request)
    {
        $request->validate([
            'target' => 'required|string',
            'code' => 'required|string|size:6',
            'password' => 'required|string|min:6|max:50|confirmed',
        ]);

        try {
            $this->authService->resetPassword(
                $request->input('target'),
                $request->input('code'),
                $request->input('password')
            );

            return response()->json(ApiResponse::success(null, '密码重置成功'));
        } catch (\RuntimeException $e) {
            return response()->json(ApiResponse::error(40001, $e->getMessage()));
        }
    }
}
