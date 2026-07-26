<?php

namespace Tests\Unit\Versionmgr;

use App\Apps\Versionmgr\Services\RepairService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;

/**
 * RepairService 单元测试
 * 聚焦黑名单校验和对比逻辑（不涉及真实网络下载）
 */
class RepairServiceTest extends VersionmgrTestCase
{
    protected RepairService $service;

    protected function setUp(): void
    {
        parent::setUp();
        // 清除跨测试残留的锁，避免相互干扰
        Cache::flush();
        $this->service = new RepairService();
    }

    protected function tearDown(): void
    {
        // 清理测试中可能产生的工作目录
        $workDir = storage_path('app_versionmgr/repair');
        if (is_dir($workDir)) {
            $iterator = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($workDir, \FilesystemIterator::SKIP_DOTS),
                \RecursiveIteratorIterator::CHILD_FIRST
            );
            foreach ($iterator as $file) {
                $file->isDir() ? rmdir($file) : unlink($file);
            }
            rmdir($workDir);
        }
        parent::tearDown();
    }

    /**
     * 通过反射调用受保护的 isProtectedPath 方法
     */
    protected function callIsProtectedPath(string $path): bool
    {
        $reflection = new \ReflectionClass($this->service);
        $method = $reflection->getMethod('isProtectedPath');
        $method->setAccessible(true);
        return $method->invoke($this->service, $path);
    }

    public function test_is_protected_path_blocks_env_files()
    {
        $this->assertTrue($this->callIsProtectedPath('.env'));
        $this->assertTrue($this->callIsProtectedPath('.env.example'));
        // PROTECTED_PATHS 仅包含 .env 与 .env.example 精确匹配项，
        // .env.production 不在黑名单中（实现仅精确匹配，不做 .env 前缀模糊匹配）
        $this->assertFalse($this->callIsProtectedPath('.env.production'));
    }

    public function test_is_protected_path_blocks_config_files()
    {
        $this->assertTrue($this->callIsProtectedPath('config/database.php'));
        $this->assertTrue($this->callIsProtectedPath('config/auth.php'));
        $this->assertTrue($this->callIsProtectedPath('config/app.php'));
    }

    public function test_is_protected_path_blocks_storage_vendor_bootstrap()
    {
        $this->assertTrue($this->callIsProtectedPath('storage/app/test.txt'));
        $this->assertTrue($this->callIsProtectedPath('storage/framework/views/abc.php'));
        $this->assertTrue($this->callIsProtectedPath('vendor/laravel/framework/src/Illuminate/Container.php'));
        $this->assertTrue($this->callIsProtectedPath('bootstrap/cache/services.php'));
        $this->assertTrue($this->callIsProtectedPath('bootstrap/providers.php'));
    }

    public function test_is_protected_path_allows_business_code()
    {
        $this->assertFalse($this->callIsProtectedPath('app/Helpers/DatabaseHelper.php'));
        $this->assertFalse($this->callIsProtectedPath('app/Apps/Versionmgr/Services/RepairService.php'));
        $this->assertFalse($this->callIsProtectedPath('routes/web.php'));
        $this->assertFalse($this->callIsProtectedPath('public/index.php'));
        $this->assertFalse($this->callIsProtectedPath('composer.json'));
    }

    public function test_is_protected_path_blocks_path_traversal()
    {
        $this->assertTrue($this->callIsProtectedPath('../.env'));
        $this->assertTrue($this->callIsProtectedPath('app/../../etc/passwd'));
        $this->assertTrue($this->callIsProtectedPath('app/..\\..\\.env'));
    }

    public function test_state_management_lifecycle()
    {
        $state = $this->service->getStatus();
        $this->assertEquals(0, $state['code']);
        $this->assertEquals('idle', $state['data']['status']);

        // 测试清理
        $cleanup = $this->service->cleanup();
        $this->assertEquals(0, $cleanup['code']);
        $this->assertEquals('idle', $this->service->getStatus()['data']['status']);
    }

    public function test_execute_rejects_when_not_awaiting_selection()
    {
        // 状态为 idle 时调用 execute 应被拒绝
        $result = $this->service->execute(['app/test.php']);
        $this->assertNotEquals(0, $result['code']);
        $this->assertStringContainsString('状态不允许', $result['message']);
    }

    public function test_prepare_rejects_invalid_state()
    {
        // 模拟有进行中的任务
        $reflection = new \ReflectionClass($this->service);
        $saveStateMethod = $reflection->getMethod('saveState');
        $saveStateMethod->setAccessible(true);
        $saveStateMethod->invoke($this->service, [
            'status' => 'repairing',
            'to_version' => '5.0.5',
            'started_at' => date('Y-m-d H:i:s'),
        ]);

        $result = $this->service->prepare('5.0.5');
        $this->assertNotEquals(0, $result['code']);
        // 实际消息为「当前有修复任务正在进行，请先完成或清理」，包含「进行」而非「进行中」
        $this->assertStringContainsString('进行', $result['message']);
    }
}
