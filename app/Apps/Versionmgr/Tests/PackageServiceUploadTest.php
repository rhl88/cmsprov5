<?php

namespace App\Apps\Versionmgr\Tests;

use App\Apps\Versionmgr\Services\PackageService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Tests\TestCase;
use ZipArchive;

/**
 * 升级包上传测试。
 *
 * 覆盖场景：同版本升级包重复上传（同名覆盖）时，不能删除刚上传的文件后再读取文件大小，
 * 否则会触发 filesize(): stat failed 导致升级包无法重新上传、系统无法重新执行升级。
 */
class PackageServiceUploadTest extends TestCase
{
    use RefreshDatabase;

    private string $packageFile = 'cmspro-5.1.11-to-5.1.12.zip';

    /**
     * 清库前安全护栏，防止 RefreshDatabase 清空真实业务库
     */
    protected function beforeRefreshingDatabase(): void
    {
        $connection = (string) config('database.default');
        $database = (string) config("database.connections.{$connection}.database");

        if ($connection !== 'sqlite' || $database !== ':memory:') {
            $this->fail(
                "检测到当前数据库连接为 [{$connection} => {$database}]，并非 sqlite :memory: 内存库。"
                . '为防止 RefreshDatabase 的 migrate:fresh 清空真实业务库，已中止测试。'
                . '请改用 `php artisan test` 运行（会加载 code/phpunit.xml 锁定内存库）。'
            );
        }
    }

    protected function afterRefreshingDatabase(): void
    {
        Artisan::call('migrate', [
            '--path' => app_path('Apps/Versionmgr/Migrations'),
            '--realpath' => true,
            '--force' => true,
        ]);
    }

    protected function tearDown(): void
    {
        File::delete(storage_path('app_versionmgr/packages/' . $this->packageFile));
        File::delete(File::glob(storage_path('app_versionmgr/packages/upload_*.zip')) ?: []);

        parent::tearDown();
    }

    public function test_reupload_same_package_should_succeed(): void
    {
        $service = app(PackageService::class);

        $first = $service->uploadPackage($this->makeUploadedPackage());
        $this->assertSame(0, $first['code'], $first['message'] ?? '首次上传失败');
        $this->assertFileExists(storage_path('app_versionmgr/packages/' . $this->packageFile));

        // 同名覆盖上传：旧记录指向的就是刚上传的文件，修复前会因先删文件再取大小而报
        // filesize(): stat failed
        $second = $service->uploadPackage($this->makeUploadedPackage());

        $this->assertSame(0, $second['code'], $second['message'] ?? '重复上传失败');
        $this->assertFileExists(storage_path('app_versionmgr/packages/' . $this->packageFile));
        $this->assertGreaterThan(0, (int) $second['data']['package_size']);
    }

    /**
     * 构造含 upgrade.json 的上传文件
     */
    private function makeUploadedPackage(): UploadedFile
    {
        $zipPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . uniqid('pkg_', true) . '.zip';

        $zip = new ZipArchive();
        $zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $zip->addFromString('upgrade.json', json_encode([
            'from_version' => '5.1.11',
            'to_version' => '5.1.12',
            'build' => '20261110',
            'changelog' => '测试重复上传',
        ], JSON_UNESCAPED_UNICODE));
        $zip->close();

        return new UploadedFile($zipPath, $this->packageFile, 'application/zip', null, true);
    }
}