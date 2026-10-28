<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * 用户中心菜单打开方式回归测试
 *
 * 验证 /api/user/menus.json 输出的 openType 与后台（admin）保持一致：
 * 支持 _iframe-嵌套网页（默认）、_component-路由模式、_blank-新建窗口、_layer-弹窗网页，
 * 非法值回退 _iframe；顶级菜单与子级菜单均按 open_type 透传。
 */
class UserMenuOpenTypeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // 清空迁移（2026_05_28_000002_add_user_terminal）预置的用户中心菜单，
        // 避免预置数据干扰基于下标的断言
        DB::table('admin_menus')->delete();
    }

    /**
     * 创建启用状态的前台用户（系统自定义 users 表，不适用默认 UserFactory）
     */
    private function createFrontUser(): User
    {
        return User::create([
            'username' => 'menuuser',
            'email'    => 'menuuser@example.com',
            'password' => Hash::make('secret123'),
            'status'   => 1,
        ]);
    }

    /**
     * 插入一条菜单记录并返回 id（默认为用户中心终端的顶级可点击菜单）
     */
    private function insertMenu(array $overrides = []): int
    {
        $row = array_merge([
            'parent_id'     => 0,
            'name'          => '测试菜单',
            'path'          => '/user/test-page',
            'open_type'     => '_iframe',
            'type'          => 2,
            'visible'       => 1,
            'sort'          => 0,
            'status'        => 1,
            'terminal_type' => 'user',
        ], $overrides);

        return DB::table('admin_menus')->insertGetId($row);
    }

    public function test_顶级菜单按打开方式透传(): void
    {
        $user = $this->createFrontUser();

        $this->insertMenu(['name' => '嵌套网页', 'open_type' => '_iframe', 'sort' => 1]);
        $this->insertMenu(['name' => '路由模式', 'open_type' => '_component', 'sort' => 2]);
        $this->insertMenu(['name' => '新建窗口', 'open_type' => '_blank', 'sort' => 3]);
        $this->insertMenu(['name' => '弹窗网页', 'open_type' => '_layer', 'sort' => 4]);

        $this->actingAs($user, 'web')
            ->getJson('/api/user/menus.json')
            ->assertOk()
            ->assertJsonPath('0.openType', '_iframe')
            ->assertJsonPath('0.href', '/user/test-page')
            ->assertJsonPath('1.openType', '_component')
            ->assertJsonPath('2.openType', '_blank')
            ->assertJsonPath('3.openType', '_layer');
    }

    public function test_子级菜单按打开方式透传(): void
    {
        $user = $this->createFrontUser();

        $parentId = $this->insertMenu(['name' => '个人设置', 'type' => 1, 'path' => null, 'sort' => 1]);
        $this->insertMenu(['name' => '弹窗子页', 'parent_id' => $parentId, 'open_type' => '_layer', 'sort' => 2]);

        $this->actingAs($user, 'web')
            ->getJson('/api/user/menus.json')
            ->assertOk()
            ->assertJsonPath('0.type', 0)
            ->assertJsonPath('0.children.0.openType', '_layer')
            ->assertJsonPath('0.children.0.href', '/user/test-page');
    }

    public function test_打开方式非法值回退嵌套网页(): void
    {
        $user = $this->createFrontUser();

        $this->insertMenu(['name' => '非法方式', 'open_type' => '_modal', 'sort' => 1]);

        $this->actingAs($user, 'web')
            ->getJson('/api/user/menus.json')
            ->assertOk()
            ->assertJsonPath('0.openType', '_iframe');
    }

    public function test_未配置路径的菜单不输出打开方式(): void
    {
        $user = $this->createFrontUser();

        $this->insertMenu(['name' => '无路径菜单', 'type' => 2, 'path' => null, 'sort' => 1]);

        $response = $this->actingAs($user, 'web')->getJson('/api/user/menus.json');

        $response->assertOk();
        $this->assertArrayNotHasKey('openType', $response->json('0'));
        $this->assertArrayNotHasKey('href', $response->json('0'));
    }

    public function test_仅返回用户中心终端菜单(): void
    {
        $user = $this->createFrontUser();

        $this->insertMenu(['name' => '用户菜单', 'sort' => 1]);
        $this->insertMenu(['name' => '后台菜单', 'terminal_type' => 'admin', 'sort' => 2]);

        $this->actingAs($user, 'web')
            ->getJson('/api/user/menus.json')
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.title', '用户菜单');
    }
}
