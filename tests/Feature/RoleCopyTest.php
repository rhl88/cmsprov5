<?php

namespace Tests\Feature;

use App\Models\AdminMenu;
use App\Models\AdminPermission;
use App\Models\AdminRole;
use App\Models\AdminUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * 角色复制：复制角色基础信息、权限与菜单，名称为新设置。
 */
class RoleCopyTest extends TestCase
{
    use RefreshDatabase;

    private AdminUser $super;

    protected function setUp(): void
    {
        parent::setUp();

        $this->super = AdminUser::create([
            'username' => 'superadmin',
            'password' => Hash::make('123456'),
            'name' => '超管',
            'status' => 1,
        ]);
        $superRole = AdminRole::create([
            'name' => '超级管理员',
            'code' => 'super_admin',
            'parent_id' => 0,
            'status' => 1,
        ]);
        $this->super->roles()->attach($superRole->id);
    }

    private function makeMenu(string $name, string $path, int $parentId, string $terminal = 'admin'): AdminMenu
    {
        return AdminMenu::create([
            'parent_id' => $parentId,
            'name' => $name,
            'path' => $path,
            'type' => 2,
            'visible' => 1,
            'sort' => 0,
            'status' => 1,
            'terminal_type' => $terminal,
        ]);
    }

    private function makePermission(string $code): AdminPermission
    {
        return AdminPermission::create([
            'name' => $code,
            'code' => $code,
            'module' => 'role',
            'status' => 1,
        ]);
    }

    public function test_复制角色会复制权限菜单并保存新名称与代码(): void
    {
        $root = $this->makeMenu('首页', '', 0);
        $dash = $this->makeMenu('首页', '/admin/dashboard', $root->id);
        $account = $this->makeMenu('我的账号', '/admin/account', $root->id);
        $users = $this->makeMenu('用户管理', '/admin/users', 0);
        $userMenu = $this->makeMenu('用户端', '/user/x', 0, 'user');

        $p1 = $this->makePermission('admin.role.index');
        $p2 = $this->makePermission('admin.role.update');

        $source = AdminRole::create([
            'name' => '运营角色',
            'code' => 'operator',
            'description' => '源角色描述',
            'parent_id' => 0,
            'sort' => 3,
            'status' => 1,
        ]);
        $source->permissions()->sync([$p1->id, $p2->id]);
        $source->menus()->sync([$users->id, $userMenu->id]);

        $this->actingAs($this->super, 'admin')->postJson('/api/admin/roles/' . $source->id . '/copy', [
            'name' => '运营角色副本',
            'code' => 'operator_copy',
        ])->assertOk()->assertJson(['code' => 0]);

        $copy = AdminRole::where('code', 'operator_copy')->firstOrFail();
        $this->assertSame('运营角色副本', $copy->name);
        $this->assertSame('源角色描述', $copy->description);
        $this->assertSame(0, (int) $copy->parent_id);
        $this->assertSame(3, (int) $copy->sort);
        $this->assertSame(1, (int) $copy->status->value);

        $this->assertEqualsCanonicalizing(
            [$p1->id, $p2->id],
            $copy->permissions()->pluck('admin_permissions.id')->map(fn ($id) => (int) $id)->all()
        );
        // 仅复制后台菜单，并自动包含必须菜单（首页、我的账号及父级），不包含用户端菜单
        $this->assertEqualsCanonicalizing(
            [$root->id, $dash->id, $account->id, $users->id],
            array_map('intval', $copy->menus()->pluck('admin_menus.id')->all())
        );
    }

    public function test_角色代码重复时复制失败(): void
    {
        AdminRole::create(['name' => '已有角色', 'code' => 'existing', 'parent_id' => 0, 'status' => 1]);
        $source = AdminRole::create(['name' => '源角色', 'code' => 'source', 'parent_id' => 0, 'status' => 1]);

        $this->actingAs($this->super, 'admin')->postJson('/api/admin/roles/' . $source->id . '/copy', [
            'name' => '副本',
            'code' => 'existing',
        ])->assertStatus(422);

        $this->assertSame(1, AdminRole::where('code', 'existing')->count());
    }

    public function test_角色不存在时复制返回业务错误(): void
    {
        $this->actingAs($this->super, 'admin')->postJson('/api/admin/roles/999999/copy', [
            'name' => '副本',
            'code' => 'ghost_copy',
        ])->assertOk()->assertJson(['code' => 40302]);
    }

    public function test_非超权账号不能复制自身角色(): void
    {
        $role = AdminRole::create(['name' => '主管', 'code' => 'manager', 'parent_id' => 0, 'status' => 1]);
        $role->permissions()->sync([AdminPermission::where('code', 'admin.role.copy')->firstOrFail()->id]);
        $user = AdminUser::create([
            'username' => 'manager1',
            'password' => Hash::make('123456'),
            'name' => '主管一号',
            'status' => 1,
        ]);
        $user->roles()->attach($role->id);

        $this->actingAs($user, 'admin')->postJson('/api/admin/roles/' . $role->id . '/copy', [
            'name' => '主管副本',
            'code' => 'manager_copy',
        ])->assertOk()->assertJson(['code' => 40303]);
    }
}