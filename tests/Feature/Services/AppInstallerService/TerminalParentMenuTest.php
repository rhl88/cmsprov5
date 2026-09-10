<?php

namespace Tests\Feature\Services\AppInstallerService;

use App\Http\Controllers\Api\AppController;
use App\Models\AdminMenu;
use App\Services\AppInstallerService;
use App\Services\HookManager;
use App\Services\AppMarketService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Tests\TestCase;

class TerminalParentMenuTest extends TestCase
{
    use RefreshDatabase;

    private AppInstallerService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $hookManager = $this->createMock(HookManager::class);
        $marketService = $this->createMock(AppMarketService::class);
        $this->service = new AppInstallerService($hookManager, $marketService);
    }

    private function callRegisterMenus(array $manifest): void
    {
        $method = new \ReflectionMethod($this->service, 'registerMenus');
        $method->setAccessible(true);
        $method->invoke($this->service, $manifest);
    }

    /**
     * 创建指定终端的顶级父菜单并返回 ID
     */
    private function createParentMenu(string $terminalType, string $name): int
    {
        return AdminMenu::create([
            'parent_id' => 0,
            'name' => $name,
            'icon' => '',
            'path' => '/' . $terminalType . '/' . md5($name),
            'type' => 1,
            'visible' => 1,
            'status' => 1,
            'sort' => 1,
            'terminal_type' => $terminalType,
        ])->id;
    }

    /**
     * 构造控制器并调用 parseParentMenuIds
     */
    private function callParseParentMenuIds(array $requestData): array
    {
        $controller = app(AppController::class);
        $request = Request::create('/', 'POST', $requestData);
        $method = new \ReflectionMethod($controller, 'parseParentMenuIds');
        $method->setAccessible(true);

        return $method->invoke($controller, $request);
    }

    public function test_register_menus_applies_per_terminal_parent_ids(): void
    {
        $adminParentId = $this->createParentMenu('admin', '后台插件');
        $userParentId = $this->createParentMenu('user', '用户中心');
        $homeParentId = $this->createParentMenu('home', '首页导航');

        $this->callRegisterMenus([
            'id' => 'cmspro.blog',
            'menus' => [
                ['code' => 'blog', 'title' => '博客', 'path' => '/admin/blog', 'order' => 1],
            ],
            'user_menus' => [
                ['code' => 'my_blog', 'title' => '我的博客', 'path' => '/user/blog', 'order' => 1],
            ],
            'home_menus' => [
                ['code' => 'blog_home', 'title' => '博客首页', 'path' => '/blog', 'order' => 1],
            ],
            '_parent_menu_ids' => [
                'admin' => $adminParentId,
                'user' => $userParentId,
                'home' => $homeParentId,
            ],
        ]);

        $this->assertSame($adminParentId, AdminMenu::where('code', 'blog')->value('parent_id'), '后台菜单应挂到指定后台父菜单下');
        $this->assertSame($userParentId, AdminMenu::where('code', 'my_blog')->value('parent_id'), '用户端菜单应挂到指定用户端父菜单下');
        $this->assertSame($homeParentId, AdminMenu::where('code', 'blog_home')->value('parent_id'), '前端菜单应挂到指定前端父菜单下');
    }

    public function test_register_menus_applies_partial_terminal_parent_ids(): void
    {
        $userParentId = $this->createParentMenu('user', '用户中心');

        $this->callRegisterMenus([
            'id' => 'cmspro.blog',
            'menus' => [
                ['code' => 'blog', 'title' => '博客', 'path' => '/admin/blog', 'order' => 1],
            ],
            'user_menus' => [
                ['code' => 'my_blog', 'title' => '我的博客', 'path' => '/user/blog', 'order' => 1],
            ],
            '_parent_menu_ids' => [
                'user' => $userParentId,
            ],
        ]);

        $this->assertSame(0, AdminMenu::where('code', 'blog')->value('parent_id'), '未指定的后台菜单应为独立顶级菜单');
        $this->assertSame($userParentId, AdminMenu::where('code', 'my_blog')->value('parent_id'), '用户端菜单应挂到指定父菜单下');
    }

    public function test_register_menus_legacy_parent_menu_id_applies_to_admin_only(): void
    {
        $adminParentId = $this->createParentMenu('admin', '后台插件');

        // 旧版清单仅存 _parent_menu_id（admin 终端），user/home 无挂载配置
        $this->callRegisterMenus([
            'id' => 'cmspro.blog',
            'menus' => [
                ['code' => 'blog', 'title' => '博客', 'path' => '/admin/blog', 'order' => 1],
            ],
            'user_menus' => [
                ['code' => 'my_blog', 'title' => '我的博客', 'path' => '/user/blog', 'order' => 1],
            ],
            '_parent_menu_id' => $adminParentId,
        ]);

        $this->assertSame($adminParentId, AdminMenu::where('code', 'blog')->value('parent_id'), '旧字段应继续作用于后台菜单');
        $this->assertSame(0, AdminMenu::where('code', 'my_blog')->value('parent_id'), '旧字段不应影响用户端菜单');
    }

    public function test_register_menus_without_parent_ids_all_top_level(): void
    {
        $this->callRegisterMenus([
            'id' => 'cmspro.blog',
            'menus' => [
                ['code' => 'blog', 'title' => '博客', 'path' => '/admin/blog', 'order' => 1],
            ],
            'user_menus' => [
                ['code' => 'my_blog', 'title' => '我的博客', 'path' => '/user/blog', 'order' => 1],
            ],
            'home_menus' => [
                ['code' => 'blog_home', 'title' => '博客首页', 'path' => '/blog', 'order' => 1],
            ],
        ]);

        $this->assertSame(0, AdminMenu::where('code', 'blog')->value('parent_id'));
        $this->assertSame(0, AdminMenu::where('code', 'my_blog')->value('parent_id'));
        $this->assertSame(0, AdminMenu::where('code', 'blog_home')->value('parent_id'));
    }

    public function test_parse_parent_menu_ids_reads_terminal_map(): void
    {
        $ids = $this->callParseParentMenuIds([
            'parent_menu_ids' => ['admin' => '5', 'user' => '8', 'home' => ''],
        ]);

        $this->assertSame(['admin' => 5, 'user' => 8], $ids, '空值终端应被忽略，其余转为整数');
    }

    public function test_parse_parent_menu_ids_falls_back_to_legacy_param(): void
    {
        $ids = $this->callParseParentMenuIds(['parent_menu_id' => '12']);

        $this->assertSame(['admin' => 12], $ids, '旧参数 parent_menu_id 应视为 admin 终端');
    }

    public function test_parse_parent_menu_ids_prefers_new_param_over_legacy(): void
    {
        $ids = $this->callParseParentMenuIds([
            'parent_menu_id' => '12',
            'parent_menu_ids' => ['admin' => '5', 'user' => '8'],
        ]);

        $this->assertSame(['admin' => 5, 'user' => 8], $ids, '新参数存在时不应再读旧参数');
    }

    public function test_parse_parent_menu_ids_empty_request(): void
    {
        $this->assertSame([], $this->callParseParentMenuIds([]));
    }
}
