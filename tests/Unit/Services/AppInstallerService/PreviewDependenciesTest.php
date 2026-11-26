<?php

namespace Tests\Unit\Services\AppInstallerService;

use App\Services\AppInstallerService;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

/**
 * 安装前依赖预检测试（2.1.164 安装进度可视化）
 *
 * previewDependencies 在「下载应用包 → 检查依赖应用 → 执行安装」分步链路的
 * 第二阶段被调用：本地应用从应用目录读取 manifest 校验依赖；市场应用传缓存包
 * 路径由包内解析（zip 场景由安装集成链路覆盖，此处聚焦本地目录与错误分支）。
 */
class PreviewDependenciesTest extends AppInstallerServiceTestCase
{
    protected AppInstallerService $service;

    protected string $testAppDir = '';

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(AppInstallerService::class);

        if (! Schema::hasTable('apps')) {
            Schema::create('apps', function ($table) {
                $table->id();
                $table->string('app_id')->unique();
                $table->string('name');
                $table->string('description')->nullable();
                $table->string('version')->default('0.0.1');
                $table->string('author')->nullable();
                $table->string('path')->nullable();
                $table->unsignedTinyInteger('status')->default(0);
                $table->boolean('is_system')->default(false);
                $table->string('manifest')->nullable();
                $table->timestamp('install_time')->nullable();
                $table->timestamp('create_time')->nullable();
                $table->timestamp('update_time')->nullable();
            });
        }
    }

    protected function tearDown(): void
    {
        if ($this->testAppDir && is_dir($this->testAppDir)) {
            File::deleteDirectory($this->testAppDir);
        }
        parent::tearDown();
    }

    public function test_local_manifest_without_dependencies_passes(): void
    {
        $this->createLocalManifest([
            'id' => 'test.previewclean',
            'name' => '无依赖应用',
        ]);

        $result = $this->service->previewDependencies('test.previewclean');

        $this->assertSame(0, $result['code']);
    }

    public function test_local_manifest_missing_dependency_returns_structured_data(): void
    {
        $this->createLocalManifest([
            'id' => 'test.previewdep',
            'name' => '带依赖应用',
            'dependencies' => ['app_ids' => ['not.installed.dep']],
        ]);

        $result = $this->service->previewDependencies('test.previewdep');

        $this->assertSame(50004, $result['code']);
        $this->assertSame('not.installed.dep', $result['data']['missing_apps'][0]['app_id']);
        $this->assertSame([], $result['data']['disabled_apps']);
    }

    public function test_missing_local_manifest_returns_error(): void
    {
        $result = $this->service->previewDependencies('no.such.local.app');

        $this->assertSame(50002, $result['code']);
    }

    public function test_missing_cached_zip_returns_error(): void
    {
        $result = $this->service->previewDependencies('test.previewzip', '/nonexistent/preview.zip');

        $this->assertSame(50013, $result['code']);
    }

    protected function createLocalManifest(array $manifest): void
    {
        $dirName = str_replace('.', '', ucwords($manifest['id'], '.'));
        $this->testAppDir = app_path('Apps/' . $dirName);
        File::ensureDirectoryExists($this->testAppDir);
        File::put($this->testAppDir . '/manifest.json', json_encode($manifest, JSON_UNESCAPED_UNICODE));
    }
}
