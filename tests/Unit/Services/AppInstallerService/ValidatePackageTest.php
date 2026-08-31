<?php

namespace Tests\Unit\Services\AppInstallerService;

use App\Services\AppInstallerService;
use Illuminate\Support\Facades\File;
use ZipArchive;

/**
 * 应用包结构校验测试
 *
 * 覆盖 validatePackage 的深度校验逻辑：
 * manifest 位置（根目录 / 顶层包装目录）、providers/hooks/install 类文件
 * 存在性、命名空间与目录名一致性、manifest 字段类型、路径穿越安全。
 */
class ValidatePackageTest extends AppInstallerServiceTestCase
{
    protected AppInstallerService $service;

    protected string $tmpDir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(AppInstallerService::class);
        $this->tmpDir = storage_path('app/testing/validate_package_'.uniqid());
        File::ensureDirectoryExists($this->tmpDir);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->tmpDir);
        parent::tearDown();
    }

    /**
     * 构建测试用 zip 包，键为包内路径，值为内容；以 / 结尾的键表示目录
     */
    protected function buildZip(array $files, string $name = 'test.zip'): string
    {
        $path = $this->tmpDir.'/'.$name;
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        foreach ($files as $entry => $content) {
            if (str_ends_with($entry, '/')) {
                $zip->addEmptyDir(rtrim($entry, '/'));
            } else {
                $zip->addFromString($entry, $content);
            }
        }
        $zip->close();

        return $path;
    }

    protected function manifest(array $overrides = []): string
    {
        return json_encode(array_merge([
            'id' => 'cmspro.demo',
            'name' => '演示应用',
            'description' => '用于包校验测试的演示应用',
            'version' => '1.0.0',
            'author' => 'CmsPro',
            'providers' => ['ServiceProvider'],
        ], $overrides), JSON_UNESCAPED_UNICODE);
    }

    protected function serviceProvider(string $namespace = 'App\\Apps\\CmsproDemo'): string
    {
        return "<?php\n\nnamespace {$namespace};\n\nclass ServiceProvider extends \\Illuminate\\Support\\ServiceProvider\n{\n}\n";
    }

    public function test_standard_root_package_passes(): void
    {
        $zipPath = $this->buildZip([
            'manifest.json' => $this->manifest(),
            'ServiceProvider.php' => $this->serviceProvider(),
        ]);

        $result = $this->service->validatePackage($zipPath);

        $this->assertSame(0, $result['code'], $result['message'] ?? '');
        $this->assertSame('cmspro.demo', $result['data']['manifest']['id']);
        $this->assertSame('', $result['data']['wrapper_prefix']);
    }

    public function test_wrapper_directory_package_passes_with_prefix(): void
    {
        $zipPath = $this->buildZip([
            'CmsproDemo/' => '',
            'CmsproDemo/manifest.json' => $this->manifest(),
            'CmsproDemo/ServiceProvider.php' => $this->serviceProvider(),
        ]);

        $result = $this->service->validatePackage($zipPath);

        $this->assertSame(0, $result['code'], $result['message'] ?? '');
        $this->assertSame('CmsproDemo', $result['data']['wrapper_prefix']);
    }

    public function test_missing_manifest_fails(): void
    {
        $zipPath = $this->buildZip([
            'ServiceProvider.php' => $this->serviceProvider(),
        ]);

        $result = $this->service->validatePackage($zipPath);

        $this->assertSame(50002, $result['code']);
        $this->assertStringContainsString('manifest.json', $result['message']);
    }

    public function test_missing_provider_file_fails(): void
    {
        $zipPath = $this->buildZip([
            'manifest.json' => $this->manifest(),
        ]);

        $result = $this->service->validatePackage($zipPath);

        $this->assertSame(50002, $result['code']);
        $this->assertStringContainsString('服务提供者', $result['message']);
    }

    public function test_provider_namespace_mismatch_fails(): void
    {
        $zipPath = $this->buildZip([
            'manifest.json' => $this->manifest(),
            'ServiceProvider.php' => $this->serviceProvider('App\\Apps\\CmsproDemoWrong'),
        ]);

        $result = $this->service->validatePackage($zipPath);

        $this->assertSame(50002, $result['code']);
        $this->assertStringContainsString('命名空间', $result['message']);
    }

    public function test_provider_sub_namespace_allowed(): void
    {
        $zipPath = $this->buildZip([
            'manifest.json' => $this->manifest([
                'providers' => ['Providers\\DemoProvider'],
            ]),
            'Providers/DemoProvider.php' => "<?php\n\nnamespace App\\Apps\\CmsproDemo\\Providers;\n\nclass DemoProvider extends \\Illuminate\\Support\\ServiceProvider\n{\n}\n",
            'ServiceProvider.php' => $this->serviceProvider(),
        ]);

        $result = $this->service->validatePackage($zipPath);

        $this->assertSame(0, $result['code'], $result['message'] ?? '');
    }

    public function test_declared_hooks_missing_file_fails(): void
    {
        $zipPath = $this->buildZip([
            'manifest.json' => $this->manifest(['hooks' => 'Hooks']),
            'ServiceProvider.php' => $this->serviceProvider(),
        ]);

        $result = $this->service->validatePackage($zipPath);

        $this->assertSame(50002, $result['code']);
        $this->assertStringContainsString('Hooks', $result['message']);
    }

    public function test_declared_hooks_with_file_passes(): void
    {
        $zipPath = $this->buildZip([
            'manifest.json' => $this->manifest(['hooks' => 'Hooks']),
            'ServiceProvider.php' => $this->serviceProvider(),
            'Hooks.php' => "<?php\n\nnamespace App\\Apps\\CmsproDemo;\n\nclass Hooks\n{\n}\n",
        ]);

        $result = $this->service->validatePackage($zipPath);

        $this->assertSame(0, $result['code'], $result['message'] ?? '');
    }

    public function test_manifest_missing_required_field_fails(): void
    {
        $zipPath = $this->buildZip([
            'manifest.json' => $this->manifest(['providers' => null]),
            'ServiceProvider.php' => $this->serviceProvider(),
        ]);

        $result = $this->service->validatePackage($zipPath);

        $this->assertSame(50002, $result['code']);
        $this->assertStringContainsString('providers', $result['message']);
    }

    public function test_providers_not_array_fails(): void
    {
        $zipPath = $this->buildZip([
            'manifest.json' => $this->manifest(['providers' => 'ServiceProvider']),
            'ServiceProvider.php' => $this->serviceProvider(),
        ]);

        $result = $this->service->validatePackage($zipPath);

        $this->assertSame(50002, $result['code']);
        $this->assertStringContainsString('providers', $result['message']);
    }

    public function test_invalid_version_fails(): void
    {
        $zipPath = $this->buildZip([
            'manifest.json' => $this->manifest(['version' => 'abc']),
            'ServiceProvider.php' => $this->serviceProvider(),
        ]);

        $result = $this->service->validatePackage($zipPath);

        $this->assertSame(50002, $result['code']);
        $this->assertStringContainsString('版本号', $result['message']);
    }

    public function test_invalid_app_id_format_fails(): void
    {
        $zipPath = $this->buildZip([
            'manifest.json' => $this->manifest(['id' => 'cmspro.tvbox.player']),
            'ServiceProvider.php' => $this->serviceProvider(),
        ]);

        $result = $this->service->validatePackage($zipPath);

        $this->assertSame(50002, $result['code']);
        $this->assertStringContainsString('应用ID', $result['message']);
    }

    public function test_path_traversal_entry_fails(): void
    {
        $zipPath = $this->buildZip([
            'manifest.json' => $this->manifest(),
            'ServiceProvider.php' => $this->serviceProvider(),
        ]);

        // 向已有包中追加路径穿越条目
        $zip = new ZipArchive;
        $zip->open($zipPath);
        $zip->addFromString('../evil.php', '<?php');
        $zip->close();

        $result = $this->service->validatePackage($zipPath);

        $this->assertSame(50001, $result['code']);
        $this->assertStringContainsString('非法路径', $result['message']);
    }

    public function test_new_app_id_format_check(): void
    {
        $method = new \ReflectionMethod($this->service, 'checkNewAppIdFormat');

        // 单段式：新应用拒绝
        $result = $method->invoke($this->service, ['id' => 'demo']);
        $this->assertSame(50002, $result['code']);
        $this->assertStringContainsString('开发者标识', $result['message']);

        // 两段式：通过
        $this->assertNull($method->invoke($this->service, ['id' => 'cmspro.demo']));
    }

    public function test_legacy_app_id_whitelist_passes(): void
    {
        $method = new \ReflectionMethod($this->service, 'checkNewAppIdFormat');

        // 白名单内的存量单段式应用：放行
        foreach (['friendlink', 'onlinepay', 'payment', 'cmsprohome'] as $legacyId) {
            $this->assertNull($method->invoke($this->service, ['id' => $legacyId]));
        }
    }

    public function test_non_whitelisted_single_segment_app_id_fails(): void
    {
        $method = new \ReflectionMethod($this->service, 'checkNewAppIdFormat');

        // 白名单外的单段式 app_id：仍拒绝
        $result = $method->invoke($this->service, ['id' => 'newtool']);
        $this->assertSame(50002, $result['code']);
        $this->assertStringContainsString('两段式', $result['message']);
    }
}
