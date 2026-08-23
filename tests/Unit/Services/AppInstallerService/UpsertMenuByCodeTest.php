<?php

namespace Tests\Unit\Services\AppInstallerService;

use App\Enums\Status;
use App\Models\AdminMenu;
use App\Models\AdminRoleMenu;
use App\Services\AppInstallerService;
use App\Services\HookManager;
use App\Services\AppMarketService;
use Illuminate\Foundation\Testing\RefreshDatabase;

class UpsertMenuByCodeTest extends AppInstallerServiceTestCase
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

    private function callUpsertMenuByCode(array $data, ?int $parentId, string $appId, string $terminalType, Status $status): array
    {
        $method = new \ReflectionMethod($this->service, 'upsertMenuByCode');
        $method->setAccessible(true);
        return $method->invoke($this->service, $data, $parentId, $appId, $terminalType, $status);
    }

    public function test_creates_new_menu_when_no_match(): void
    {
        [$menu, $action] = $this->callUpsertMenuByCode(
            ['code' => 'blog', 'title' => '博客', 'path' => '/admin/blog', 'icon' => 'fa-book', 'order' => 1],
            null,
            'cmspro.blog',
            'admin',
            Status::ENABLED
        );

        $this->assertSame('created', $action);
        $this->assertInstanceOf(AdminMenu::class, $menu);
        $this->assertDatabaseHas('admin_menus', [
            'id' => $menu->id,
            'code' => 'blog',
            'path' => '/admin/blog',
            'name' => '博客',
        ]);
    }

    public function test_updates_menu_when_code_matches(): void
    {
        $existing = AdminMenu::create([
            'parent_id' => 0,
            'name' => '旧名称',
            'icon' => 'fa-old',
            'path' => '/admin/old-blog',
            'code' => 'blog',
            'type' => 2,
            'visible' => 1,
            'sort' => 5,
            'status' => Status::ENABLED,
            'terminal_type' => 'admin',
            'app_id' => 'cmspro.blog',
        ]);

        // 模拟角色关联
        AdminRoleMenu::create(['role_id' => 1, 'menu_id' => $existing->id]);

        [$menu, $action] = $this->callUpsertMenuByCode(
            ['code' => 'blog', 'title' => '新名称', 'path' => '/admin/blog', 'icon' => 'fa-book', 'order' => 1],
            null,
            'cmspro.blog',
            'admin',
            Status::ENABLED
        );

        $this->assertSame('updated', $action);
        $this->assertSame($existing->id, $menu->id); // ID 保持不变
        $this->assertSame('新名称', $menu->name);
        $this->assertSame('/admin/blog', $menu->path);

        // 角色关联保留
        $this->assertDatabaseHas('admin_role_menus', [
            'role_id' => 1,
            'menu_id' => $existing->id,
        ]);
    }

    public function test_path_fallback_matches_and_writes_code(): void
    {
        // 老菜单：无 code，path 为 /admin/blog
        $existing = AdminMenu::create([
            'parent_id' => 0,
            'name' => '旧名称',
            'icon' => 'fa-old',
            'path' => '/admin/blog',
            'code' => null,
            'type' => 2,
            'visible' => 1,
            'sort' => 5,
            'status' => Status::ENABLED,
            'terminal_type' => 'admin',
            'app_id' => 'cmspro.blog',
        ]);

        AdminRoleMenu::create(['role_id' => 1, 'menu_id' => $existing->id]);

        // 新 manifest 中 code 改为 'blog'，path 不变
        [$menu, $action] = $this->callUpsertMenuByCode(
            ['code' => 'blog', 'title' => '博客', 'path' => '/admin/blog', 'order' => 1],
            null,
            'cmspro.blog',
            'admin',
            Status::ENABLED
        );

        $this->assertSame('updated', $action);
        $this->assertSame($existing->id, $menu->id); // ID 保留
        $this->assertSame('blog', $menu->code); // code 已回写
        $this->assertSame('博客', $menu->name);

        // 角色关联保留
        $this->assertDatabaseHas('admin_role_menus', [
            'role_id' => 1,
            'menu_id' => $existing->id,
        ]);
    }

    public function test_returns_unchanged_when_no_field_changes(): void
    {
        $existing = AdminMenu::create([
            'parent_id' => 0,
            'name' => '博客',
            'icon' => 'fa-book',
            'path' => '/admin/blog',
            'code' => 'blog',
            'type' => 2,
            'visible' => 1,
            'sort' => 1,
            'status' => Status::ENABLED,
            'terminal_type' => 'admin',
            'app_id' => 'cmspro.blog',
        ]);

        [$menu, $action] = $this->callUpsertMenuByCode(
            ['code' => 'blog', 'title' => '博客', 'path' => '/admin/blog', 'icon' => 'fa-book', 'order' => 1],
            null,
            'cmspro.blog',
            'admin',
            Status::ENABLED
        );

        $this->assertSame('unchanged', $action);
        $this->assertSame($existing->id, $menu->id);
    }
}
