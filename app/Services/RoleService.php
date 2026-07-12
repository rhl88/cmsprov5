<?php

namespace App\Services;

use App\Enums\Status;
use App\Http\Responses\ApiResponse;
use App\Models\AdminMenu;
use App\Models\AdminPermission;
use App\Models\AdminRole;
use Illuminate\Support\Facades\DB;

class RoleService
{
    public function index(array $params)
    {
        $query = AdminRole::query();

        if (isset($params['keyword']) && ! empty($params['keyword'])) {
            $query->where(function ($q) use ($params) {
                $q->where('name', 'like', "%{$params['keyword']}%")
                    ->orWhere('code', 'like', "%{$params['keyword']}%");
            });
        }

        if (isset($params['status']) && $params['status'] !== '') {
            $query->where('status', $params['status']);
        }

        $perPage = $params['per_page'] ?? config('cmspro.pagination.per_page', 15);
        $roles = $query->orderBy('sort', 'asc')->orderBy('id', 'desc')->paginate($perPage);

        return ApiResponse::paginate($roles);
    }

    public function tree()
    {
        $roles = AdminRole::where('status', 1)->orderBy('sort', 'asc')->get();
        $tree = $this->buildTree($roles->toArray());

        return ApiResponse::success($tree);
    }

    protected function buildTree(array $items, int $parentId = 0): array
    {
        $tree = [];
        foreach ($items as $item) {
            if (($item['parent_id'] ?? 0) == $parentId) {
                $children = $this->buildTree($items, $item['id']);
                if ($children) {
                    $item['children'] = $children;
                }
                $tree[] = $item;
            }
        }

        return $tree;
    }

    public function store(array $data)
    {
        $role = AdminRole::create([
            'name' => $data['name'],
            'code' => $data['code'],
            'description' => $data['description'] ?? '',
            'parent_id' => $data['parent_id'] ?? 0,
            'sort' => $data['sort'] ?? 0,
            'status' => $data['status'] ?? 1,
        ]);

        if (isset($data['permission_ids']) && ! empty($data['permission_ids'])) {
            $role->permissions()->sync($data['permission_ids']);
        }

        if (isset($data['menu_ids']) && ! empty($data['menu_ids'])) {
            $role->menus()->sync($data['menu_ids']);
        }

        return ApiResponse::success($role, '创建成功');
    }

    public function show(int $id)
    {
        $role = AdminRole::with(['permissions', 'menus'])->find($id);

        if (! $role) {
            return ApiResponse::error(40302, '角色不存在');
        }

        return ApiResponse::success($role);
    }

    public function update(int $id, array $data)
    {
        $role = AdminRole::find($id);

        if (! $role) {
            return ApiResponse::error(40302, '角色不存在');
        }

        if ($role->code === 'super_admin' && isset($data['code']) && $data['code'] !== 'super_admin') {
            return ApiResponse::error(40303, '超级管理员角色代码不可修改');
        }

        $role->update([
            'name' => $data['name'],
            'code' => $data['code'] ?? $role->code,
            'description' => $data['description'] ?? '',
            'parent_id' => $data['parent_id'] ?? 0,
            'sort' => $data['sort'] ?? 0,
            'status' => $data['status'] ?? 1,
        ]);

        if (isset($data['permission_ids'])) {
            $role->permissions()->sync($data['permission_ids']);
        }

        if (isset($data['menu_ids'])) {
            $role->menus()->sync($data['menu_ids']);
        }

        return ApiResponse::success($role, '更新成功');
    }

    public function destroy(int $id)
    {
        $role = AdminRole::find($id);

        if (! $role) {
            return ApiResponse::error(40302, '角色不存在');
        }

        if ($role->code === 'super_admin') {
            return ApiResponse::error(40303, '超级管理员角色不可删除');
        }

        if ($role->users()->exists()) {
            return ApiResponse::error(40303, '该角色下有用户，不可删除');
        }

        if (AdminRole::where('parent_id', $id)->exists()) {
            return ApiResponse::error(40303, '该角色下有子角色，不可删除');
        }

        DB::transaction(function () use ($role) {
            $role->permissions()->detach();
            $role->menus()->detach();
            $role->delete();
        });

        return ApiResponse::success(null, '删除成功');
    }

    public function getPermissions(int $id)
    {
        $role = AdminRole::find($id);

        if (! $role) {
            return ApiResponse::error(40302, '角色不存在');
        }

        $permissionIds = $role->permissions()->pluck('admin_permissions.id')->toArray();
        $allPermissions = AdminPermission::where('status', Status::ENABLED)->orderBy('module')->orderBy('id')->get();

        return ApiResponse::success([
            'all_permissions' => $allPermissions,
            'selected_ids' => $permissionIds,
        ]);
    }

    public function updatePermissions(int $id, array $permissionIds)
    {
        $role = AdminRole::find($id);

        if (! $role) {
            return ApiResponse::error(40302, '角色不存在');
        }

        $role->permissions()->sync($permissionIds);

        return ApiResponse::success(null, '权限分配成功');
    }

    public function getMenus(int $id)
    {
        $role = AdminRole::find($id);

        if (! $role) {
            return ApiResponse::error(40302, '角色不存在');
        }

        $menuIds = $role->menus()->pluck('admin_menus.id')->toArray();
        $allMenus = AdminMenu::orderBy('sort', 'asc')->get();

        return ApiResponse::success([
            'all_menus' => $allMenus,
            'selected_ids' => $menuIds,
        ]);
    }

    public function updateMenus(int $id, array $menuIds)
    {
        $role = AdminRole::find($id);

        if (! $role) {
            return ApiResponse::error(40302, '角色不存在');
        }

        $role->menus()->sync($menuIds);

        return ApiResponse::success(null, '菜单分配成功');
    }

    public function all()
    {
        $roles = AdminRole::where('status', 1)
            ->orderBy('sort', 'asc')
            ->get(['id', 'name', 'code', 'parent_id']);

        return ApiResponse::success($roles);
    }

    public function updateStatus(int $id, int $status)
    {
        $role = AdminRole::find($id);

        if (! $role) {
            return ApiResponse::error(40302, '角色不存在');
        }

        if ($role->code === 'super_admin' && $status === 0) {
            return ApiResponse::error(40303, '不能禁用超级管理员角色');
        }

        $role->update(['status' => $status]);

        return ApiResponse::success($role, $status === 1 ? '启用成功' : '禁用成功');
    }
}
