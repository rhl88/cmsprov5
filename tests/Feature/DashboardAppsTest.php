<?php

namespace Tests\Feature;

use App\Models\AdminMenu;
use App\Models\AdminRole;
use App\Models\AdminUser;
use App\Models\AppModel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DashboardAppsTest extends TestCase
{
    use RefreshDatabase;

    /**
     * 造一个已安装应用
     */
    private function createApp(string $appId, string $name, int $status): AppModel
    {
        return AppModel::create([
            'app_id' => $appId,
            'name' => $name,
            'description' => $name.'描述',
            'version' => '1.0.0',
            'author' => 'tester',
            'icon' => 'fa fa-cubes',
            'status' => $status,
        ]);
    }

    /**
     * 造一条后台菜单
     */
    private function createMenu(array $attributes): AdminMenu
    {
        return AdminMenu::create(array_merge([
            'parent_id' => 0,
            'name' => '菜单',
            'icon' => 'fa fa-list',
            'path' => '',
            'code' => '',
            'type' => 2,
            'visible' => 1,
            'sort' => 0,
            'status' => 1,
            'terminal_type' => 'admin',
        ], $attributes));
    }

    public function test_未登录访问返回401(): void
    {
        $this->getJson('/api/admin/dashboard/apps')->assertStatus(401);
    }

    public function test_超管返回启用应用及其全部目录与菜单且排除按钮(): void
    {
        $super = AdminUser::create([
            'username' => 'super',
            'password' => Hash::make('123456'),
            'name' => '超管',
        ]);
        $super->roles()->attach(AdminRole::create([
            'name' => '超级管理员',
            'code' => 'super_admin',
            'status' => 1,
        ])->id);

        $app = $this->createApp('cmspro.demo', '演示应用', 1);

        $directory = $this->createMenu([
            'name' => '演示管理',
            'code' => 'admin_demo',
            'type' => 1,
            'app_id' => $app->app_id,
        ]);

        $menu = $this->createMenu([
            'parent_id' => $directory->id,
            'name' => '演示列表',
            'path' => '/admin/demo/list',
            'code' => 'admin_demo_list',
            'type' => 2,
            'app_id' => $app->app_id,
        ]);

        $this->createMenu([
            'parent_id' => $directory->id,
            'name' => '删除按钮',
            'code' => 'admin_demo_delete',
            'type' => 3,
            'app_id' => $app->app_id,
        ]);

        $response = $this->actingAs($super, 'admin')->getJson('/api/admin/dashboard/apps');

        $response->assertOk();
        $response->assertJson(['code' => 0]);

        $data = $response->json('data');
        $this->assertCount(1, $data);
        $this->assertSame('cmspro.demo', $data[0]['app_id']);

        $menuIds = array_column($data[0]['menus'], 'id');
        $this->assertContains($directory->id, $menuIds, '目录节点应包含');
        $this->assertContains($menu->id, $menuIds, '菜单节点应包含');
        foreach ($data[0]['menus'] as $item) {
            $this->assertNotSame(3, $item['type'], '按钮类型菜单必须被排除');
        }
    }

    public function test_禁用应用不返回(): void
    {
        $super = AdminUser::create([
            'username' => 'super2',
            'password' => Hash::make('123456'),
            'name' => '超管2',
        ]);

        $this->createApp('cmspro.on', '启用应用', 1);
        $this->createApp('cmspro.off', '禁用应用', 2);
        $super->roles()->attach(AdminRole::create([
            'name' => '超级管理员',
            'code' => 'super_admin',
            'status' => 1,
        ])->id);

        $response = $this->actingAs($super, 'admin')->getJson('/api/admin/dashboard/apps');

        $appIds = array_column($response->json('data'), 'app_id');
        $this->assertContains('cmspro.on', $appIds);
        $this->assertNotContains('cmspro.off', $appIds);
    }

    public function test_非超管仅返回授权菜单并补全祖先目录(): void
    {
        $user = AdminUser::create([
            'username' => 'editor',
            'password' => Hash::make('123456'),
            'name' => '编辑',
        ]);

        $role = AdminRole::create([
            'name' => '演示角色',
            'code' => 'demo_editor',
            'status' => 1,
        ]);
        $user->roles()->attach($role->id);

        $app = $this->createApp('cmspro.demo', '演示应用', 1);

        $directory = $this->createMenu([
            'name' => '演示管理',
            'code' => 'admin_demo',
            'type' => 1,
            'app_id' => $app->app_id,
        ]);

        $grantedMenu = $this->createMenu([
            'parent_id' => $directory->id,
            'name' => '演示列表',
            'path' => '/admin/demo/list',
            'code' => 'admin_demo_list',
            'type' => 2,
            'app_id' => $app->app_id,
        ]);

        $otherMenu = $this->createMenu([
            'name' => '未授权菜单',
            'path' => '/admin/demo/other',
            'code' => 'admin_demo_other',
            'type' => 2,
            'app_id' => $app->app_id,
        ]);

        $role->menus()->attach($grantedMenu->id);

        $response = $this->actingAs($user, 'admin')->getJson('/api/admin/dashboard/apps');

        $response->assertOk();
        $data = $response->json('data');
        $this->assertCount(1, $data);

        $menuIds = array_column($data[0]['menus'], 'id');
        $this->assertContains($grantedMenu->id, $menuIds, '授权菜单应包含');
        $this->assertContains($directory->id, $menuIds, '祖先目录应被补全');
        $this->assertNotContains($otherMenu->id, $menuIds, '未授权菜单不应出现');
    }

    public function test_非超管无角色时应用菜单为空(): void
    {
        $user = AdminUser::create([
            'username' => 'lonely',
            'password' => Hash::make('123456'),
            'name' => '无角色',
        ]);

        $app = $this->createApp('cmspro.demo', '演示应用', 1);
        $this->createMenu([
            'name' => '演示列表',
            'path' => '/admin/demo/list',
            'code' => 'admin_demo_list',
            'type' => 2,
            'app_id' => $app->app_id,
        ]);

        $response = $this->actingAs($user, 'admin')->getJson('/api/admin/dashboard/apps');

        $response->assertOk();
        $data = $response->json('data');
        $this->assertCount(1, $data);
        $this->assertSame([], $data[0]['menus']);
    }

    public function test_应用按最后安装或最近更新时间降序排列(): void
    {
        $super = AdminUser::create([
            'username' => 'super3',
            'password' => Hash::make('123456'),
            'name' => '超管3',
        ]);
        $super->roles()->attach(AdminRole::create([
            'name' => '超级管理员',
            'code' => 'super_admin',
            'status' => 1,
        ])->id);

        $this->createApp('cmspro.old', '较早应用', 1);
        $this->createApp('cmspro.new', '较新应用', 1);

        // 直写时间列（绕过模型时间戳），构造与应用列表页一致的排序依据
        DB::table('apps')->where('app_id', 'cmspro.old')->update([
            'install_time' => '2026-01-01 00:00:00',
            'update_time' => '2026-01-02 00:00:00',
        ]);
        DB::table('apps')->where('app_id', 'cmspro.new')->update([
            'install_time' => '2026-06-01 00:00:00',
            'update_time' => '2026-06-02 00:00:00',
        ]);

        $response = $this->actingAs($super, 'admin')->getJson('/api/admin/dashboard/apps');

        $appIds = array_column($response->json('data'), 'app_id');
        $this->assertSame(['cmspro.new', 'cmspro.old'], $appIds, '最近安装/更新的应用应排在前面');
    }
}
