<?php

namespace Tests\Feature\Services\AppInstallerService;

use App\Enums\AppStatus;
use App\Enums\Status;
use App\Models\AdminMenu;
use App\Models\AdminRoleMenu;
use App\Services\AppInstallerService;
use App\Services\HookManager;
use App\Services\AppMarketService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MenuUpgradeTest extends TestCase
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

    private function callUpdateMenus(array $manifest, string $appId): array
    {
        $app = new \App\Models\AppModel();
        $app->app_id = $appId;
        $app->status = AppStatus::ENABLED;

        $method = new \ReflectionMethod($this->service, 'updateMenus');
        $method->setAccessible(true);
        return $method->invoke($this->service, $app, $manifest);
    }

    public function test_full_install_creates_all_terminals(): void
    {
        $manifest = [
            'id' => 'cmspro.blog',
            'menus' => [
                [
                    'code' => 'blog',
                    'title' => '博客',
                    'path' => '/admin/blog',
                    'order' => 1,
                    'children' => [
                        ['code' => 'blog_posts', 'title' => '文章', 'path' => '/admin/blog/posts', 'order' => 1],
                    ],
                ],
            ],
            'user_menus' => [
                ['code' => 'my_blog', 'title' => '我的博客', 'path' => '/user/blog', 'order' => 1],
            ],
            'home_menus' => [
                ['code' => 'blog_home', 'title' => '博客首页', 'path' => '/blog', 'order' => 1],
            ],
        ];

        $this->callRegisterMenus($manifest);

        $this->assertDatabaseHas('admin_menus', ['code' => 'blog', 'app_id' => 'cmspro.blog', 'terminal_type' => 'admin']);
        $this->assertDatabaseHas('admin_menus', ['code' => 'blog_posts', 'app_id' => 'cmspro.blog', 'terminal_type' => 'admin']);
        $this->assertDatabaseHas('admin_menus', ['code' => 'my_blog', 'app_id' => 'cmspro.blog', 'terminal_type' => 'user']);
        $this->assertDatabaseHas('admin_menus', ['code' => 'blog_home', 'app_id' => 'cmspro.blog', 'terminal_type' => 'home']);
    }

    public function test_upgrade_adds_new_menu_preserves_old(): void
    {
        // 初始安装
        $this->callRegisterMenus([
            'id' => 'cmspro.blog',
            'menus' => [
                ['code' => 'blog', 'title' => '博客', 'path' => '/admin/blog', 'order' => 1],
            ],
        ]);

        $oldMenu = AdminMenu::where('code', 'blog')->first();
        AdminRoleMenu::create(['role_id' => 1, 'menu_id' => $oldMenu->id]);

        // 升级：新增菜单
        $changes = $this->callUpdateMenus([
            'menus' => [
                ['code' => 'blog', 'title' => '博客', 'path' => '/admin/blog', 'order' => 1],
                ['code' => 'blog_new', 'title' => '新功能', 'path' => '/admin/blog/new', 'order' => 2],
            ],
        ], 'cmspro.blog');

        $this->assertNotEmpty($changes['admin']['added']);
        $this->assertDatabaseHas('admin_menus', ['code' => 'blog_new']);
        $this->assertDatabaseHas('admin_role_menus', ['menu_id' => $oldMenu->id, 'role_id' => 1]);
    }

    public function test_upgrade_removes_deleted_menu(): void
    {
        $this->callRegisterMenus([
            'id' => 'cmspro.blog',
            'menus' => [
                ['code' => 'blog', 'title' => '博客', 'path' => '/admin/blog', 'order' => 1],
                ['code' => 'blog_old', 'title' => '旧功能', 'path' => '/admin/blog/old', 'order' => 2],
            ],
        ]);

        $oldMenu = AdminMenu::where('code', 'blog_old')->first();
        AdminRoleMenu::create(['role_id' => 1, 'menu_id' => $oldMenu->id]);

        // 升级：移除 blog_old
        $this->callUpdateMenus([
            'menus' => [
                ['code' => 'blog', 'title' => '博客', 'path' => '/admin/blog', 'order' => 1],
            ],
        ], 'cmspro.blog');

        $this->assertDatabaseMissing('admin_menus', ['code' => 'blog_old']);
        $this->assertDatabaseMissing('admin_role_menus', ['menu_id' => $oldMenu->id]);
    }

    public function test_upgrade_changes_path_preserves_role_when_code_unchanged(): void
    {
        $this->callRegisterMenus([
            'id' => 'cmspro.blog',
            'menus' => [
                ['code' => 'blog', 'title' => '博客', 'path' => '/admin/blog', 'order' => 1],
            ],
        ]);

        $oldMenu = AdminMenu::where('code', 'blog')->first();
        AdminRoleMenu::create(['role_id' => 1, 'menu_id' => $oldMenu->id]);
        $oldId = $oldMenu->id;

        // 升级：path 变化但 code 不变
        $this->callUpdateMenus([
            'menus' => [
                ['code' => 'blog', 'title' => '博客', 'path' => '/admin/cmspro/blog', 'order' => 1],
            ],
        ], 'cmspro.blog');

        $newMenu = AdminMenu::where('code', 'blog')->first();
        $this->assertSame($oldId, $newMenu->id);
        $this->assertSame('/admin/cmspro/blog', $newMenu->path);
        $this->assertDatabaseHas('admin_role_menus', ['menu_id' => $oldId, 'role_id' => 1]);
    }

    public function test_legacy_app_upgrade_without_manifest_code_preserves_role_when_path_unchanged(): void
    {
        // 老应用：manifest 无 code，按 path 安装
        $this->callRegisterMenus([
            'id' => 'cmspro.blog',
            'menus' => [
                ['title' => '博客', 'path' => '/admin/blog', 'order' => 1],
            ],
        ]);

        $oldMenu = AdminMenu::where('path', '/admin/blog')->first();
        $this->assertSame('admin_blog', $oldMenu->code);

        AdminRoleMenu::create(['role_id' => 1, 'menu_id' => $oldMenu->id]);
        $oldId = $oldMenu->id;

        // 升级：path 不变，仍无 code
        $this->callUpdateMenus([
            'menus' => [
                ['title' => '博客', 'path' => '/admin/blog', 'order' => 1],
            ],
        ], 'cmspro.blog');

        $newMenu = AdminMenu::where('path', '/admin/blog')->first();
        $this->assertSame($oldId, $newMenu->id);
        $this->assertDatabaseHas('admin_role_menus', ['menu_id' => $oldId, 'role_id' => 1]);
    }

    public function test_legacy_app_upgrades_to_manifest_code_preserves_role(): void
    {
        // 老应用首次安装：无 code
        $this->callRegisterMenus([
            'id' => 'cmspro.blog',
            'menus' => [
                ['title' => '博客', 'path' => '/admin/blog', 'order' => 1],
            ],
        ]);

        $oldMenu = AdminMenu::where('path', '/admin/blog')->first();
        $this->assertSame('admin_blog', $oldMenu->code);
        AdminRoleMenu::create(['role_id' => 1, 'menu_id' => $oldMenu->id]);
        $oldId = $oldMenu->id;

        // 升级：开发者补了 code
        $this->callUpdateMenus([
            'menus' => [
                ['code' => 'blog', 'title' => '博客', 'path' => '/admin/blog', 'order' => 1],
            ],
        ], 'cmspro.blog');

        // 应通过 path 兜底命中，保留 ID 和角色关联，code 字段回写为 'blog'
        $newMenu = AdminMenu::find($oldId);
        $this->assertSame($oldId, $newMenu->id);
        $this->assertSame('blog', $newMenu->code);
        $this->assertDatabaseHas('admin_role_menus', ['menu_id' => $oldId, 'role_id' => 1]);
    }

    public function test_upgrade_changes_path_without_code_loses_role(): void
    {
        // 老应用：无 code
        $this->callRegisterMenus([
            'id' => 'cmspro.blog',
            'menus' => [
                ['title' => '博客', 'path' => '/admin/blog', 'order' => 1],
            ],
        ]);

        $oldMenu = AdminMenu::where('path', '/admin/blog')->first();
        AdminRoleMenu::create(['role_id' => 1, 'menu_id' => $oldMenu->id]);

        // 升级：path 变化，仍无 code
        $this->callUpdateMenus([
            'menus' => [
                ['title' => '博客', 'path' => '/admin/cmspro/blog', 'order' => 1],
            ],
        ], 'cmspro.blog');

        // slug 变化 → code 未命中 → path 未命中 → 旧菜单删除 + 新菜单创建
        $this->assertDatabaseMissing('admin_menus', ['path' => '/admin/blog']);
        $this->assertDatabaseHas('admin_menus', ['path' => '/admin/cmspro/blog']);
        $this->assertDatabaseMissing('admin_role_menus', ['menu_id' => $oldMenu->id]);
    }

    public function test_upgrade_preserves_user_adjusted_parent_id_and_sort(): void
    {
        // 初始安装：顶级菜单 parent_id=0, sort=1
        $this->callRegisterMenus([
            'id' => 'cmspro.blog',
            'menus' => [
                ['code' => 'blog', 'title' => '博客', 'path' => '/admin/blog', 'order' => 1],
            ],
        ]);

        $menu = AdminMenu::where('code', 'blog')->first();
        $this->assertSame(0, $menu->parent_id);
        $this->assertSame(1, $menu->sort);

        // 用户手动调整：移动到"管理"分类(id=25)下，sort 改为 99
        $menu->update(['parent_id' => 25, 'sort' => 99]);

        // 升级：manifest 中仍是顶级菜单 order=1
        $this->callUpdateMenus([
            'menus' => [
                ['code' => 'blog', 'title' => '博客', 'path' => '/admin/blog', 'order' => 1],
            ],
        ], 'cmspro.blog');

        // 升级后应保留用户手动调整的 parent_id 和 sort
        $newMenu = AdminMenu::where('code', 'blog')->first();
        $this->assertSame(25, $newMenu->parent_id, '用户手动调整的 parent_id 不应被升级覆盖');
        $this->assertSame(99, $newMenu->sort, '用户手动调整的 sort 不应被升级覆盖');
    }

    public function test_upgrade_preserves_user_added_child_menu_when_parent_removed(): void
    {
        // 初始安装：blog 下有 blog_posts 子菜单
        $this->callRegisterMenus([
            'id' => 'cmspro.blog',
            'menus' => [
                [
                    'code' => 'blog',
                    'title' => '博客',
                    'path' => '/admin/blog',
                    'order' => 1,
                    'children' => [
                        ['code' => 'blog_posts', 'title' => '文章', 'path' => '/admin/blog/posts', 'order' => 1],
                    ],
                ],
            ],
        ]);

        $blogMenu = AdminMenu::where('code', 'blog')->first();

        // 用户在 blog 下手动添加子菜单（code 为 null，模拟后台手动创建）
        $customMenu = AdminMenu::create([
            'parent_id' => $blogMenu->id,
            'name' => '自定义链接',
            'icon' => 'fa fa-link',
            'path' => '/admin/blog/custom',
            'type' => 2,
            'visible' => 1,
            'status' => 1,
            'sort' => 99,
            'terminal_type' => 'admin',
            'app_id' => 'cmspro.blog',
            // code 字段不设置，为 null
        ]);

        $customMenuId = $customMenu->id;

        // 升级：manifest 移除了 blog 和其子菜单 blog_posts
        $this->callUpdateMenus([
            'menus' => [
                // blog 和 blog_posts 都不在 manifest 中了
                ['code' => 'other', 'title' => '其他', 'path' => '/admin/other', 'order' => 1],
            ],
        ], 'cmspro.blog');

        // 用户手动添加的子菜单不应被删除，应提升为顶级菜单
        $this->assertDatabaseHas('admin_menus', ['id' => $customMenuId, 'parent_id' => 0]);
        $this->assertDatabaseMissing('admin_menus', ['code' => 'blog']);
        $this->assertDatabaseMissing('admin_menus', ['code' => 'blog_posts']);
    }

    public function test_upgrade_preserves_user_added_top_menu(): void
    {
        // 初始安装
        $this->callRegisterMenus([
            'id' => 'cmspro.blog',
            'menus' => [
                ['code' => 'blog', 'title' => '博客', 'path' => '/admin/blog', 'order' => 1],
            ],
        ]);

        // 用户手动添加顶级菜单（code 为 null）
        $customMenu = AdminMenu::create([
            'parent_id' => 0,
            'name' => '用户自定义',
            'icon' => 'fa fa-star',
            'path' => '/admin/custom',
            'type' => 2,
            'visible' => 1,
            'status' => 1,
            'sort' => 50,
            'terminal_type' => 'admin',
            'app_id' => 'cmspro.blog',
            // code 字段不设置，为 null
        ]);

        $customMenuId = $customMenu->id;

        // 升级：manifest 中只有 blog，没有自定义菜单
        $this->callUpdateMenus([
            'menus' => [
                ['code' => 'blog', 'title' => '博客', 'path' => '/admin/blog', 'order' => 1],
            ],
        ], 'cmspro.blog');

        // 用户手动添加的菜单不应被删除（code 为 null，whereNotIn 不匹配）
        $this->assertDatabaseHas('admin_menus', ['id' => $customMenuId]);
    }

    public function test_legacy_app_path_collision_parent_and_child_same_path(): void
    {
        // 旧版应用：父级菜单和第一个子菜单 path 完全相同（如 TVBox 播放器）
        // 父级：TVBox播放器 path=/admin/cmspro/tvboxplayer/config
        // 子1：配置源管理  path=/admin/cmspro/tvboxplayer/config  ← 与父级相同！
        // 子2：站点管理    path=/admin/cmspro/tvboxplayer/sites
        $this->callRegisterMenus([
            'id' => 'cmspro.tvboxplayer',
            'menus' => [
                [
                    'title' => 'TVBox播放器',
                    'icon' => 'fa fa-play-circle',
                    'path' => '/admin/cmspro/tvboxplayer/config',
                    'order' => 120,
                    'children' => [
                        ['title' => '配置源管理', 'icon' => 'fa fa-link', 'path' => '/admin/cmspro/tvboxplayer/config', 'order' => 1],
                        ['title' => '站点管理', 'icon' => 'fa fa-globe', 'path' => '/admin/cmspro/tvboxplayer/sites', 'order' => 2],
                    ],
                ],
            ],
        ]);

        // 父级菜单 "TVBox播放器" 应存在
        $parentMenu = AdminMenu::where('app_id', 'cmspro.tvboxplayer')
            ->where('name', 'TVBox播放器')
            ->where('parent_id', 0)
            ->first();
        $this->assertNotNull($parentMenu, '应创建"TVBox播放器"父级菜单');

        // "配置源管理" 应是子菜单（挂在父级下），而不是替代父级
        $configMenu = AdminMenu::where('app_id', 'cmspro.tvboxplayer')
            ->where('name', '配置源管理')
            ->first();
        $this->assertNotNull($configMenu, '应创建"配置源管理"子菜单');
        $this->assertSame($parentMenu->id, $configMenu->parent_id, '配置源管理应挂在TVBox播放器下');

        // "站点管理" 也应挂在父级下
        $sitesMenu = AdminMenu::where('app_id', 'cmspro.tvboxplayer')
            ->where('name', '站点管理')
            ->first();
        $this->assertNotNull($sitesMenu, '应创建"站点管理"子菜单');
        $this->assertSame($parentMenu->id, $sitesMenu->parent_id, '站点管理应挂在TVBox播放器下');
    }

    public function test_legacy_app_path_collision_upgrade_preserves_structure(): void
    {
        // 旧版应用安装后升级，验证菜单结构保持正确
        $this->callRegisterMenus([
            'id' => 'cmspro.tvboxplayer',
            'menus' => [
                [
                    'title' => 'TVBox播放器',
                    'icon' => 'fa fa-play-circle',
                    'path' => '/admin/cmspro/tvboxplayer/config',
                    'order' => 120,
                    'children' => [
                        ['title' => '配置源管理', 'icon' => 'fa fa-link', 'path' => '/admin/cmspro/tvboxplayer/config', 'order' => 1],
                        ['title' => '站点管理', 'icon' => 'fa fa-globe', 'path' => '/admin/cmspro/tvboxplayer/sites', 'order' => 2],
                    ],
                ],
            ],
        ]);

        $parentMenu = AdminMenu::where('app_id', 'cmspro.tvboxplayer')
            ->where('name', 'TVBox播放器')
            ->where('parent_id', 0)
            ->first();
        $parentId = $parentMenu->id;

        // 升级：新增子菜单
        $this->callUpdateMenus([
            'menus' => [
                [
                    'title' => 'TVBox播放器',
                    'icon' => 'fa fa-play-circle',
                    'path' => '/admin/cmspro/tvboxplayer/config',
                    'order' => 120,
                    'children' => [
                        ['title' => '配置源管理', 'icon' => 'fa fa-link', 'path' => '/admin/cmspro/tvboxplayer/config', 'order' => 1],
                        ['title' => '站点管理', 'icon' => 'fa fa-globe', 'path' => '/admin/cmspro/tvboxplayer/sites', 'order' => 2],
                        ['title' => '直播源管理', 'icon' => 'fa fa-television', 'path' => '/admin/cmspro/tvboxplayer/lives', 'order' => 3],
                    ],
                ],
            ],
        ], 'cmspro.tvboxplayer');

        // 父级菜单应保留，且 parent_id 不变
        $newParent = AdminMenu::find($parentId);
        $this->assertNotNull($newParent);
        $this->assertSame('TVBox播放器', $newParent->name, '父级菜单名称应保留');

        // 新子菜单应挂在父级下
        $livesMenu = AdminMenu::where('app_id', 'cmspro.tvboxplayer')
            ->where('name', '直播源管理')
            ->first();
        $this->assertNotNull($livesMenu, '应创建"直播源管理"子菜单');
        $this->assertSame($parentId, $livesMenu->parent_id, '新子菜单应挂在父级下');
    }

    public function test_parented_mode_creates_directory_menu_for_children(): void
    {
        // parent 挂载模式 + 有 title → 应创建目录菜单
        // 模拟 Versionmgr 的 manifest 结构
        $this->callRegisterMenus([
            'id' => 'versionmgr',
            'menus' => [
                [
                    'title' => '版本管理',
                    'icon' => 'layui-icon layui-icon-refresh',
                    'path' => '',
                    'order' => 99,
                    'parent' => 1,  // 挂载到系统菜单 ID=1 下
                    'children' => [
                        ['code' => 'admin_versionmgr', 'title' => '版本总览', 'path' => '/admin/versionmgr', 'order' => 1],
                        ['code' => 'admin_versionmgr_packages', 'title' => '升级管理', 'path' => '/admin/versionmgr/packages', 'order' => 2],
                    ],
                ],
            ],
        ]);

        // 应创建"版本管理"目录菜单
        $directoryMenu = AdminMenu::where('app_id', 'versionmgr')
            ->whereNull('path')
            ->orWhere('path', '')
            ->first();
        // 目录菜单可能 path 为空字符串
        $directoryMenu = AdminMenu::where('app_id', 'versionmgr')
            ->where('name', '版本管理')
            ->first();

        $this->assertNotNull($directoryMenu, '应创建"版本管理"目录菜单');
        $this->assertSame(1, $directoryMenu->parent_id, '目录菜单应挂到系统菜单 ID=1 下');
        $this->assertSame(1, $directoryMenu->type->value, '目录菜单 type 应为 1（目录）');

        // 子菜单应挂到目录菜单下，而非系统菜单下
        $childMenu = AdminMenu::where('code', 'admin_versionmgr')->first();
        $this->assertNotNull($childMenu);
        $this->assertSame($directoryMenu->id, $childMenu->parent_id, '子菜单应挂到"版本管理"目录菜单下');

        $childMenu2 = AdminMenu::where('code', 'admin_versionmgr_packages')->first();
        $this->assertNotNull($childMenu2);
        $this->assertSame($directoryMenu->id, $childMenu2->parent_id, '子菜单应挂到"版本管理"目录菜单下');
    }
}
