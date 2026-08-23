<?php

namespace Tests\Unit\Services\AppInstallerService;

use App\Enums\Status;
use App\Models\AdminMenu;
use App\Models\AdminRoleMenu;
use App\Services\AppInstallerService;
use App\Services\HookManager;
use App\Services\AppMarketService;
use Illuminate\Foundation\Testing\RefreshDatabase;

class PruneMenusByCodeTest extends AppInstallerServiceTestCase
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

    private function callPruneMenusByCode(string $appId, string $terminalType, array $validCodes): array
    {
        $method = new \ReflectionMethod($this->service, 'pruneMenusByCode');
        $method->setAccessible(true);
        return $method->invoke($this->service, $appId, $terminalType, $validCodes);
    }

    public function test_deletes_menus_not_in_valid_codes(): void
    {
        $keepMenu = AdminMenu::create([
            'parent_id' => 0, 'name' => '保留', 'path' => '/keep', 'code' => 'keep',
            'type' => 2, 'visible' => 1, 'sort' => 0, 'status' => Status::ENABLED,
            'terminal_type' => 'admin', 'app_id' => 'cmspro.test',
        ]);
        $deleteMenu = AdminMenu::create([
            'parent_id' => 0, 'name' => '删除', 'path' => '/delete', 'code' => 'delete',
            'type' => 2, 'visible' => 1, 'sort' => 0, 'status' => Status::ENABLED,
            'terminal_type' => 'admin', 'app_id' => 'cmspro.test',
        ]);

        AdminRoleMenu::create(['role_id' => 1, 'menu_id' => $deleteMenu->id]);

        $deleted = $this->callPruneMenusByCode('cmspro.test', 'admin', ['keep']);

        $this->assertCount(1, $deleted);
        $this->assertSame('delete', $deleted[0]['code']);

        $this->assertDatabaseMissing('admin_menus', ['id' => $deleteMenu->id]);
        $this->assertDatabaseMissing('admin_role_menus', ['menu_id' => $deleteMenu->id]);
        $this->assertDatabaseHas('admin_menus', ['id' => $keepMenu->id]);
    }

    public function test_returns_empty_array_when_all_codes_valid(): void
    {
        AdminMenu::create([
            'parent_id' => 0, 'name' => 'A', 'path' => '/a', 'code' => 'a',
            'type' => 2, 'visible' => 1, 'sort' => 0, 'status' => Status::ENABLED,
            'terminal_type' => 'admin', 'app_id' => 'cmspro.test',
        ]);

        $deleted = $this->callPruneMenusByCode('cmspro.test', 'admin', ['a']);
        $this->assertSame([], $deleted);
    }

    public function test_does_not_affect_other_apps(): void
    {
        AdminMenu::create([
            'parent_id' => 0, 'name' => '其他应用', 'path' => '/other', 'code' => 'other',
            'type' => 2, 'visible' => 1, 'sort' => 0, 'status' => Status::ENABLED,
            'terminal_type' => 'admin', 'app_id' => 'cmspro.other',
        ]);

        $deleted = $this->callPruneMenusByCode('cmspro.test', 'admin', []);
        $this->assertSame([], $deleted);

        $this->assertDatabaseHas('admin_menus', ['app_id' => 'cmspro.other']);
    }

    public function test_does_not_affect_other_terminal_types(): void
    {
        AdminMenu::create([
            'parent_id' => 0, 'name' => '用户端', 'path' => '/user/x', 'code' => 'x',
            'type' => 2, 'visible' => 1, 'sort' => 0, 'status' => Status::ENABLED,
            'terminal_type' => 'user', 'app_id' => 'cmspro.test',
        ]);

        $deleted = $this->callPruneMenusByCode('cmspro.test', 'admin', []);
        $this->assertSame([], $deleted);

        $this->assertDatabaseHas('admin_menus', ['terminal_type' => 'user', 'app_id' => 'cmspro.test']);
    }
}
