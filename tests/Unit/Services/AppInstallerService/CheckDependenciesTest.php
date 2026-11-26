<?php

namespace Tests\Unit\Services\AppInstallerService;

use App\Enums\AppStatus;
use App\Models\AppModel;
use App\Services\AppInstallerService;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

/**
 * 依赖检查提示文案测试
 *
 * 依赖应用展示名称解析链：数据库已安装记录 → 本地应用目录
 * manifest.json → 应用市场搜索（市场未启用时跳过）→ 回退 app_id。
 */
class CheckDependenciesTest extends AppInstallerServiceTestCase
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

    /**
     * 在 app/Apps/ 下创建临时测试应用（resolveAppDisplayName 扫描的固定路径）
     */
    protected function createLocalApp(string $dirName, string $appId, string $appName): void
    {
        $this->testAppDir = app_path('Apps/'.$dirName);
        File::ensureDirectoryExists($this->testAppDir);
        File::put($this->testAppDir.'/manifest.json', json_encode([
            'id' => $appId,
            'name' => $appName,
        ], JSON_UNESCAPED_UNICODE));
    }

    public function test_installed_app_name_used_in_message(): void
    {
        AppModel::create([
            'app_id' => 'friendlink',
            'name' => '友情链接',
            'status' => AppStatus::DISABLED->value,
        ]);

        $result = $this->invokeCheckDependencies([
            'dependencies' => ['app_ids' => ['friendlink']],
        ]);

        // 已安装未启用：提示启用，不引导重新安装
        $this->assertSame(50017, $result['code']);
        $this->assertSame('依赖应用「友情链接」已安装但未启用，请先在「应用管理」中启用后重试', $result['message']);
        $this->assertStringNotContainsString('市场', $result['message']);
    }

    public function test_local_manifest_name_used_when_not_installed(): void
    {
        $this->createLocalApp('TestResolveDeps', 'test.resolvedeps', '依赖解析测试');

        $result = $this->invokeCheckDependencies([
            'dependencies' => ['app_ids' => ['test.resolvedeps']],
        ]);

        // 未安装：引导到应用市场安装并启用
        $this->assertSame(50004, $result['code']);
        $this->assertSame('依赖应用「依赖解析测试」未安装，请到应用市场搜索「依赖解析测试」安装并启用后重试', $result['message']);
    }

    public function test_fallback_to_app_id_when_unresolvable(): void
    {
        $result = $this->invokeCheckDependencies([
            'dependencies' => ['app_ids' => ['no.where.to.find']],
        ]);

        $this->assertSame(50004, $result['code']);
        $this->assertSame('依赖应用「no.where.to.find」未安装，请到应用市场搜索「no.where.to.find」安装并启用后重试', $result['message']);
    }

    public function test_no_dependencies_passes(): void
    {
        $result = $this->invokeCheckDependencies([]);

        $this->assertNull($result);
    }

    public function test_single_missing_dependency_keeps_message_and_adds_data(): void
    {
        $result = $this->invokeCheckDependencies([
            'dependencies' => ['app_ids' => ['no.where.to.find']],
        ]);

        $this->assertSame(50004, $result['code']);
        $this->assertSame('依赖应用「no.where.to.find」未安装，请到应用市场搜索「no.where.to.find」安装并启用后重试', $result['message']);
        // 结构化依赖清单：前端错误弹窗据此提供「安装依赖」按钮（2.1.163）
        $this->assertSame([
            ['app_id' => 'no.where.to.find', 'name' => 'no.where.to.find'],
        ], $result['data']['missing_apps']);
        $this->assertSame([], $result['data']['disabled_apps']);
    }

    public function test_multiple_missing_dependencies_collected_in_order(): void
    {
        $this->createLocalApp('TestResolveMulti', 'test.resolvemulti', '多依赖测试');

        $result = $this->invokeCheckDependencies([
            'dependencies' => ['app_ids' => ['test.resolvemulti', 'a.dep', 'b.dep']],
        ]);

        $this->assertSame(50004, $result['code']);
        $this->assertSame('依赖应用「多依赖测试、a.dep、b.dep」未安装，请到应用市场搜索「多依赖测试、a.dep、b.dep」安装并启用后重试', $result['message']);
        $this->assertSame([
            ['app_id' => 'test.resolvemulti', 'name' => '多依赖测试'],
            ['app_id' => 'a.dep', 'name' => 'a.dep'],
            ['app_id' => 'b.dep', 'name' => 'b.dep'],
        ], $result['data']['missing_apps']);
        $this->assertSame([], $result['data']['disabled_apps']);
    }

    public function test_disabled_dependency_returns_structured_data(): void
    {
        AppModel::create([
            'app_id' => 'friendlink',
            'name' => '友情链接',
            'status' => AppStatus::DISABLED->value,
        ]);

        $result = $this->invokeCheckDependencies([
            'dependencies' => ['app_ids' => ['friendlink']],
        ]);

        $this->assertSame(50017, $result['code']);
        $this->assertSame([], $result['data']['missing_apps']);
        $this->assertSame([
            ['app_id' => 'friendlink', 'name' => '友情链接'],
        ], $result['data']['disabled_apps']);
    }

    public function test_resolve_display_name_direct(): void
    {
        // 本地 manifest 命中（不区分大小写）
        $this->createLocalApp('TestResolveDirect', 'test.resolvedirect', '直连测试');
        $this->assertSame('直连测试', $this->invokeResolve('test.resolvedirect'));

        // 未安装、无本地 manifest、市场未启用（测试环境默认关闭）→ 回退 app_id
        $this->assertSame('unknown.dep', $this->invokeResolve('unknown.dep'));
    }

    protected function invokeCheckDependencies(array $manifest): ?array
    {
        $method = new \ReflectionMethod($this->service, 'checkDependencies');

        return $method->invoke($this->service, $manifest);
    }

    protected function invokeResolve(string $appId): string
    {
        $method = new \ReflectionMethod($this->service, 'resolveAppDisplayName');

        return $method->invoke($this->service, $appId);
    }
}
