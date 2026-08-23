<?php

namespace App\Services;

use App\Http\Responses\ApiResponse;
use App\Models\AdminUser;
use Illuminate\Support\Facades\Hash;

class AuthService
{
    public function login(string $username, string $password): array
    {
        // 后台登录前钩子：允许应用做二次因子校验、IP 限制等
        $credentials = $this->hookManager()->applyFilter('admin.before_login', [
            'username' => $username,
            'password' => $password,
        ]);

        $user = AdminUser::where('username', $credentials['username'])->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            // 登录失败钩子：用于失败计数、防爆破
            $this->hookManager()->doAction('admin.login_failed', $credentials['username'], '密码错误');
            return ApiResponse::error(40001, '用户名或密码错误');
        }

        if ($user->status->value !== 1) {
            $this->hookManager()->doAction('admin.login_failed', $credentials['username'], '账号禁用');
            return ApiResponse::error(40102, '账号已被禁用');
        }

        $user->update([
            'last_login_at' => now(),
            'last_login_ip' => request()->ip(),
            'login_count' => $user->login_count + 1,
        ]);

        $token = $user->createToken('admin-token')->plainTextToken;

        // 登录成功后钩子：用于登录审计、异地告警
        $this->hookManager()->doAction('admin.after_login', $user);

        return ApiResponse::success(['token' => $token]);
    }

    public function logout(AdminUser $user): array
    {
        // 登出前钩子：用于单点登出广播
        $this->hookManager()->doAction('admin.before_logout', $user);

        // 兼容 Session 和 Token 两种认证模式
        $token = $user->currentAccessToken();
        if ($token) {
            $token->delete();
        }
        // Session 模式下通过中间件处理登出

        return ApiResponse::success(null, '退出成功');
    }

    public function getUser(AdminUser $user): array
    {
        $user->load('roles');

        return ApiResponse::success([
            'id' => $user->id,
            'username' => $user->username,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'avatar' => $user->avatar,
            'status' => $user->status->value,
            'last_login_at' => $user->last_login_at?->toDateTimeString(),
            'permissions' => $user->isSuperAdmin() ? ['*'] : $user->getAllPermissions(),
        ]);
    }

    public function changePassword(AdminUser $user, string $oldPassword, string $newPassword): array
    {
        if (! Hash::check($oldPassword, $user->password)) {
            return ApiResponse::error(40001, '原密码错误');
        }

        $user->update([
            'password' => Hash::make($newPassword),
            'password_changed_at' => now(),
        ]);

        // 密码修改后钩子：用于强制其他设备下线、邮件通知
        $this->hookManager()->doAction('admin.after_password_changed', $user);

        return ApiResponse::success(null, '密码修改成功');
    }

    public function refresh(AdminUser $user): array
    {
        $token = $user->currentAccessToken();
        if ($token) {
            $token->delete();
        }
        $token = $user->createToken('admin-token')->plainTextToken;

        return ApiResponse::success(['token' => $token]);
    }

    /**
     * 获取 HookManager 实例
     *
     * 通过容器获取而非构造函数注入，保持 Service 可被 `new` 直接实例化。
     * 未注册任何钩子回调时，applyFilter 原样返回值，doAction 空操作，绝对安全。
     */
    protected function hookManager(): HookManager
    {
        return app(HookManager::class);
    }
}
