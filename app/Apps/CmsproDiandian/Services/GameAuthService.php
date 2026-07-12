<?php

namespace App\Apps\CmsproDiandian\Services;

use App\Apps\CmsproDiandian\Models\GameUser;
use App\Apps\CmsproDiandian\Models\GameState;
use App\Apps\CmsproDiandian\Models\StarState;

class GameAuthService
{
    /**
     * 用户注册
     */
    public function register(string $username, string $password): array
    {
        // 检查用户名是否已存在
        if (GameUser::where('username', $username)->exists()) {
            return ['success' => false, 'message' => '用户名已存在'];
        }

        // 创建用户
        $user = GameUser::create([
            'username' => $username,
            'password' => $password,
            'status' => 1,
        ]);

        // 创建初始游戏状态
        GameState::create([
            'user_id' => $user->id,
            'score' => config('apps.cmspro.diandian.default_score', 0),
            'star' => config('apps.cmspro.diandian.default_star_dust', 100),
            'max_level' => config('apps.cmspro.diandian.default_level', 1),
            'auto_speed' => 1,
            'luck_time' => 0,
            'audio' => 1,
            'vibrate' => 1,
            'status' => 1,
        ]);

        // 创建初始星球状态
        StarState::create([
            'user_id' => $user->id,
            'star_data' => json_encode([]),
            'status' => 1,
        ]);

        // 生成 Token
        $token = $user->generateToken();

        return ['success' => true, 'token' => $token, 'user' => $user];
    }

    /**
     * 用户登录
     */
    public function login(string $username, string $password): array
    {
        $user = GameUser::where('username', $username)->first();

        if (!$user || !$user->verifyPassword($password)) {
            return ['success' => false, 'message' => '用户名或密码错误'];
        }

        if ($user->status !== 1) {
            return ['success' => false, 'message' => '账号已被禁用'];
        }

        // 生成 Token，更新最后登录时间
        $token = $user->generateToken();
        $user->last_login_time = now()->format('Y-m-d H:i:s');
        $user->save();

        return ['success' => true, 'token' => $token, 'user' => $user];
    }

    /**
     * 通过 Token 获取用户
     */
    public function getUserByToken(string $token): ?GameUser
    {
        return GameUser::where('api_token', $token)
            ->where('status', 1)
            ->first();
    }

    /**
     * 用户登出
     */
    public function logout(GameUser $user): void
    {
        $user->clearToken();
    }
}
