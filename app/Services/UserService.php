<?php

namespace App\Services;

use App\Apps\CmsproChildrehab\Models\AdminUserHospital;
use App\Http\Responses\ApiResponse;
use App\Models\AdminRole;
use App\Models\AdminUser;
use App\Models\AdminUserExtField;
use App\Models\AppModel;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class UserService
{
    public function index(array $params)
    {
        $query = AdminUser::query();

        // 层级权限过滤：非超权账号只能看到可管辖角色范围内的账号
        $currentUser = auth('admin')->user();
        if ($currentUser && ! $this->isSuperPrivileged($currentUser)) {
            $manageableRoleIds = $this->getManageableRoleIds($currentUser);
            if (empty($manageableRoleIds)) {
                // 无可管辖角色，返回空分页
                return ApiResponse::paginate(collect()->paginate($params['per_page'] ?? config('cmspro.pagination.per_page', 15)));
            }
            $query->whereHas('roles', function ($q) use ($manageableRoleIds) {
                $q->whereIn('admin_roles.id', $manageableRoleIds);
            });
        }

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

        if (isset($params['role_id']) && !empty($params['role_id'])) {
            $query->whereHas('roles', function ($q) use ($params) {
                $q->where('admin_roles.id', $params['role_id']);
            });
        }

        $perPage = $params['per_page'] ?? config('cmspro.pagination.per_page', 15);
        $users = $query->with('roles')->orderBy('id', 'desc')->paginate($perPage);

        return ApiResponse::paginate($users);
    }

    public function store(array $data)
    {
        // 用户创建前钩子：允许应用改写入库数据
        $data = $this->hookManager()->applyFilter('admin_user.before_create', $data);

        // 角色解析须在钩子之后：钩子可能改写 role_ids
        $roleIds = $this->resolveRoleIds($data);
        $operator = auth('admin')->user();

        // 越权校验前置到建用户之前，避免校验失败却已产生脏数据
        if ($roleIds !== null) {
            $denied = $this->assertRoleAssignable($roleIds, $operator);
            if ($denied !== null) {
                return $denied;
            }
        }

        $user = AdminUser::create([
            'username' => $data['username'],
            'password' => Hash::make($data['password']),
            'name' => $data['name'],
            'email' => $data['email'] ?? null,
            'phone' => $data['phone'] ?? null,
            'avatar' => $data['avatar'] ?? null,
            'status' => $data['status'] ?? 1,
        ]);

        if ($roleIds !== null) {
            $user->roles()->sync($this->computeFinalRoleIds($user, $roleIds, $operator));
            $this->clearUserPermissionCache($user->id);
        }

        // 保存扩展数据
        if (isset($data['ext_fields']) && is_array($data['ext_fields'])) {
            app(UserExtFieldService::class)->saveAdminUserExtData($user->id, $data['ext_fields']);
            // 同步医院绑定到关联表
            $this->syncHospitalBindings($user->id, $data['ext_fields']);
        }

        // 用户创建后钩子：所有写入完成后触发
        $this->hookManager()->doAction('admin_user.after_create', $user);

        return ApiResponse::success($user, '创建成功');
    }

    public function show(int $id)
    {
        $user = AdminUser::with('roles')->find($id);

        if (! $user) {
            return ApiResponse::error(40302, '用户不存在');
        }

        // 附加扩展数据
        $extService = app(UserExtFieldService::class);
        $user->ext_fields = $extService->getAdminUserExtData($id);

        return ApiResponse::success($user);
    }

    public function update(int $id, array $data)
    {
        $user = AdminUser::find($id);

        if (! $user) {
            return ApiResponse::error(40302, '用户不存在');
        }

        // 层级权限校验：非超权账号只能编辑可管辖范围内的账号
        $currentUser = auth('admin')->user();
        if ($currentUser && ! $this->isSuperPrivileged($currentUser)) {
            if (! $this->canManageUser($currentUser, $user)) {
                return ApiResponse::error(40303, '无权编辑该用户（超出管辖范围）');
            }
        }

        // 角色越权校验前置到写库之前
        $roleIds = $this->resolveRoleIds($data);
        if ($roleIds !== null) {
            $denied = $this->assertRoleAssignable($roleIds, $currentUser);
            if ($denied !== null) {
                return $denied;
            }
        }

        $updateData = [
            'name' => $data['name'],
            'username' => $data['username'] ?? $user->username,
            'email' => $data['email'] ?? null,
            'phone' => $data['phone'] ?? null,
            'avatar' => $data['avatar'] ?? null,
        ];

        if (isset($data['password']) && ! empty($data['password'])) {
            $updateData['password'] = Hash::make($data['password']);
        }

        $user->update($updateData);

        if ($roleIds !== null) {
            $user->roles()->sync($this->computeFinalRoleIds($user, $roleIds, $currentUser));
            $this->clearUserPermissionCache($id);
        }

        // 保存扩展数据
        if (isset($data['ext_fields']) && is_array($data['ext_fields'])) {
            app(UserExtFieldService::class)->saveAdminUserExtData($id, $data['ext_fields']);
            // 同步医院绑定到关联表
            $this->syncHospitalBindings($id, $data['ext_fields']);
        }

        // 用户更新后钩子：所有写入完成后触发
        $this->hookManager()->doAction('admin_user.after_update', $user);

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

        // 层级权限校验：非超权账号只能删除可管辖范围内的账号
        $currentUser = auth('admin')->user();
        if ($currentUser && ! $this->isSuperPrivileged($currentUser)) {
            if (! $this->canManageUser($currentUser, $user)) {
                return ApiResponse::error(40303, '无权删除该用户（超出管辖范围）');
            }
        }

        // 用户删除前钩子：允许应用做关联校验或备份
        $this->hookManager()->doAction('admin_user.before_delete', $user);

        $user->roles()->detach();
        $user->delete();
        $this->clearUserPermissionCache($id);

        // 用户删除后钩子：用于级联清理
        $this->hookManager()->doAction('admin_user.after_delete', $user);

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

        // 层级权限校验：非超权账号只能操作可管辖范围内的账号
        $currentUser = auth('admin')->user();
        if ($currentUser && ! $this->isSuperPrivileged($currentUser)) {
            if (! $this->canManageUser($currentUser, $user)) {
                return ApiResponse::error(40303, '无权操作该用户（超出管辖范围）');
            }
        }

        $user->update(['status' => $status]);

        // 用户状态变更钩子：用于联动业务状态
        $this->hookManager()->doAction('admin_user.status_changed', $user, $status);

        return ApiResponse::success($user, $status === 1 ? '启用成功' : '禁用成功');
    }

    public function resetPassword(int $id, string $password)
    {
        $user = AdminUser::find($id);

        if (! $user) {
            return ApiResponse::error(40302, '用户不存在');
        }

        // 层级权限校验：非超权账号只能重置可管辖范围内的账号密码
        $currentUser = auth('admin')->user();
        if ($currentUser && ! $this->isSuperPrivileged($currentUser)) {
            if (! $this->canManageUser($currentUser, $user)) {
                return ApiResponse::error(40303, '无权重置该用户密码（超出管辖范围）');
            }
        }

        $user->update([
            'password' => Hash::make($password),
            'password_changed_at' => now(),
        ]);

        // 用户密码重置钩子：用于通知用户或联动单点登录失效
        $this->hookManager()->doAction('admin_user.password_reset', $user);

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

        // 层级权限校验：非超权账号只能删除可管辖范围内的账号
        $currentUser = auth('admin')->user();
        if ($currentUser && ! $this->isSuperPrivileged($currentUser)) {
            $unmanageableUsers = AdminUser::whereIn('id', $ids)->get()
                ->filter(function ($user) use ($currentUser) {
                    return ! $this->canManageUser($currentUser, $user);
                });
            if ($unmanageableUsers->isNotEmpty()) {
                return ApiResponse::error(40303, '存在超出管辖范围的用户，无法删除');
            }
        }

        // 批量删除前先加载所有待删用户，避免事务内 delete 后 after_delete 拿不到对象
        $users = AdminUser::whereIn('id', $ids)->get();

        DB::transaction(function () use ($users) {
            foreach ($users as $user) {
                // 用户删除前钩子：与单条 destroy 保持一致
                $this->hookManager()->doAction('admin_user.before_delete', $user);
                $user->roles()->detach();
                $user->delete();
                $this->clearUserPermissionCache($user->id);
            }
        });

        // 用户删除后钩子：事务提交后触发，用于级联清理
        foreach ($users as $user) {
            $this->hookManager()->doAction('admin_user.after_delete', $user);
        }

        return ApiResponse::success(null, '批量删除成功');
    }

    /**
     * 同步医院绑定到 admin_user_hospitals 关联表
     *
     * 当 ext_fields 中包含 hospital_id 时，将其同步到关联表，
     * 确保用户表单和医院管理页面的绑定数据一致。
     *
     * 关联表由 CmsproChildrehab 应用提供：应用未安装（模型类缺失）
     * 或迁移未执行（数据表缺失）时静默跳过同步，不阻断用户新增/编辑主流程。
     * 应用已安装但未启用时同样跳过，保留关联表中的历史绑定不被覆盖或清空。
     *
     * @param int $adminUserId
     * @param array $extFields
     */
    protected function syncHospitalBindings(int $adminUserId, array $extFields): void
    {
        if (!isset($extFields['hospital_id'])) {
            return;
        }

        if (! $this->isHospitalFieldAppEnabled()) {
            return;
        }

        if (! class_exists(AdminUserHospital::class)) {
            return;
        }

        if (! Schema::hasTable((new AdminUserHospital())->getTable())) {
            return;
        }

        $hospitalIds = $extFields['hospital_id'];
        if (!is_array($hospitalIds)) {
            $hospitalIds = $hospitalIds ? [$hospitalIds] : [];
        }

        // 过滤无效值
        $hospitalIds = array_filter(array_map('intval', $hospitalIds), function ($id) {
            return $id > 0;
        });

        // 删除旧的绑定
        AdminUserHospital::where('admin_user_id', $adminUserId)->delete();

        // 插入新绑定
        if (!empty($hospitalIds)) {
            $now = now();
            $rows = [];
            foreach ($hospitalIds as $hospitalId) {
                $rows[] = [
                    'admin_user_id' => $adminUserId,
                    'hospital_id' => $hospitalId,
                    'create_time' => $now,
                    'update_time' => $now,
                ];
            }
            AdminUserHospital::insertOrIgnore($rows);
        }
    }

    /**
     * 判断 hospital_id 扩展字段所属应用是否已启用
     *
     * app_id 从字段定义反查，避免在框架代码中硬编码应用标识。
     * 字段未设置 app_id（框架自有字段）或字段未定义时视为允许同步；
     * 判定基准与 UserExtFieldService::filterByEnabledApp() 一致，仅 AppStatus::ENABLED 为启用。
     */
    private function isHospitalFieldAppEnabled(): bool
    {
        $appId = AdminUserExtField::where('field_name', 'hospital_id')->value('app_id');
        if (empty($appId)) {
            return true;
        }

        return AppModel::enabled()->where('app_id', $appId)->exists();
    }

    // ============ 角色分配辅助方法 ============

    /**
     * 解析本次请求的目标角色 ID 集合
     *
     * 契约（见设计规格 4.2）：role_ids 优先，role_id 作为遗留兼容降级；
     * 两者均不存在时返回 null，表示「本次请求完全不触碰角色关系」。
     * 空数组是有效值，表示「清空管辖范围内的角色」。
     *
     * @param array $data 请求数据（store 场景下为钩子改写后的数据）
     * @return int[]|null
     */
    private function resolveRoleIds(array $data): ?array
    {
        if (array_key_exists('role_ids', $data)) {
            $raw = $data['role_ids'];
        } elseif (array_key_exists('role_id', $data)) {
            $raw = ($data['role_id'] === null || $data['role_id'] === '') ? [] : [$data['role_id']];
        } else {
            return null;
        }

        if (! is_array($raw)) {
            $raw = [$raw];
        }

        // 清洗无效 ID：写法对齐 syncHospitalBindings()
        $ids = array_filter(array_map('intval', $raw), function ($id) {
            return $id > 0;
        });

        return array_values(array_unique($ids));
    }

    /**
     * 校验角色分配是否越权
     *
     * 两道防线（见设计规格 4.3）：
     *   1. 显式 super_admin 检查——不依赖层级数据正确性，作为纵深防御；
     *   2. 子集校验——提交的角色必须全部落在操作者可管辖范围内，为主防线。
     * 超权账号（id=1 或持有 super_admin 角色）不受限制，可为他人分配超管角色。
     *
     * @param int[] $roleIds 已完成清洗的目标角色 ID
     * @param AdminUser|null $operator 操作者；为 null 时（如控制台调用）跳过校验
     * @return array|null 校验失败返回错误响应数组，通过返回 null
     */
    private function assertRoleAssignable(array $roleIds, ?AdminUser $operator): ?array
    {
        if (empty($roleIds) || ! $operator || $this->isSuperPrivileged($operator)) {
            return null;
        }

        $hasSuperAdmin = AdminRole::whereIn('id', $roleIds)
            ->where('code', 'super_admin')
            ->exists();
        if ($hasSuperAdmin) {
            return ApiResponse::error(40303, '无权分配超级管理员角色');
        }

        $manageableRoleIds = array_map('intval', $this->getManageableRoleIds($operator));
        $exceeded = array_diff($roleIds, $manageableRoleIds);
        if (! empty($exceeded)) {
            return ApiResponse::error(40303, '存在超出您管辖范围的角色，无法分配');
        }

        return null;
    }

    /**
     * 差量计算最终角色集合（设计规格 4.1 方案 A）
     *
     * 核心规则：操作者管辖范围外的角色原样保留，范围内的角色以提交值为准。
     * 由此修复「编辑用户时静默丢失管辖外角色」缺陷（设计规格 3.1）。
     * 超权账号无管辖边界，直接采用提交值。
     *
     * @param AdminUser $target 被操作的目标用户
     * @param int[] $submittedIds 已通过越权校验的提交角色 ID
     * @param AdminUser|null $operator 操作者；为 null 时视为无管辖边界
     * @return int[]
     */
    private function computeFinalRoleIds(AdminUser $target, array $submittedIds, ?AdminUser $operator): array
    {
        if (! $operator || $this->isSuperPrivileged($operator)) {
            return $submittedIds;
        }

        $currentIds = $target->roles()
            ->pluck('admin_roles.id')
            ->map(fn ($id) => (int) $id)
            ->all();
        $manageableRoleIds = array_map('intval', $this->getManageableRoleIds($operator));

        // 范围外：保留；范围内：采纳提交值
        $preserved = array_diff($currentIds, $manageableRoleIds);
        $accepted = array_intersect($submittedIds, $manageableRoleIds);

        return array_values(array_unique(array_merge($preserved, $accepted)));
    }

    /**
     * 清理指定用户的权限缓存
     *
     * CheckPermission 中间件将权限缓存于 user:{id}:permissions（TTL 默认 3600 秒），
     * 角色变更后必须主动失效，否则权限最长 1 小时才生效。
     * 逻辑参照 RoleService::clearRoleUsersPermissionCache()。
     */
    private function clearUserPermissionCache(int $userId): void
    {
        Cache::forget("user:{$userId}:permissions");
    }

    // ============ 层级权限辅助方法（与 RoleService 对齐） ============

    /**
     * 判断当前用户是否为超权账号（不受任何限制）
     * 双重保护：
     *   1. id=1 的安装账号（防止 super_admin 角色被误操作后还能兜底）
     *   2. 拥有 super_admin 角色的用户（正常业务场景）
     */
    private function isSuperPrivileged(AdminUser $user): bool
    {
        return $user->id === 1 || $user->isSuperAdmin();
    }

    /**
     * 获取指定角色分支下的所有子角色ID（递归）
     */
    private function getSubRoleIds(int $roleId): array
    {
        $ids = [];
        $children = AdminRole::where('parent_id', $roleId)->pluck('id');
        foreach ($children as $childId) {
            $ids[] = $childId;
            $ids = array_merge($ids, $this->getSubRoleIds($childId));
        }
        return $ids;
    }

    /**
     * 获取指定角色的完整分支ID列表（自身 + 所有子孙）
     */
    private function getBranchRoleIds(int $roleId): array
    {
        return array_merge([$roleId], $this->getSubRoleIds($roleId));
    }

    /**
     * 获取非超权用户可管辖的角色ID列表（自身角色 + 其所有子孙分支）
     *
     * 注：public 以供 UserResource 计算 can_manage 字段复用
     */
    public function getManageableRoleIds(AdminUser $user): array
    {
        $userRoles = $user->roles;
        $manageableIds = [];
        foreach ($userRoles as $role) {
            $manageableIds = array_merge($manageableIds, $this->getBranchRoleIds($role->id));
        }
        return array_unique($manageableIds);
    }

    /**
     * 判断当前用户是否可以管理目标用户
     *
     * 规则：目标用户必须拥有至少一个在当前用户可管辖范围内的角色
     *
     * @param AdminUser $currentUser 当前登录用户
     * @param AdminUser $targetUser  目标用户
     */
    private function canManageUser(AdminUser $currentUser, AdminUser $targetUser): bool
    {
        $manageableRoleIds = $this->getManageableRoleIds($currentUser);
        if (empty($manageableRoleIds)) {
            return false;
        }

        // 目标用户拥有至少一个可管辖角色即视为可管理
        return $targetUser->roles()
            ->whereIn('admin_roles.id', $manageableRoleIds)
            ->exists();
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
