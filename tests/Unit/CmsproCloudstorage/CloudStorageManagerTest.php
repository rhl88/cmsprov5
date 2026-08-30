<?php

namespace Tests\Unit\CmsproCloudstorage;

use App\Apps\CmsproCloudstorage\Services\CloudStorageManager;
use App\Apps\CmsproCloudstorage\Services\Drivers\CosDriver;
use App\Apps\CmsproCloudstorage\Services\Drivers\FtpDriver;
use App\Apps\CmsproCloudstorage\Services\Drivers\OssDriver;
use App\Apps\CmsproCloudstorage\Services\Drivers\QiniuDriver;
use App\Apps\CmsproCloudstorage\Services\SettingService;

/**
 * CloudStorageManager 单元测试
 *
 * 测试清单：
 * - M-01: 未启用时驱动为 null（回退本地）
 * - M-02: 配置不完整时给出中文原因
 * - M-03: OSS 配置齐全时驱动就绪
 * - M-04: 对象键按类型目录 + 应用隔离 + 日期分层生成
 * - M-05: 关闭日期分层 / 应用隔离后的键结构
 * - M-06: 全局前缀生效
 * - M-07: 各驱动 URL 生成（默认域名 + 自定义域名）
 * - M-08: 七牛未配置域名时 URL 生成抛可懂异常
 */
class CloudStorageManagerTest extends CloudStorageTestCase
{
    private CloudStorageManager $manager;

    protected function setUp(): void
    {
        parent::setUp();
        $this->manager = new CloudStorageManager();
    }

    // M-01: 未启用时驱动为 null
    public function test_driver_is_null_when_disabled(): void
    {
        $this->setSetting('enabled', '0');

        $manager = new CloudStorageManager();

        $this->assertNull($manager->driver());
        $this->assertFalse($manager->isReady());
        $this->assertStringContainsString('云存储已关闭', (string) $manager->reason());
    }

    // M-02: 配置不完整时给出中文原因
    public function test_reason_lists_missing_config(): void
    {
        $this->setSetting('enabled', '1');
        $this->setSetting('driver', 'oss');

        $manager = new CloudStorageManager();
        $reason = (string) $manager->reason();

        $this->assertStringContainsString('阿里云 OSS 配置不完整', $reason);
        $this->assertStringContainsString('AccessKey ID', $reason);
        $this->assertStringContainsString('回退本地', $reason);
    }

    // M-03: OSS 配置齐全时驱动就绪
    public function test_oss_driver_ready(): void
    {
        $this->configureOss();

        $manager = new CloudStorageManager();

        $this->assertTrue($manager->isReady());
        $this->assertInstanceOf(OssDriver::class, $manager->driver());
        $this->assertNull($manager->reason());
    }

    // M-04: 对象键按类型目录 + 应用隔离 + 日期分层生成
    public function test_build_key_structure(): void
    {
        $this->configureOss();
        $manager = new CloudStorageManager();

        $key = $manager->buildKey('image', 'cmspro.forum', 'png');

        $this->assertStringStartsWith('images/cmspro.forum/' . date('Y/m/d') . '/', $key);
        $this->assertStringEndsWith('.png', $key);
        $this->assertSame(1, preg_match('#^images/cmspro\.forum/\d{4}/\d{2}/\d{2}/[A-Za-z0-9]{40}\.png$#', $key));

        $this->assertStringStartsWith('media/', $manager->buildKey('video', null, 'mp4'));
        $this->assertStringStartsWith('files/', $manager->buildKey('file', null, 'pdf'));
    }

    // M-05: 关闭日期分层与应用隔离后的键结构
    public function test_build_key_without_date_and_app_dir(): void
    {
        $this->configureOss();
        $this->setSetting('dir_with_date', '0');
        $this->setSetting('with_app_dir', '0');

        $manager = new CloudStorageManager();
        $key = $manager->buildKey('image', 'cmspro.forum', 'jpg');

        $this->assertSame(1, preg_match('#^images/[A-Za-z0-9]{40}\.jpg$#', $key), '实际键：' . $key);
    }

    // M-06: 全局前缀生效
    public function test_build_key_with_global_prefix(): void
    {
        $this->configureOss();
        $this->setSetting('key_prefix', 'cmspro/');
        $this->setSetting('dir_with_date', '0');
        $this->setSetting('with_app_dir', '0');

        $manager = new CloudStorageManager();

        $this->assertStringStartsWith('cmspro/images/', $manager->buildKey('image', null, 'png'));
    }

    // M-07: 各驱动 URL 生成
    public function test_url_generation_for_each_driver(): void
    {
        // OSS 默认域名
        $oss = new OssDriver([
            'oss_bucket' => 'my-bucket',
            'oss_endpoint' => 'https://oss-cn-hangzhou.aliyuncs.com',
        ]);
        $this->assertSame('https://my-bucket.oss-cn-hangzhou.aliyuncs.com/images/a.png', $oss->url('images/a.png'));

        // OSS 自定义 CDN 域名优先
        $ossCdn = new OssDriver([
            'oss_bucket' => 'my-bucket',
            'oss_endpoint' => 'oss-cn-hangzhou.aliyuncs.com',
            'oss_domain' => 'https://cdn.example.com/',
        ]);
        $this->assertSame('https://cdn.example.com/images/a.png', $ossCdn->url('images/a.png'));

        // COS 默认域名自动补全 -APPID 后缀
        $cos = new CosDriver([
            'cos_bucket' => 'mybucket',
            'cos_app_id' => '1250000000',
            'cos_region' => 'ap-guangzhou',
        ]);
        $this->assertSame(
            'https://mybucket-1250000000.cos.ap-guangzhou.myqcloud.com/media/a.mp4',
            $cos->url('media/a.mp4')
        );

        // COS 桶名已带 -APPID 时不重复拼接
        $cosFull = new CosDriver([
            'cos_bucket' => 'mybucket-1250000000',
            'cos_app_id' => '1250000000',
            'cos_region' => 'ap-guangzhou',
        ]);
        $this->assertSame(
            'https://mybucket-1250000000.cos.ap-guangzhou.myqcloud.com/files/a.pdf',
            $cosFull->url('files/a.pdf')
        );

        // 七牛使用配置域名
        $qiniu = new QiniuDriver(['qiniu_domain' => 'https://static.example.com']);
        $this->assertSame('https://static.example.com/images/a.png', $qiniu->url('images/a.png'));

        // FTP 使用配置域名
        $ftp = new FtpDriver(['ftp_domain' => 'https://ftp.example.com']);
        $this->assertSame('https://ftp.example.com/images/a.png', $ftp->url('images/a.png'));
    }

    // M-08: 七牛未配置域名时 URL 生成抛可懂异常
    public function test_qiniu_url_requires_domain(): void
    {
        $qiniu = new QiniuDriver([]);

        $this->expectException(\App\Apps\CmsproCloudstorage\Services\Drivers\DriverException::class);
        $this->expectExceptionMessageMatches('/访问域名/');

        $qiniu->url('images/a.png');
    }

    // M-09: 对象键中的中文与空格被正确编码，且不含路径穿越片段
    public function test_key_encoding_and_traversal_guard(): void
    {
        $oss = new OssDriver(['oss_bucket' => 'b', 'oss_endpoint' => 'oss-cn-hangzhou.aliyuncs.com']);

        $reflection = new \ReflectionMethod($oss, 'encodeKey');
        $reflection->setAccessible(true);

        $this->assertSame('images/2026/%E5%A4%B4%E5%83%8F.png', $reflection->invoke($oss, 'images/2026/头像.png'));
        $this->assertSame('images/a%20b.png', $reflection->invoke($oss, 'images/a b.png'));

        $normalize = new \ReflectionMethod($oss, 'normalizeKey');
        $normalize->setAccessible(true);
        $this->assertSame('images/a.png', $normalize->invoke($oss, '/images//../../a.png'));
    }

    /**
     * 写入一套完整的 OSS 配置
     */
    private function configureOss(): void
    {
        $this->setSetting('enabled', '1');
        $this->setSetting('driver', 'oss');
        $this->setSetting('oss_access_key_id', 'test-ak');
        $this->setSetting('oss_access_key_secret', 'test-sk');
        $this->setSetting('oss_bucket', 'my-bucket');
        $this->setSetting('oss_endpoint', 'oss-cn-hangzhou.aliyuncs.com');
    }
}
