<?php

namespace App\Services;

use App\Http\Responses\ApiResponse;
use App\Models\AdminUser;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class UserService
{
    public function index(array $params)
    {
        $query = AdminUser::query();

        if (isset($params['keyword']) && ! empty($params['keyword'])) {
            $query->where(function ($q) use ($params) {
                $q->where('username', 'like', "%{$params['keyword']}%")
                    ->orWhere('name', 'like', "%{$params['keyword']}%")
                    ->orWhere('email', 'like', "%{$params['keyword']}%");
            });
        }

        if (isset($params['status']) && $params['status'] !== '') {
            $query->where('status', $params['status']);
        }

        $perPage = $params['per_page'] ?? config('cmspro.pagination.per_page', 15);
        $users = $query->with('roles')->orderBy('id', 'desc')->paginate($perPage);

        return ApiResponse::paginate($users);
    }

    public function store(array $data)
    {
        $user = AdminUser::create([
            'username' => $data['username'],
            'password' => Hash::make($data['password']),
            'name' => $data['name'],
            'email' => $data['email'] ?? null,
            'phone' => $data['phone'] ?? null,
            'avatar' => $data['avatar'] ?? null,
            'status' => $data['status'] ?? 1,
        ]);

        if (isset($data['role_id']) && ! empty($data['role_id'])) {
            $user->roles()->sync([$data['role_id']]);
        }

        return ApiResponse::success($user, '创建成功');
    }

    public function show(int $id)
    {
        $user = AdminUser::with('roles')->find($id);

        if (! $user) {
            return ApiResponse::error(40302, '用户不存在');
        }

        return ApiResponse::success($user);
    }

    public function update(int $id, array $data)
    {
        $user = AdminUser::find($id);

        if (! $user) {
            return ApiResponse::error(40302, '用户不存在');
        }

        $updateData = [
            'name' => $data['name'],
            'email' => $data['email'] ?? null,
            'phone' => $data['phone'] ?? null,
            'avatar' => $data['avatar'] ?? null,
        ];

        if (isset($data['password']) && ! empty($data['password'])) {
            $updateData['password'] = Hash::make($data['password']);
        }

        $user->update($updateData);

        if (isset($data['role_id'])) {
            $user->roles()->sync([$data['role_id']]);
        }

        return ApiResponse::success($user, '更新成功');
    }

    public function destroy(int $id)
    {
        $user = AdminUser::find($id);

        if (! $user) {
            return ApiResponse::error(40302, '用户不存在');
        }

        if ($user->id === auth('admin')->id()) {
            return ApiResponse::error(40303, '不能删除当前登录用户');
        }

        if ($user->isSuperAdmin()) {
            return ApiResponse::error(40303, '不能删除超级管理员');
        }

        $user->roles()->detach();
        $user->delete();

        return ApiResponse::success(null, '删除成功');
    }

    public function updateStatus(int $id, int $status)
    {
        $user = AdminUser::find($id);

        if (! $user) {
            return ApiResponse::error(40302, '用户不存在');
        }

        if ($user->id === auth('admin')->id() && $status === 0) {
            return ApiResponse::error(40303, '不能禁用当前登录用户');
        }

        $user->update(['status' => $status]);

        return ApiResponse::success($user, $status === 1 ? '启用成功' : '禁用成功');
    }

    public function resetPassword(int $id, string $password)
    {
        $user = AdminUser::find($id);

        if (! $user) {
            return ApiResponse::error(40302, '用户不存在');
        }

        $user->update([
            'password' => Hash::make($password),
            'password_changed_at' => now(),
        ]);

        return ApiResponse::success(null, '重置密码成功');
    }

    public function all()
    {
        $users = AdminUser::where('status', 1)
            ->orderBy('id', 'desc')
            ->get(['id', 'username', 'name']);

        return ApiResponse::success($users);
    }

    public function batchDelete(array $ids)
    {
        $currentUserId = auth('admin')->id();

        if (in_array($currentUserId, $ids)) {
            return ApiResponse::error(40303, '不能删除当前登录用户');
        }

        $superAdminIds = AdminUser::whereIn('id', $ids)
            ->whereHas('roles', function ($query) {
                $query->where('code', 'super_admin');
            })
            ->pluck('id')
            ->toArray();

        if (! empty($superAdminIds)) {
            return ApiResponse::error(40303, '不能删除超级管理员');
        }

        DB::transaction(function () use ($ids) {
            $users = AdminUser::whereIn('id', $ids)->get();
            foreach ($users as $user) {
                $user->roles()->detach();
                $user->delete();
            }
        });

        return ApiResponse::success(null, '批量删除成功');
    }
}
