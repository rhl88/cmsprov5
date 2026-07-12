<?php

namespace App\Apps\CmsproDiandian\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Apps\CmsproDiandian\Services\GameAuthService;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    /**
     * 用户注册
     */
    public function register(Request $request)
    {
        $validated = $request->validate([
            'username' => 'required|min:3|max:20|regex:/^[a-zA-Z0-9_]+$/',
            'password' => 'required|min:6|confirmed',
        ], [
            'username.required' => '用户名不能为空',
            'username.min' => '用户名至少3个字符',
            'username.max' => '用户名最多20个字符',
            'username.regex' => '用户名只能包含字母、数字和下划线',
            'password.required' => '密码不能为空',
            'password.min' => '密码至少6位',
            'password.confirmed' => '两次密码输入不一致',
        ]);

        $authService = new GameAuthService();
        $result = $authService->register($validated['username'], $validated['password']);

        if (!$result['success']) {
            return response()->json(['code' => 1, 'msg' => $result['message']]);
        }

        return response()->json([
            'code' => 0,
            'msg' => '注册成功',
            'data' => [
                'token' => $result['token'],
                'user' => $result['user'],
            ],
        ]);
    }

    /**
     * 用户登录
     */
    public function login(Request $request)
    {
        $validated = $request->validate([
            'username' => 'required',
            'password' => 'required',
        ], [
            'username.required' => '用户名不能为空',
            'password.required' => '密码不能为空',
        ]);

        $authService = new GameAuthService();
        $result = $authService->login($validated['username'], $validated['password']);

        if (!$result['success']) {
            return response()->json(['code' => 1, 'msg' => $result['message']]);
        }

        return response()->json([
            'code' => 0,
            'msg' => '登录成功',
            'data' => [
                'token' => $result['token'],
                'user' => $result['user'],
            ],
        ]);
    }

    /**
     * 用户登出
     */
    public function logout(Request $request)
    {
        $user = $request->attributes->get('game_user');

        $authService = new GameAuthService();
        $authService->logout($user);

        return response()->json(['code' => 0, 'msg' => '登出成功']);
    }

    /**
     * 获取当前用户信息
     */
    public function user(Request $request)
    {
        $user = $request->attributes->get('game_user');
        $user->load('gameState');

        return response()->json([
            'code' => 0,
            'msg' => '',
            'data' => $user,
        ]);
    }
}
