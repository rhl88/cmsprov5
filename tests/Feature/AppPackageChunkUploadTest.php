<?php

namespace Tests\Feature;

use App\Models\AdminRole;
use App\Models\AdminUser;
use App\Services\AppInstallerService;
use App\Services\AppPackageChunkUploadService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;
use ZipArchive;

/**
 * 应用包大文件分片上传测试
 *
 * 覆盖 AppPackageChunkUploadService 的类型白名单（仅 .zip）、大小限额、
 * 会话创建与续传返回，以及 chunk/init、chunk/upload、chunk/complete 三个
 * 接口的 HTTP 层行为；合并产物交由 AppInstallerService::installFromUploadedZip()
 * 校验的透传链路（以「缺少 manifest.json」的无效包验证，不触发真实安装）。
 */
class AppPackageChunkUploadTest extends TestCase
{
    use RefreshDatabase;

    protected AdminUser $admin;

    /** 测试专用应用包目录（替代真实 storage/app_packages），tearDown 统一清理 */
    protected string $packagePath;

    /** 本次测试产生的临时文件路径，tearDown 统一清理 */
    protected array $createdFiles = [];

    /** 本次测试创建的分片会话 upload_id，tearDown 只删这些目录 */
    protected array $createdSessions = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = AdminUser::create([
            'username' => 'admin',
            'password' => Hash::make('password'),
            'name' => '测试管理员',
            'status' => 1,
        ]);

        // 真实后台的超管拥有全部权限；分片接口复用 admin.apps.upload，
        // 测试夹具必须提供等价授权，否则三接口会因权限闸门返回 403
        $this->admin->roles()->attach(AdminRole::create([
            'name' => '超级管理员',
            'code' => 'super_admin',
            'status' => 1,
        ])->id);

        // 包目录指向测试专用临时目录：complete 会真实写入 zip，禁止污染线上 app_packages
        $this->packagePath = storage_path('framework/testing/app-packages');
        File::deleteDirectory($this->packagePath);
        config(['apps.package_path' => $this->packagePath]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->packagePath);

        foreach ($this->createdFiles as $path) {
            File::delete($path);
        }

        // 只清理本测试自己创建的会话目录，与附件分片测试同一套保护约定
        foreach ($this->createdSessions as $uploadId) {
            File::deleteDirectory(storage_path('app/upload-chunks/'.$uploadId));
        }

        parent::tearDown();
    }

    protected function service(): AppPackageChunkUploadService
    {
        return app(AppPackageChunkUploadService::class);
    }

    /**
     * 32 位十六进制的合法 upload_id 样例（'0' 右对齐填充，避免跨用例目录串扰）
     */
    protected function fakeIdentifier(string $suffix): string
    {
        return substr(str_repeat('0', 32).$suffix, -32);
    }

    protected function trackSession(string $uploadId): string
    {
        $this->createdSessions[] = basename($uploadId);

        return $uploadId;
    }

    /**
     * 构造一个真实 zip 应用包（可选包含 manifest.json），返回路径并登记清理
     */
    protected function makeZip(bool $withManifest = true, int $paddingBytes = 0): string
    {
        $path = storage_path('framework/testing/package-'.uniqid('', true).'.zip');
        File::ensureDirectoryExists(dirname($path));

        $zip = new ZipArchive;
        $this->assertTrue($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true);

        if ($withManifest) {
            $zip->addFromString('manifest.json', json_encode([
                'id' => 'tester.chunkdemo',
                'name' => '分片测试应用',
                'version' => '1.0.0',
                'providers' => ['Providers/DemoProvider.php'],
            ], JSON_UNESCAPED_UNICODE));
            $zip->addFromString('Providers/DemoProvider.php', '<?php namespace App\Apps\TesterChunkdemo;');
        } else {
            $zip->addFromString('readme.txt', 'no manifest here');
        }

        // 填充数据：随机字节不可压缩，保证包体积真实超过分片大小、走会话通道
        if ($paddingBytes > 0) {
            $zip->addFromString('data.bin', random_bytes($paddingBytes));
        }
        $zip->close();

        $this->createdFiles[] = $path;

        return $path;
    }

    /**
     * 将真实文件按 chunk_size 切片写入指定会话目录（模拟分片全部落盘）
     */
    protected function fillSessionWithFile(string $identifier, string $filePath): void
    {
        $dir = storage_path('app/upload-chunks/'.$identifier);
        $chunkSize = $this->service()->calculateChunkSize('package');
        $content = File::get($filePath);
        $size = strlen($content);
        $totalChunks = (int) ceil($size / $chunkSize);

        for ($index = 0; $index < $totalChunks; $index++) {
            File::put($dir.'/'.$index.'.part', substr($content, $index * $chunkSize, $chunkSize));
        }
    }

    public function test_init_小zip走单请求通道且不留目录(): void
    {
        $chunkSize = $this->service()->calculateChunkSize('package');
        $identifier = $this->fakeIdentifier('c0');

        $result = $this->service()->init('small.zip', $chunkSize, $identifier);

        $this->assertSame(0, $result['code']);
        $this->assertSame(['use_chunk' => false], $result['data']);
        $this->assertDirectoryDoesNotExist(storage_path('app/upload-chunks/'.$identifier));
    }

    public function test_init_拒绝非zip扩展名且不留目录(): void
    {
        $identifier = $this->fakeIdentifier('c1');

        $result = $this->service()->init('virus.exe', 1048576, $identifier);

        $this->assertSame(40201, $result['code']);
        $this->assertStringContainsString('不支持的文件类型', $result['message']);
        $this->assertDirectoryDoesNotExist(storage_path('app/upload-chunks/'.$identifier));
    }

    public function test_init_应用包超过大小上限被拒绝(): void
    {
        $identifier = $this->fakeIdentifier('c2');

        // 2GB + 1 字节，触发 AppPackageChunkUploadService 的固定兜底限额
        $result = $this->service()->init('big.zip', 2 * 1048576 * 1048576 + 1, $identifier);

        $this->assertSame(40201, $result['code']);
        $this->assertStringContainsString('应用包大小超过限制', $result['message']);
        $this->assertStringContainsString('2048MB', $result['message']);
        $this->assertDirectoryDoesNotExist(storage_path('app/upload-chunks/'.$identifier));
    }

    public function test_init_大zip创建会话且类型为package(): void
    {
        $identifier = $this->trackSession($this->fakeIdentifier('c3'));
        $chunkSize = $this->service()->calculateChunkSize('package');
        $size = $chunkSize * 2 + 12345;

        $result = $this->service()->init('demo.zip', $size, $identifier);

        $this->assertSame(0, $result['code']);
        $this->assertTrue($result['data']['use_chunk']);
        $this->assertSame($identifier, $result['data']['upload_id']);
        $this->assertSame($chunkSize, $result['data']['chunk_size']);
        $this->assertSame(3, $result['data']['total_chunks']);
        $this->assertSame([], $result['data']['uploaded']);

        $meta = json_decode(File::get(storage_path('app/upload-chunks/'.$identifier.'/meta.json')), true);
        $this->assertSame('demo.zip', $meta['name']);
        $this->assertSame('package', $meta['category']);
    }

    public function test_init_重复初始化返回已收分片实现续传(): void
    {
        $identifier = $this->trackSession($this->fakeIdentifier('c4'));
        $chunkSize = $this->service()->calculateChunkSize('package');
        $size = $chunkSize * 4;
        $dir = storage_path('app/upload-chunks/'.$identifier);

        $this->service()->init('demo.zip', $size, $identifier);
        File::put($dir.'/0.part', 'x');
        File::put($dir.'/2.part', 'x');

        $result = $this->service()->init('demo.zip', $size, $identifier);

        $this->assertSame(0, $result['code']);
        $this->assertSame([0, 2], $result['data']['uploaded']);
        $this->assertSame(4, $result['data']['total_chunks']);
    }

    public function test_installFromUploadedZip_包无效时报错并删除包文件(): void
    {
        // 直接验证重构后的入口：校验失败走 50002，且 finally 语义删除包文件
        $zipPath = $this->makeZip(false);

        $result = app(AppInstallerService::class)->installFromUploadedZip($zipPath);

        $this->assertSame(50002, $result['code']);
        $this->assertStringContainsString('manifest.json', $result['message']);
        $this->assertFileDoesNotExist($zipPath, '校验失败的包必须被删除');
    }

    public function test_complete_合并产物交由安装器校验并透传业务错误(): void
    {
        // 用「缺少 manifest.json」的无效包走完整分片链路：
        // 验证 complete → 移动 package_path → installFromUploadedZip 的接线，
        // 以及业务错误码原样透传（不被吞成通用的 40201）、包文件与会话目录清理
        $zipPath = $this->makeZip(false, $this->service()->calculateChunkSize('package') + 2048);
        $identifier = $this->trackSession($this->fakeIdentifier('c5'));
        $size = filesize($zipPath);
        $chunkSize = $this->service()->calculateChunkSize('package');
        $this->assertGreaterThan($chunkSize, $size, '测试包必须大于分片大小才能走会话通道');

        $init = $this->service()->init('broken.zip', $size, $identifier);
        $this->assertSame(0, $init['code'], $init['message']);

        $this->fillSessionWithFile($identifier, $zipPath);

        $result = $this->service()->complete($identifier, 'broken.zip', []);

        $this->assertSame(50002, $result['code'], '安装器业务错误码必须原样透传');
        $this->assertStringContainsString('manifest.json', $result['message']);
        // 包文件已被安装器 finally 删除，会话目录（含 merged.bin）已被回收
        $this->assertFileDoesNotExist($this->packagePath.'/broken.zip');
        $this->assertDirectoryDoesNotExist(storage_path('app/upload-chunks/'.$identifier));
    }

    public function test_chunk_init_接口未登录被拒绝(): void
    {
        $response = $this->postJson('/api/admin/apps/chunk/init', [
            'name' => 'demo.zip', 'size' => 1048576, 'identifier' => $this->fakeIdentifier('c6'),
        ]);

        // auth:admin 中间件的 JSON 渲染固定为 401 + 40003，见 bootstrap/app.php
        $response->assertStatus(401);
        $this->assertSame(40003, $response->json('code'));
    }

    public function test_chunk_init_接口无上传权限被拒绝(): void
    {
        $viewer = AdminUser::create([
            'username' => 'viewer',
            'password' => Hash::make('password'),
            'name' => '只读管理员',
            'status' => 1,
        ]);

        $response = $this->actingAs($viewer, 'admin')->postJson('/api/admin/apps/chunk/init', [
            'name' => 'demo.zip', 'size' => 1048576, 'identifier' => $this->fakeIdentifier('c7'),
        ]);

        // 分片接口必须复用既有 admin.apps.upload 权限，
        // 不能因中间件按 URI 推导出的权限码未登记在权限表而被放行
        $response->assertStatus(403);
        $this->assertSame(40301, $response->json('code'));
    }

    public function test_chunk_init_接口zip创建会话非zip被拒绝(): void
    {
        $identifier = $this->trackSession($this->fakeIdentifier('c8'));
        $chunkSize = $this->service()->calculateChunkSize('package');

        $big = $this->actingAs($this->admin, 'admin')->postJson('/api/admin/apps/chunk/init', [
            'name' => 'demo.zip', 'size' => $chunkSize * 2, 'identifier' => $identifier,
        ]);
        $big->assertOk()
            ->assertJsonPath('code', 0)
            ->assertJsonPath('data.use_chunk', true)
            ->assertJsonPath('data.upload_id', $identifier)
            ->assertJsonPath('data.total_chunks', 2);

        $bad = $this->actingAs($this->admin, 'admin')->postJson('/api/admin/apps/chunk/init', [
            'name' => 'virus.exe', 'size' => $chunkSize * 2, 'identifier' => $this->fakeIdentifier('c9'),
        ]);
        $bad->assertOk()->assertJsonPath('code', 40201);
    }

    public function test_chunk_upload_接口落盘分片(): void
    {
        $identifier = $this->trackSession($this->fakeIdentifier('ca'));
        $chunkSize = $this->service()->calculateChunkSize('package');
        $this->service()->init('demo.zip', $chunkSize * 2, $identifier);

        $part = storage_path('framework/testing/chunk-'.uniqid('', true).'.part');
        File::ensureDirectoryExists(dirname($part));
        File::put($part, str_repeat('x', 1024));
        $this->createdFiles[] = $part;

        $response = $this->actingAs($this->admin, 'admin')->post(
            '/api/admin/apps/chunk/upload',
            [
                'upload_id' => $identifier,
                'chunk_index' => 0,
                'chunk' => new UploadedFile($part, 'chunk_0.part', 'application/octet-stream', null, true),
            ],
            ['Accept' => 'application/json']
        );

        $response->assertOk()->assertJsonPath('code', 0)->assertJsonPath('data.received', 1);
        $this->assertFileExists(storage_path('app/upload-chunks/'.$identifier.'/0.part'));
    }
}
