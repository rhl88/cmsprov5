<?php

namespace App\Services;

use App\Http\Responses\ApiResponse;
use App\Models\User;
use App\Models\UserGroup;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class FrontUserService
{
    public function index(array $params)
    {
        $query = User::with('group');

        if (isset($params['keyword']) && ! empty($params['keyword'])) {
            $query->where(function ($q) use ($params) {
                $q->where('username', 'like', "%{$params['keyword']}%")
                    ->orWhere('nickname', 'like', "%{$params['keyword']}%")
                    ->orWhere('email', 'like', "%{$params['keyword']}%")
                    ->orWhere('phone', 'like', "%{$params['keyword']}%");
            });
        }

        if (isset($params['status']) && $params['status'] !== '') {
            $query->where('status', $params['status']);
        }

        if (isset($params['group_id']) && $params['group_id'] !== '') {
            $query->where('group_id', $params['group_id']);
        }

        $perPage = $params['per_page'] ?? config('cmspro.pagination.per_page', 15);
        $users = $query->orderBy('id', 'desc')->paginate($perPage);

        return ApiResponse::paginate($users);
    }

    public function store(array $data)
    {
        $usernameExists = User::where('username', $data['username'])->exists();
        if ($usernameExists) {
            return ApiResponse::error(60201, '用户名已存在');
        }

        if (! empty($data['email'])) {
            $emailExists = User::where('email', $data['email'])->exists();
            if ($emailExists) {
                return ApiResponse::error(60202, '邮箱已存在');
            }
        }

        if (! empty($data['phone'])) {
            $phoneExists = User::where('phone', $data['phone'])->exists();
            if ($phoneExists) {
                return ApiResponse::error(60203, '手机号已存在');
            }
        }

        $groupId = $data['group_id'] ?? $this->getDefaultGroupId();

        $user = User::create([
            'username' => $data['username'],
            'email' => $data['email'] ?? null,
            'phone' => $data['phone'] ?? null,
            'password' => Hash::make($data['password']),
            'nickname' => $data['nickname'] ?? null,
            'avatar' => $data['avatar'] ?? null,
            'gender' => $data['gender'] ?? 0,
            'birthday' => $data['birthday'] ?? null,
            'signature' => $data['signature'] ?? null,
            'group_id' => $groupId,
            'status' => $data['status'] ?? 1,
        ]);

        // 保存扩展数据
        if (isset($data['ext_fields']) && is_array($data['ext_fields'])) {
            app(UserExtFieldService::class)->saveUserExtData($user->id, $data['ext_fields']);
        }

        // 前台用户创建后钩子：用于后台开户审计、欢迎资源等
        $this->hookManager()->doAction('front_user.after_create', $user);

        return ApiResponse::success($user->load('group'), '创建成功');
    }

    public function show(int $id)
    {
        $user = User::with('group')->find($id);

        if (! $user) {
            return ApiResponse::error(60204, '用户不存在');
        }

        // 附加扩展数据
        $user->ext_fields = app(UserExtFieldService::class)->getUserExtData($id);

        return ApiResponse::success($user);
    }

    public function update(int $id, array $data)
    {
        $user = User::find($id);

        if (! $user) {
            return ApiResponse::error(60204, '用户不存在');
        }

        if (! empty($data['email']) && $data['email'] !== $user->email) {
            $emailExists = User::where('email', $data['email'])
                ->where('id', '!=', $id)
                ->exists();
            if ($emailExists) {
                return ApiResponse::error(60202, '邮箱已存在');
            }
        }

        if (! empty($data['phone']) && $data['phone'] !== $user->phone) {
            $phoneExists = User::where('phone', $data['phone'])
                ->where('id', '!=', $id)
                ->exists();
            if ($phoneExists) {
                return ApiResponse::error(60203, '手机号已存在');
            }
        }

        $updateData = [
            'username' => $data['username'] ?? $user->username,
            'email' => $data['email'] ?? $user->email,
            'phone' => $data['phone'] ?? $user->phone,
            'nickname' => $data['nickname'] ?? $user->nickname,
            'avatar' => $data['avatar'] ?? $user->avatar,
            'gender' => $data['gender'] ?? $user->gender,
            'birthday' => $data['birthday'] ?? $user->birthday,
            'signature' => $data['signature'] ?? $user->signature,
            'group_id' => $data['group_id'] ?? $user->group_id,
        ];

        if (isset($data['password']) && ! empty($data['password'])) {
            $updateData['password'] = Hash::make($data['password']);
        }

        if (isset($data['status'])) {
            $updateData['status'] = $data['status'];
        }

        $user->update($updateData);

        // 保存扩展数据
        if (isset($data['ext_fields']) && is_array($data['ext_fields'])) {
            app(UserExtFieldService::class)->saveUserExtData($id, $data['ext_fields']);
        }

        // 前台用户更新后钩子：用于后台改资料审计
        $this->hookManager()->doAction('front_user.after_update', $user);

        return ApiResponse::success($user->load('group'), '更新成功');
    }

    public function destroy(int $id)
    {
        $user = User::find($id);

        if (! $user) {
            return ApiResponse::error(60204, '用户不存在');
        }

        // 前台用户删除前钩子：用于业务占用校验
        $this->hookManager()->doAction('front_user.before_delete', $user);

        DB::transaction(function () use ($user) {
            $user->thirdPartyBindings()->delete();
            $user->delete();
        });

        return ApiResponse::success(null, '删除成功');
    }

    public function updateStatus(int $id, int $status)
    {
        $user = User::find($id);

        if (! $user) {
            return ApiResponse::error(60204, '用户不存在');
        }

        $user->update(['status' => $status]);

        // 用户状态变更后钩子：用于通知、日志等扩展
        $this->hookManager()->doAction('front_user.status_changed', $user, $status);

        return ApiResponse::success($user, $status === 1 ? '启用成功' : '禁用成功');
    }

    public function resetPassword(int $id, string $password)
    {
        $user = User::find($id);

        if (! $user) {
            return ApiResponse::error(60204, '用户不存在');
        }

        $user->update(['password' => Hash::make($password)]);

        // 前台用户密码重置后钩子：用于通知用户、强制改密
        $this->hookManager()->doAction('front_user.password_reset', $user);

        return ApiResponse::success(null, '重置密码成功');
    }

    public function batchDelete(array $ids)
    {
        // 批量删除前先加载所有待删用户，避免事务内 delete 后 before_delete 拿不到对象
        $users = User::whereIn('id', $ids)->get();

        DB::transaction(function () use ($users) {
            foreach ($users as $user) {
                // 用户删除前钩子：与单条 destroy 保持一致
                $this->hookManager()->doAction('front_user.before_delete', $user);
                $user->thirdPartyBindings()->delete();
                $user->delete();
            }
        });

        // 用户删除后钩子：事务提交后触发，用于级联清理
        foreach ($users as $user) {
            $this->hookManager()->doAction('front_user.after_delete', $user);
        }

        return ApiResponse::success(null, '批量删除成功');
    }

    private function getDefaultGroupId(): ?int
    {
        $defaultGroup = UserGroup::default()->enabled()->first();

        return $defaultGroup?->id;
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
