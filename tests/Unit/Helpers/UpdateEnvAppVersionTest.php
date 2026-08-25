<?php

namespace Tests\Unit\Helpers;

use Tests\TestCase;

/**
 * update_env_app_version() 全局函数单元测试
 *
 * 该函数负责系统升级/回滚后同步 .env 的 APP_VERSION，
 * 测试统一通过 $envPath 参数指定临时文件，避免触碰项目真实 .env。
 */
class UpdateEnvAppVersionTest extends TestCase
{
    private string $tempEnv;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tempEnv = sys_get_temp_dir() . '/cmspro-env-test-' . uniqid('', true) . '.env';
    }

    protected function tearDown(): void
    {
        if (is_file($this->tempEnv)) {
            @unlink($this->tempEnv);
        }
        parent::tearDown();
    }

    public function test_replaces_existing_app_version(): void
    {
        file_put_contents($this->tempEnv, "APP_NAME=CmsPro\nAPP_VERSION=5.0.3\nAPP_ENV=production\n");

        $this->assertTrue(update_env_app_version('5.1.1', $this->tempEnv));

        $content = file_get_contents($this->tempEnv);
        $this->assertStringContainsString('APP_VERSION=5.1.1', $content);
        $this->assertStringNotContainsString('APP_VERSION=5.0.3', $content);
        // 其他配置不受影响
        $this->assertStringContainsString('APP_NAME=CmsPro', $content);
        $this->assertStringContainsString('APP_ENV=production', $content);
    }

    public function test_appends_when_app_version_missing(): void
    {
        file_put_contents($this->tempEnv, "APP_NAME=CmsPro\nAPP_ENV=production\n");

        $this->assertTrue(update_env_app_version('5.1.1', $this->tempEnv));

        $content = file_get_contents($this->tempEnv);
        $this->assertStringContainsString('APP_VERSION=5.1.1', $content);
        $this->assertStringContainsString('APP_NAME=CmsPro', $content);
        $this->assertStringContainsString('APP_ENV=production', $content);
    }

    public function test_does_not_touch_similar_keys(): void
    {
        file_put_contents($this->tempEnv, "APP_VERSION_CHECK=abc\nAPP_VERSION=5.0.3\n");

        $this->assertTrue(update_env_app_version('5.1.1', $this->tempEnv));

        $content = file_get_contents($this->tempEnv);
        $this->assertStringContainsString('APP_VERSION_CHECK=abc', $content);
        $this->assertStringContainsString("APP_VERSION=5.1.1\n", $content);
    }

    public function test_returns_false_when_file_not_exists(): void
    {
        $missingPath = $this->tempEnv . '.not-exists';

        $this->assertFalse(update_env_app_version('5.1.1', $missingPath));
    }

    public function test_upgrades_multiple_times_in_sequence(): void
    {
        file_put_contents($this->tempEnv, "APP_VERSION=5.0.3\n");

        // 模拟连续两次升级：5.0.3 -> 5.0.4 -> 5.1.1
        $this->assertTrue(update_env_app_version('5.0.4', $this->tempEnv));
        $this->assertTrue(update_env_app_version('5.1.1', $this->tempEnv));

        $content = file_get_contents($this->tempEnv);
        $this->assertSame("APP_VERSION=5.1.1\n", $content);
    }
}
