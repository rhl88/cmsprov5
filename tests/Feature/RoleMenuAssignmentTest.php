<?php

namespace Tests\Feature;

use App\Models\AdminMenu;
use App\Models\AdminRole;
use App\Models\AdminUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * 角色分配菜单：只分配后台终端菜单，新角色默认勾选必须菜单（首页、我的账号）。
 */
class RoleMenuAssignmentTest extends TestCase
{
    use RefreshDatabase;

    private AdminUser $super;

    private AdminMenu $rootHome;

    private AdminMenu $dashboard;

    private AdminMenu $account;

    private AdminMenu $users;

    private AdminMenu $userTerminal;

    private AdminMenu $homeTerminal;

    protected function setUp(): void
    {
        parent::setUp();

        $this->super = AdminUser::create([
            'username' => 'superadmin',
            'password' => Hash::make('123456'),
            'name' => '超管',
            'status' => 1,
        ]);

        $this->rootHome = $this->createMenu('首页', '', 1, 0, 'admin');
        $this->dashboard = $this->createMenu('首页', '/admin/dashboard', 2, $this->rootHome->id, 'admin');
        $this->account = $this->createMenu('我的账号', '/admin/account', 2, $this->rootHome->id, 'admin');
        $this->users = $this->createMenu('用户管理', '/admin/users', 2, 0, 'admin');
        $this->userTerminal = $this->createMenu('我的地图', '/user/cmspro/maps/markers', 1, 0, 'user');
        $this->homeTerminal = $this->createMenu('地图展示', '/cmspro-maps', 2, 0, 'home');
    }

    private function createMenu(string $name, string $path, int $type, int $parentId, string $terminal): AdminMenu
    {
        return AdminMenu::create([
            'parent_id'     => $parentId,
            'name'          => $name,
            'path'          => $path,
            'type'          => $type,
            'visible'       => 1,
            'sort'          => 0,
            'status'        => 1,
            'terminal_type' => $terminal,
        ]);
    }

    private function requiredIds(): array
    {
        return [$this->rootHome->id, $this->dashboard->id, $this->account->id];
    }

    /** 新建角色自动拥有必须菜单（含父级目录），不包含前台 / 用户端菜单。 */
    public function test_新建角色默认分配必须菜单且仅限后台菜单(): void
    {
        $res = $this->actingAs($this->super, 'admin')->postJson('/api/admin/roles', [
            'name' => '普通角色',
            'code' => 'normal_role',
            'parent_id' => 0,
        ])->assertOk()->assertJson(['code' => 0]);

        $role = AdminRole::where('code', 'normal_role')->firstOrFail();
        $this->assertEqualsCanonicalizing($this->requiredIds(), $role->menus()->pluck('admin_menus.id')->map(fn ($id) => (int) $id)->all());
    }

    /** 分配菜单接口只返回后台终端菜单；新角色默认勾选首页、我的账号（含父级）。 */
    public function test_分配菜单只返回后台菜单且默认勾选必须菜单(): void
    {
        $role = AdminRole::create(['name' => '新角色', 'code' => 'new_role', 'parent_id' => 0, 'status' => 1]);

        $res = $this->actingAs($this->super, 'admin')->getJson('/api/admin/roles/' . $role->id . '/menus')
            ->assertOk()
            ->assertJson(['code' => 0]);

        $allIds = collect($res->json('data.all_menus'))->pluck('id')->map(fn ($id) => (int) $id)->all();
        $this->assertEqualsCanonicalizing(
            [$this->rootHome->id, $this->dashboard->id, $this->account->id, $this->users->id],
            $allIds
        );
        $this->assertNotContains($this->userTerminal->id, $allIds);
        $this->assertNotContains($this->homeTerminal->id, $allIds);

        $selected = array_map('intval', $res->json('data.selected_ids'));
        $this->assertEqualsCanonicalizing($this->requiredIds(), $selected);
    }

    /** 保存菜单时过滤掉用户端 / 前台菜单，并始终保留必须菜单。 */
    public function test_保存菜单过滤非后台菜单并保留必须菜单(): void
    {
        $role = AdminRole::create(['name' => '测试角色', 'code' => 'save_role', 'parent_id' => 0, 'status' => 1]);

        $this->actingAs($this->super, 'admin')->putJson('/api/admin/roles/' . $role->id . '/menus', [
            'menu_ids' => [$this->users->id, $this->userTerminal->id, $this->homeTerminal->id],
        ])->assertOk()->assertJson(['code' => 0]);

        $saved = $role->menus()->pluck('admin_menus.id')->map(fn ($id) => (int) $id)->all();
        $this->assertEqualsCanonicalizing(
            array_merge($this->requiredIds(), [$this->users->id]),
            $saved
        );
        $this->assertNotContains($this->userTerminal->id, $saved);
        $this->assertNotContains($this->homeTerminal->id, $saved);
    }

    /** 分配菜单页面脚本仅渲染后台菜单并按数字 ID 匹配默认勾选。 */
    public function test_分配菜单视图按后台终端过滤并兼容数字勾选(): void
    {
        $html = (string) file_get_contents(resource_path('views/admin/role/menus.blade.php'));

        $this->assertStringContainsString("m.terminal_type === 'admin'", $html);
        $this->assertStringContainsString('selectedIds.indexOf(Number(item.id)) > -1', $html);
    }
}