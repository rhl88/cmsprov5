<?php

namespace Tests\Unit\Versionmgr;

use App\Apps\Versionmgr\Services\UpgradeService;
use ReflectionMethod;

/**
 * UpgradeService::writeEnvAppVersion() 自足 .env 同步实现测试
 *
 * 该方法为应用内置实现（不依赖框架 update_env_app_version()），
 * 供旧版本框架上的升级/回滚流程同步 .env 的 APP_VERSION。
 */
class EnvVersionSyncTest extends VersionmgrTestCase
{
    private string $tempEnv;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tempEnv = sys_get_temp_dir() . '/versionmgr-env-test-' . uniqid('', true) . '.env';
    }

    protected function tearDown(): void
    {
        if (is_file($this->tempEnv)) {
            @unlink($this->tempEnv);
        }
        parent::tearDown();
    }

    private function invokeWrite(string $version): bool
    {
        $method = new ReflectionMethod(UpgradeService::class, 'writeEnvAppVersion');
        $method->setAccessible(true);

        return $method->invoke(null, $version, $this->tempEnv);
    }

    public function test_replaces_existing_app_version(): void
    {
        file_put_contents($this->tempEnv, "APP_NAME=CmsPro\nAPP_VERSION=5.0.3\nAPP_ENV=production\n");

        $this->assertTrue($this->invokeWrite('5.1.1'));

        $content = file_get_contents($this->tempEnv);
        $this->assertStringContainsString('APP_VERSION=5.1.1', $content);
        $this->assertStringNotContainsString('APP_VERSION=5.0.3', $content);
        $this->assertStringContainsString('APP_NAME=CmsPro', $content);
        $this->assertStringContainsString('APP_ENV=production', $content);
    }

    public function test_appends_when_app_version_missing(): void
    {
        file_put_contents($this->tempEnv, "APP_NAME=CmsPro\nAPP_ENV=production\n");

        $this->assertTrue($this->invokeWrite('5.1.1'));

        $content = file_get_contents($this->tempEnv);
        $this->assertStringContainsString('APP_VERSION=5.1.1', $content);
        $this->assertStringContainsString('APP_NAME=CmsPro', $content);
        $this->assertStringContainsString('APP_ENV=production', $content);
    }

    public function test_returns_false_when_file_not_exists(): void
    {
        $this->tempEnv .= '.not-exists';

        $this->assertFalse($this->invokeWrite('5.1.1'));
    }

    public function test_rollback_restores_previous_version(): void
    {
        file_put_contents($this->tempEnv, "APP_VERSION=5.0.3\n");

        // 模拟升级后回滚：先升到 5.1.1，再回滚到 5.0.3
        $this->assertTrue($this->invokeWrite('5.1.1'));
        $this->assertTrue($this->invokeWrite('5.0.3'));

        $this->assertSame("APP_VERSION=5.0.3\n", file_get_contents($this->tempEnv));
    }

    /**
     * 静态保障：应用代码中不得出现对框架级 update_env_app_version 的调用，
     * 防止后续维护误引入框架依赖导致旧版本框架上升级死锁（应用文档 3.4 节）
     */
    public function test_upgrade_service_does_not_reference_framework_helper(): void
    {
        $source = file_get_contents(__DIR__ . '/../../../app/Apps/Versionmgr/Services/UpgradeService.php');

        $this->assertStringNotContainsString(
            'update_env_app_version(',
            $source,
            'Versionmgr 严禁调用框架级 update_env_app_version()，须使用应用内置 writeEnvAppVersion()（旧框架无该函数，依赖会导致升级死锁）'
        );
    }
}
