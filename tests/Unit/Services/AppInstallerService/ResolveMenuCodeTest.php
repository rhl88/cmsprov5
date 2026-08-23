<?php

namespace Tests\Unit\Services\AppInstallerService;

use App\Services\AppInstallerService;
use App\Services\HookManager;
use App\Services\AppMarketService;
use Tests\TestCase;

class ResolveMenuCodeTest extends TestCase
{
    private AppInstallerService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $hookManager = $this->createMock(HookManager::class);
        $marketService = $this->createMock(AppMarketService::class);
        $this->service = new AppInstallerService($hookManager, $marketService);
    }

    private function callResolveMenuCode(array $menuData, string $appId, string $terminalType): string
    {
        $method = new \ReflectionMethod($this->service, 'resolveMenuCode');
        $method->setAccessible(true);
        return $method->invoke($this->service, $menuData, $appId, $terminalType);
    }

    public function test_uses_manifest_code_when_present(): void
    {
        $code = $this->callResolveMenuCode(
            ['code' => 'custom_code', 'path' => '/admin/blog'],
            'cmspro.blog',
            'admin'
        );
        $this->assertSame('custom_code', $code);
    }

    public function test_falls_back_to_slugified_path_when_no_code(): void
    {
        $code = $this->callResolveMenuCode(
            ['path' => '/admin/blog/posts'],
            'cmspro.blog',
            'admin'
        );
        $this->assertSame('admin_blog_posts', $code);
    }

    public function test_handles_empty_path_with_app_id_fallback(): void
    {
        $code = $this->callResolveMenuCode(
            ['path' => ''],
            'cmspro.blog',
            'admin'
        );
        // path 为空时，code 由 app_id + terminalType slug 化生成
        $this->assertSame('cmspro_blog_admin', $code);
    }

    public function test_invalid_manifest_code_falls_back_to_slug(): void
    {
        // manifest.code 含非法字符（大写）时，记录 warning 但回退到 slug 化
        $code = $this->callResolveMenuCode(
            ['code' => 'InvalidCode', 'path' => '/admin/blog'],
            'cmspro.blog',
            'admin'
        );
        $this->assertSame('admin_blog', $code);
    }
}
