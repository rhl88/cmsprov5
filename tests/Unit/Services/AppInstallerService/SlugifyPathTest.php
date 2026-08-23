<?php

namespace Tests\Unit\Services\AppInstallerService;

use App\Services\AppInstallerService;
use App\Services\HookManager;
use App\Services\AppMarketService;
use Tests\TestCase;

class SlugifyPathTest extends TestCase
{
    private AppInstallerService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $hookManager = $this->createMock(HookManager::class);
        $marketService = $this->createMock(AppMarketService::class);
        $this->service = new AppInstallerService($hookManager, $marketService);
    }

    /**
     * 通过反射调用受保护的 slugifyPath 方法。
     */
    private function callSlugifyPath(?string $path): string
    {
        $method = new \ReflectionMethod($this->service, 'slugifyPath');
        $method->setAccessible(true);
        return $method->invoke($this->service, $path);
    }

    public function test_basic_path(): void
    {
        $this->assertSame('admin_blog_posts', $this->callSlugifyPath('/admin/blog/posts'));
    }

    public function test_root_path(): void
    {
        $this->assertSame('home', $this->callSlugifyPath('/'));
    }

    public function test_empty_string(): void
    {
        $this->assertSame('root', $this->callSlugifyPath(''));
    }

    public function test_null_path(): void
    {
        $this->assertSame('root', $this->callSlugifyPath(null));
    }

    public function test_multiple_slashes(): void
    {
        $this->assertSame('admin_blog_posts', $this->callSlugifyPath('/admin//blog//posts/'));
    }

    public function test_uppercase_path(): void
    {
        $this->assertSame('admin_blog', $this->callSlugifyPath('/Admin/Blog'));
    }

    public function test_special_characters(): void
    {
        $this->assertSame('admin_blog_123', $this->callSlugifyPath('/admin/blog-123'));
    }

    public function test_path_with_query_string_like(): void
    {
        $this->assertSame('admin_blog_posts', $this->callSlugifyPath('/admin/blog/posts?id=1'));
    }
}
