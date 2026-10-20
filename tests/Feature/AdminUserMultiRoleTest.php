<?php

namespace Tests\Feature;

use App\Models\AdminPermission;
use App\Models\AdminRole;
use App\Models\AdminUser;
use App\Services\UserService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * 管理员用户多角色分配测试
 *
 * 覆盖 docs/superpowers/specs/2026-10-20-admin-user-multi-role-design.md 第六章 T1-T12。
 *
 * 角色层级夹具：
 *   super_admin（顶级）
 *   dept_a（顶级）
 *     ├─ dept_a1
 *     └─ dept_a2
 *   dept_b（顶级）
 *
 * 操作者夹具：
 *   $this->super     id=1，命中 UserService::isSuperPrivileged() 的 id===1 分支（超权）
 *   $this->operatorA id=2，仅拥有 dept_a，可管辖 [dept_a, dept_a1, dept_a2]
 */
class AdminUserMultiRoleTest extends TestCase
{
    use RefreshDatabase;

    private AdminUser $super;

    private AdminUser $operatorA;

    /** @var array<string, AdminRole> 角色夹具，键为简写（super/a/a1/a2/b） */
    private array $role;

    protected function setUp(): void
    {
        parent::setUp();

        // 必须最先创建两个用户，确保 super 拿到 id=1
        $this->super = $this->createUser('superadmin');
        $this->operatorA = $this->createUser('operator_a');

        $this->role['super'] = $this->createRole('超级管理员', 'super_admin');
        $this->role['a'] = $this->createRole('A 部门', 'dept_a');
        $this->role['a1'] = $this->createRole('A1 组', 'dept_a1', $this->role['a']->id);
        $this->role['a2'] = $this->createRole('A2 组', 'dept_a2', $this->role['a']->id);
        $this->role['b'] = $this->createRole('B 部门', 'dept_b');

        $this->super->roles()->attach($this->role['super']->id);
        $this->operatorA->roles()->attach($this->role['a']->id);
    }

    private function createUser(string $username): AdminUser
    {
        return AdminUser::create([
            'username' => $username,
            'password' => Hash::make('123456'),
            'name' => $username,
        ]);
    }

    private function createRole(string $name, string $code, ?int $parentId = null): AdminRole
    {
        return AdminRole::create([
            'name' => $name,
            'code' => $code,
            'parent_id' => $parentId,
            'status' => 1,
        ]);
    }

    private function createPermission(string $code): AdminPermission
    {
        return AdminPermission::create([
            'name' => $code,
            'code' => $code,
            'status' => 1,
        ]);
    }

    /**
     * 创建目标用户并绑定指定角色
     *
     * @param string[] $roleKeys 角色夹具简写数组
     */
    private function createTarget(string $username, array $roleKeys): AdminUser
    {
        $user = $this->createUser($username);
        foreach ($roleKeys as $key) {
            $user->roles()->attach($this->role[$key]->id);
        }

        return $user;
    }

    /** 读取用户当前角色 ID 集合（升序，int 类型，便于直接断言） */
    private function roleIdsOf(AdminUser $user): array
    {
        return $user->roles()
            ->orderBy('admin_roles.id')
            ->pluck('admin_roles.id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    /**
     * T1：超权账号为用户分配多个角色，权限取并集
     */
    public function test_super_privileged_can_assign_multiple_roles_and_permissions_union(): void
    {
        $permUser = $this->createPermission('user.list');
        $permRole = $this->createPermission('role.list');
        $this->role['a1']->permissions()->attach($permUser->id);
        $this->role['a2']->permissions()->attach($permRole->id);

        $response = $this->actingAs($this->super, 'admin')->postJson('/api/admin/users', [
            'username' => 'multi_user',
            'password' => '123456',
            'name' => '多角色用户',
            'role_ids' => [$this->role['a1']->id, $this->role['a2']->id],
        ]);

        $response->assertOk();
        $response->assertJson(['code' => 0]);

        $created = AdminUser::where('username', 'multi_user')->first();
        $this->assertNotNull($created);
        $this->assertEquals(
            [$this->role['a1']->id, $this->role['a2']->id],
            $this->roleIdsOf($created)
        );
        $this->assertEqualsCanonicalizing(['user.list', 'role.list'], $created->getAllPermissions());
    }

    /**
     * T2：差量同步保留管辖范围外的角色（规格 3.1 的核心缺陷）
     */
    public function test_update_preserves_roles_outside_operator_scope(): void
    {
        // operatorA 管辖 dept_a 分支；目标同时拥有 a1（范围内）与 b（范围外）
        $target = $this->createTarget('target_t2', ['a1', 'b']);

        $response = $this->actingAs($this->operatorA, 'admin')->putJson("/api/admin/users/{$target->id}", [
            'username' => 'target_t2',
            'name' => '目标用户',
            'role_ids' => [$this->role['a1']->id],
        ]);

        $response->assertOk();
        $response->assertJson(['code' => 0]);
        $this->assertEquals(
            [$this->role['a1']->id, $this->role['b']->id],
            $this->roleIdsOf($target->refresh())
        );
    }

    /**
     * T3：差量同步在管辖范围内正常增删
     */
    public function test_update_replaces_roles_within_operator_scope(): void
    {
        $target = $this->createTarget('target_t3', ['a1']);

        $response = $this->actingAs($this->operatorA, 'admin')->putJson("/api/admin/users/{$target->id}", [
            'username' => 'target_t3',
            'name' => '目标用户',
            'role_ids' => [$this->role['a2']->id],
        ]);

        $response->assertOk();
        $response->assertJson(['code' => 0]);
        $this->assertEquals([$this->role['a2']->id], $this->roleIdsOf($target->refresh()));
    }

    /**
     * T4：越权分配被拒绝，数据库无变更
     */
    public function test_update_rejects_roles_outside_operator_scope(): void
    {
        $target = $this->createTarget('target_t4', ['a1']);
        $before = $this->roleIdsOf($target);

        $response = $this->actingAs($this->operatorA, 'admin')->putJson("/api/admin/users/{$target->id}", [
            'username' => 'target_t4',
            'name' => '目标用户',
            'role_ids' => [$this->role['a1']->id, $this->role['b']->id],
        ]);

        $response->assertOk();
        $response->assertJson(['code' => 40303]);
        $this->assertEquals($before, $this->roleIdsOf($target->refresh()));
    }

    /**
     * T5：非超权账号分配 super_admin 被拒绝（规格 4.3 的纵深防御）
     */
    public function test_non_super_privileged_cannot_assign_super_admin_role(): void
    {
        $target = $this->createTarget('target_t5', ['a1']);
        $before = $this->roleIdsOf($target);

        $response = $this->actingAs($this->operatorA, 'admin')->putJson("/api/admin/users/{$target->id}", [
            'username' => 'target_t5',
            'name' => '目标用户',
            'role_ids' => [$this->role['super']->id],
        ]);

        $response->assertOk();
        $response->assertJson(['code' => 40303]);
        $this->assertEquals($before, $this->roleIdsOf($target->refresh()));
    }

    /**
     * T6：超权账号可为他人分配 super_admin（正常业务需求，不禁止）
     */
    public function test_super_privileged_can_assign_super_admin_role(): void
    {
        $target = $this->createTarget('target_t6', ['a1']);

        $response = $this->actingAs($this->super, 'admin')->putJson("/api/admin/users/{$target->id}", [
            'username' => 'target_t6',
            'name' => '目标用户',
            'role_ids' => [$this->role['super']->id],
        ]);

        $response->assertOk();
        $response->assertJson(['code' => 0]);
        $this->assertEquals([$this->role['super']->id], $this->roleIdsOf($target->refresh()));
    }

    /**
     * T7：role_ids 为空数组时清空管辖范围内角色，范围外保留
     */
    public function test_empty_role_ids_clears_only_roles_within_scope(): void
    {
        $target = $this->createTarget('target_t7', ['a1', 'b']);

        $response = $this->actingAs($this->operatorA, 'admin')->putJson("/api/admin/users/{$target->id}", [
            'username' => 'target_t7',
            'name' => '目标用户',
            'role_ids' => [],
        ]);

        $response->assertOk();
        $response->assertJson(['code' => 0]);
        $this->assertEquals([$this->role['b']->id], $this->roleIdsOf($target->refresh()));
    }

    /**
     * T8：role_id 兼容降级，等效于单元素 role_ids
     */
    public function test_legacy_role_id_falls_back_to_single_element_array(): void
    {
        $target = $this->createTarget('target_t8', ['a1']);

        $response = $this->actingAs($this->operatorA, 'admin')->putJson("/api/admin/users/{$target->id}", [
            'username' => 'target_t8',
            'name' => '目标用户',
            'role_id' => $this->role['a2']->id,
        ]);

        $response->assertOk();
        $response->assertJson(['code' => 0]);
        $this->assertEquals([$this->role['a2']->id], $this->roleIdsOf($target->refresh()));
    }

    /**
     * T9：role_id 与 role_ids 均不传时完全不触碰角色关系
     */
    public function test_missing_role_fields_leaves_relations_untouched(): void
    {
        $target = $this->createTarget('target_t9', ['a1', 'b']);
        $before = $this->roleIdsOf($target);

        $response = $this->actingAs($this->super, 'admin')->putJson("/api/admin/users/{$target->id}", [
            'username' => 'target_t9',
            'name' => '目标用户改名',
        ]);

        $response->assertOk();
        $response->assertJson(['code' => 0]);
        $this->assertEquals($before, $this->roleIdsOf($target->refresh()));
        $this->assertEquals('目标用户改名', $target->refresh()->name);
    }

    /**
     * T10：角色变更后权限缓存被清理（规格 3.2）
     */
    public function test_permission_cache_is_cleared_after_role_change(): void
    {
        $target = $this->createTarget('target_t10', ['a1']);
        $cacheKey = "user:{$target->id}:permissions";
        Cache::put($cacheKey, ['user.list'], 600);
        $this->assertTrue(Cache::has($cacheKey));

        $response = $this->actingAs($this->operatorA, 'admin')->putJson("/api/admin/users/{$target->id}", [
            'username' => 'target_t10',
            'name' => '目标用户',
            'role_ids' => [$this->role['a2']->id],
        ]);

        $response->assertOk();
        $response->assertJson(['code' => 0]);
        $this->assertFalse(Cache::has($cacheKey));
    }

    /**
     * T11：不存在的角色 ID 被 FormRequest 的 role_ids.*.exists 规则拦截
     */
    public function test_nonexistent_role_id_is_rejected_by_form_request(): void
    {
        $target = $this->createTarget('target_t11', ['a1']);
        $before = $this->roleIdsOf($target);

        $response = $this->actingAs($this->super, 'admin')->putJson("/api/admin/users/{$target->id}", [
            'username' => 'target_t11',
            'name' => '目标用户',
            'role_ids' => [$this->role['a1']->id, 99999],
        ]);

        $response->assertStatus(422);
        $this->assertEquals($before, $this->roleIdsOf($target->refresh()));
    }

    /**
     * T12：直接调用 Service 时，无效 ID 被清洗（绕过 FormRequest 的纵深防御）
     *
     * role_ids.*.exists 会在 HTTP 层拦下 0 / -1，故本用例只能直接调 Service 验证。
     */
    public function test_service_strips_invalid_role_ids(): void
    {
        $target = $this->createTarget('target_t12', ['a1']);
        $this->actingAs($this->super, 'admin');

        $result = app(UserService::class)->update($target->id, [
            'username' => 'target_t12',
            'name' => '目标用户',
            'role_ids' => [$this->role['a2']->id, 0, -1],
        ]);

        $this->assertEquals(0, $result['code']);
        $this->assertEquals([$this->role['a2']->id], $this->roleIdsOf($target->refresh()));
    }
}
