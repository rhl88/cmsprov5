<?php

namespace Tests\Feature\Services;

use App\Models\AppModel;
use App\Services\AppIconService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * 应用图标静态化服务测试
 *
 * 覆盖：首次惰性复制、未变更不重复复制、源更新后覆盖、缺图标回退动态接口、
 * svg/png 扩展名切换、卸载清理、app_id 路径安全。
 */
class AppIconServiceTest extends TestCase
{
    use RefreshDatabase;

    private string $appDir;

    private string $publicDir;

    private AppIconService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->appDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'cmspro-icon-app-' . uniqid();
        $this->publicDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'cmspro-icon-public-' . uniqid();
        File::ensureDirectoryExists($this->appDir);
        File::ensureDirectoryExists($this->publicDir);

        $this->service = new AppIconService($this->publicDir);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->appDir);
        File::deleteDirectory($this->publicDir);

        parent::tearDown();
    }

    public function test_已安装应用首次访问图标时惰性复制到静态目录(): void
    {
        $app = $this->makeApp('cmspro.demo', '<svg id="demo"></svg>');

        $url = $this->service->urlFor($app);

        $this->assertStringContainsString('/app-icons/cmspro.demo.svg', $url);
        $this->assertStringContainsString('?v=', $url);
        $this->assertFileExists($this->publicDir . '/cmspro.demo.svg');
        $this->assertSame('<svg id="demo"></svg>', file_get_contents($this->publicDir . '/cmspro.demo.svg'));
    }

    public function test_源图标未更新时不会重复复制(): void
    {
        $app = $this->makeApp('cmspro.cache', '<svg id="old"></svg>');
        touch($this->appDir . '/icon.svg', time() - 60);

        $this->service->urlFor($app);
        file_put_contents($this->publicDir . '/cmspro.cache.svg', 'cached-marker');

        $fresh = new AppIconService($this->publicDir);
        $fresh->urlFor($app);

        $this->assertSame('cached-marker', file_get_contents($this->publicDir . '/cmspro.cache.svg'));
    }

    public function test_源图标更新后重新复制(): void
    {
        $app = $this->makeApp('cmspro.update', '<svg id="v1"></svg>');
        $this->service->urlFor($app);

        file_put_contents($this->appDir . '/icon.svg', '<svg id="v2"></svg>');
        touch($this->appDir . '/icon.svg', time() + 5);

        $fresh = new AppIconService($this->publicDir);
        $fresh->urlFor($app);

        $this->assertSame('<svg id="v2"></svg>', file_get_contents($this->publicDir . '/cmspro.update.svg'));
    }

    public function test_应用没有图标文件时回退到动态接口(): void
    {
        $app = AppModel::create([
            'app_id' => 'cmspro.noicon',
            'name' => '无图标应用',
            'version' => '1.0.0',
            'path' => $this->appDir,
            'status' => 1,
        ]);

        $url = $this->service->urlFor($app);

        $this->assertStringContainsString('/api/app/cmspro.noicon/icon', $url);
        $this->assertFileDoesNotExist($this->publicDir . '/cmspro.noicon.svg');
    }

    public function test_应用没有图标文件时可指定回退地址(): void
    {
        $app = AppModel::create([
            'app_id' => 'cmspro.customfallback',
            'name' => '自定义回退',
            'version' => '1.0.0',
            'path' => $this->appDir,
            'status' => 1,
        ]);

        $url = $this->service->urlFor($app, 'https://example.com/fallback.svg');

        $this->assertSame('https://example.com/fallback.svg', $url);
    }

    public function test_扩展名从svg切换到png时清理旧文件(): void
    {
        $app = $this->makeApp('cmspro.switch', '<svg id="old"></svg>');
        $this->service->sync($app);

        unlink($this->appDir . '/icon.svg');
        file_put_contents($this->appDir . '/icon.png', 'png-binary');

        $this->service->sync($app);
        $url = (new AppIconService($this->publicDir))->urlFor($app);

        $this->assertStringContainsString('/app-icons/cmspro.switch.png', (string) $url);
        $this->assertFileExists($this->publicDir . '/cmspro.switch.png');
        $this->assertFileDoesNotExist($this->publicDir . '/cmspro.switch.svg');
    }

    public function test_卸载后删除静态图标(): void
    {
        $app = $this->makeApp('cmspro.remove', '<svg id="remove"></svg>');
        $this->service->sync($app);
        $this->assertFileExists($this->publicDir . '/cmspro.remove.svg');

        $this->service->remove('cmspro.remove');

        $this->assertFileDoesNotExist($this->publicDir . '/cmspro.remove.svg');
    }

    public function test_非法app_id被清洗后仍落在发布目录内(): void
    {
        file_put_contents($this->appDir . '/icon.svg', '<svg id="safe"></svg>');

        $url = $this->service->urlForDirectory('../../evil', $this->appDir);
        $path = (string) parse_url($url, PHP_URL_PATH);

        $this->assertSame('/app-icons', dirname($path));
        $this->assertCount(1, File::files($this->publicDir));
    }

    /**
     * 构造临时应用目录与 apps 记录。
     */
    private function makeApp(string $appId, string $svg): AppModel
    {
        file_put_contents($this->appDir . '/icon.svg', $svg);

        return AppModel::create([
            'app_id' => $appId,
            'name' => $appId,
            'version' => '1.0.0',
            'path' => $this->appDir,
            'status' => 1,
        ]);
    }
}
