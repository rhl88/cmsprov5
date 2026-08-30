<?php

namespace Tests\Unit\CmsproCloudstorage;

use App\Apps\CmsproCloudstorage\ServiceProvider;
use App\Apps\CmsproCloudstorage\Services\CloudAttachmentService;
use App\Apps\CmsproCloudstorage\Services\CloudStorageManager;
use App\Apps\CmsproCloudstorage\Services\Filesystem\CloudStorageAdapter;
use App\Apps\CmsproCloudstorage\Services\SettingService;
use App\Models\AdminUser;
use App\Models\Attachment;
use App\Services\AttachmentService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;

/**
 * 云存储应用集成测试
 *
 * 测试清单：
 * - I-01: 密钥加密入库且读取时自动解密
 * - I-02: 注册 ServiceProvider 后 AttachmentService 被接管为 CloudAttachmentService
 * - I-03: cloudstorage 磁盘可用且 url() 走云端
 * - I-04: 未启用时上传回退本地 public/uploads（行为与系统原生一致）
 * - I-05: 上传限制按本应用配置生效（MB → KB 换算）
 * - I-06: 后台设置页与附件管理页可正常访问
 * - I-07: 设置保存走白名单且拒绝非法访问域名
 */
class CloudStorageIntegrationTest extends CloudStorageTestCase
{
    protected function tearDown(): void
    {
        Storage::fake('public_uploads');
        parent::tearDown();
    }

    // I-01: 密钥加密入库且读取时自动解密
    public function test_secret_is_encrypted_at_rest(): void
    {
        $this->syncConfigGroups();

        $service = new SettingService();
        $service->save([
            'driver' => 'oss',
            'oss_access_key_id' => 'LTAI-test',
            'oss_access_key_secret' => 'my-secret-key',
            'oss_bucket' => 'my-bucket',
            'oss_endpoint' => 'oss-cn-hangzhou.aliyuncs.com',
        ]);

        $raw = \App\Models\ConfigItem::where('code', 'app_cmspro_cloudstorage_oss_access_key_secret')->value('value');

        // 库中必须是密文，绝不能出现明文
        $this->assertNotSame('my-secret-key', $raw);
        $this->assertStringStartsWith('eyJpdiI6', (string) $raw);

        // 读取时自动解密为明文
        $runtime = (new SettingService())->runtime();
        $this->assertSame('my-secret-key', $runtime['oss_access_key_secret']);

        // 解密能力与 Crypt 完全一致，保证跨站点迁移工具可识别
        $this->assertSame('my-secret-key', Crypt::decryptString((string) $raw));
    }

    // I-02: AttachmentService 被接管
    public function test_attachment_service_is_taken_over(): void
    {
        $this->app->register(ServiceProvider::class);

        $resolved = $this->app->make(AttachmentService::class);

        $this->assertInstanceOf(CloudAttachmentService::class, $resolved);
        $this->assertInstanceOf(CloudStorageManager::class, $this->app->make(CloudStorageManager::class));
    }

    // I-03: cloudstorage 磁盘可用
    public function test_cloud_disk_is_registered(): void
    {
        $this->setSetting('enabled', '1');
        $this->setSetting('driver', 'oss');
        $this->setSetting('oss_access_key_id', 'ak');
        $this->setSetting('oss_access_key_secret', 'sk');
        $this->setSetting('oss_bucket', 'my-bucket');
        $this->setSetting('oss_endpoint', 'oss-cn-hangzhou.aliyuncs.com');
        $this->setSetting('dir_image', 'images');

        // 先注册 Provider 再建表配置，避免 boot 阶段读到旧缓存
        $this->app->register(ServiceProvider::class);

        $disk = Storage::disk('cloudstorage');

        $this->assertInstanceOf(CloudStorageAdapter::class, $disk->getAdapter());
        $this->assertSame(
            'https://my-bucket.oss-cn-hangzhou.aliyuncs.com/images/a.png',
            $disk->url('images/a.png')
        );
    }

    // I-04: 未启用时上传回退本地
    public function test_upload_falls_back_to_local_when_not_ready(): void
    {
        $this->setSetting('enabled', '0');

        Storage::fake('public_uploads');

        $this->app->register(ServiceProvider::class);
        /** @var CloudAttachmentService $service */
        $service = $this->app->make(AttachmentService::class);

        $this->assertFalse($service->takeOver());

        $file = UploadedFile::fake()->create('photo.png', 10, 'image/png');
        $result = $service->upload($file, null, 'cmspro.cloudstorage', ['channel' => 'admin', 'ip' => '127.0.0.1']);

        $this->assertSame(0, $result['code'], $result['message'] ?? '');

        $attachment = $result['data'];
        $this->assertSame('public_uploads', $attachment->disk);
        $this->assertStringStartsWith('/uploads/', (string) $attachment->url);
        Storage::disk('public_uploads')->assertExists($attachment->path);
    }

    // I-05: 上传限制按本应用配置生效
    public function test_upload_limit_comes_from_app_config(): void
    {
        $this->setSetting('enabled', '1');
        $this->setSetting('driver', 'oss');
        $this->setSetting('oss_access_key_id', 'ak');
        $this->setSetting('oss_access_key_secret', 'sk');
        $this->setSetting('oss_bucket', 'my-bucket');
        $this->setSetting('oss_endpoint', 'oss-cn-hangzhou.aliyuncs.com');
        $this->setSetting('limit_image_extensions', 'png,jpg');
        $this->setSetting('limit_image_max_size', '2');
        $this->setSetting('limit_file_extensions', 'pdf');

        $this->app->register(ServiceProvider::class);
        /** @var CloudAttachmentService $service */
        $service = $this->app->make(AttachmentService::class);

        $this->assertTrue($service->takeOver());

        // 2MB 配置 → 前端拿到 2.0MB，内部换算为 2048KB
        $frontend = $service->getUploadConfigForFrontend();
        $this->assertSame(2.0, $frontend['image_max_size_mb']);
        $this->assertSame(['png', 'jpg'], $frontend['image_extensions']);
        $this->assertSame(2048, $frontend['image_max_size']);

        // 不在允许后缀内的文件被拒绝
        $bad = UploadedFile::fake()->create('doc.txt', 1, 'text/plain');
        $result = $service->upload($bad, null, 'cmspro.cloudstorage', ['channel' => 'admin']);
        $this->assertNotSame(0, $result['code']);
        $this->assertStringContainsString('不支持的文件类型', $result['message']);
    }

    // I-06: 后台页面可正常访问
    public function test_admin_pages_are_accessible(): void
    {
        $this->app->register(ServiceProvider::class);

        $admin = $this->createSuperAdmin();

        $this->actingAs($admin, 'admin')
            ->get('/admin/cmspro/cloudstorage/settings')
            ->assertStatus(200);

        $this->actingAs($admin, 'admin')
            ->get('/admin/cmspro/cloudstorage/attachments')
            ->assertStatus(200);

        $this->actingAs($admin, 'admin')
            ->get('/admin/cmspro/cloudstorage/api/overview')
            ->assertStatus(200)
            ->assertJsonPath('code', 0);
    }

    // I-06a: 配置三向同步 —— 新增补建 / 保留用户值 / 删除残留
    public function test_seed_default_configs_syncs_three_ways(): void
    {
        $this->syncConfigGroups();

        // ① 保留：用户改过的值不得被 manifest 默认值覆盖
        $this->setSetting('dir_image', 'my-images');

        // ② 删除残留：manifest 中已不存在配置项
        \App\Models\ConfigItem::updateOrCreate(
            ['group_id' => 0, 'code' => SettingService::CONFIG_PREFIX . 'legacy_removed_key'],
            ['name' => 'legacy_removed_key', 'value' => 'x', 'type' => 'text', 'status' => 1, 'sort' => 0]
        );

        // ③ 新增：删除一个真实配置项，交给同步补建
        \App\Models\ConfigItem::where('code', SettingService::CONFIG_PREFIX . 'dir_video')->delete();
        $this->assertNull(
            \App\Models\ConfigItem::where('code', SettingService::CONFIG_PREFIX . 'dir_video')->first(),
            '前置条件：dir_video 应已被删除'
        );

        (new \App\Apps\CmsproCloudstorage\Install())->upgrade('1.1.0', '1.2.0');

        // 保留用户值
        $this->assertSame(
            'my-images',
            \App\Models\ConfigItem::where('code', SettingService::CONFIG_PREFIX . 'dir_image')->value('value'),
            '同步不得覆盖运维在后台改过的配置'
        );

        // 补建缺失项（值取 manifest 默认值 media）
        $video = \App\Models\ConfigItem::where('code', SettingService::CONFIG_PREFIX . 'dir_video')->first();
        $this->assertNotNull($video, 'manifest 中声明的配置项缺失时应自动补建');
        $this->assertSame('media', (string) $video->value);

        // 清理残留项
        $this->assertNull(
            \App\Models\ConfigItem::where('code', SettingService::CONFIG_PREFIX . 'legacy_removed_key')->first(),
            'manifest 中已不存在的配置项应被清理'
        );
    }

    // I-06b: 附件列表响应结构必须能被 Layui 表格的 parseData 正确映射
    //
    // 回归防线：表格依赖 { data.items } 与 { data.pagination.total }，
    // 仅断言「接口 200 + code=0」发现不了映射缺失导致的空表格。
    public function test_attachment_list_matches_table_parse_data_contract(): void
    {
        $this->app->register(ServiceProvider::class);
        $admin = $this->createSuperAdmin();

        Attachment::create([
            'name' => 'cloud.png',
            'path' => 'images/cmspro.demo/2026/08/30/a.png',
            'url' => 'https://cdn.test/images/cmspro.demo/2026/08/30/a.png',
            'disk' => CloudStorageManager::DISK,
            'category' => 'image',
            'extension' => 'png',
            'size' => 1024,
            'status' => 1,
        ]);

        $response = $this->actingAs($admin, 'admin')
            ->getJson('/admin/cmspro/cloudstorage/api/attachments');

        $response->assertStatus(200)->assertJsonPath('code', 0);

        // parseData 读取的两个字段必须存在且结构正确
        $response->assertJsonStructure([
            'data' => [
                'items',
                'pagination' => ['total'],
            ],
        ]);

        $this->assertIsArray($response->json('data.items'), 'items 必须是数组，否则表格无数据可渲染');
        $this->assertSame(1, $response->json('data.pagination.total'), 'total 用于分页，缺失会导致分页失效');
        $this->assertSame('cloud.png', $response->json('data.items.0.name'));
    }

    // I-07: 设置保存白名单与校验
    public function test_settings_update_validates_input(): void
    {
        $this->syncConfigGroups();

        $this->app->register(ServiceProvider::class);
        $admin = $this->createSuperAdmin();

        // 缺少 OSS 必填项
        $response = $this->actingAs($admin, 'admin')->putJson(
            '/admin/cmspro/cloudstorage/api/settings',
            ['driver' => 'oss', 'oss_bucket' => '']
        );
        $response->assertStatus(200)->assertJsonPath('code', 40001);
        $this->assertStringContainsString('配置不完整', $response->json('message'));

        // 访问域名缺少协议
        $response2 = $this->actingAs($admin, 'admin')->putJson('/admin/cmspro/cloudstorage/api/settings', [
            'driver' => 'oss',
            'oss_access_key_id' => 'ak',
            'oss_access_key_secret' => 'sk',
            'oss_bucket' => 'b',
            'oss_endpoint' => 'oss-cn-hangzhou.aliyuncs.com',
            'oss_domain' => 'cdn.example.com',
        ]);
        $response2->assertStatus(200)->assertJsonPath('code', 40001);
        $this->assertStringContainsString('http://', $response2->json('message'));

        // 正常保存
        $response3 = $this->actingAs($admin, 'admin')->putJson('/admin/cmspro/cloudstorage/api/settings', [
            'driver' => 'ftp',
            'ftp_host' => '192.168.1.10',
            'ftp_port' => '21',
            'ftp_username' => 'u',
            'ftp_password' => 'p',
            'ftp_domain' => 'https://static.example.com',
            'ftp_root' => '/www/wwwroot/static',
            'ftp_ssl' => '0',
            'ftp_passive' => '1',
            'enabled' => '1',
            'dir_image' => 'img',
        ]);
        $response3->assertStatus(200)->assertJsonPath('code', 0);

        $runtime = (new SettingService())->runtime();
        $this->assertSame('ftp', $runtime['driver']);
        $this->assertSame('img', $runtime['dir_image']);
        $this->assertSame('p', $runtime['ftp_password'], '保存后应能解密出明文密码');
        $this->assertSame('0', $runtime['ftp_ssl'], '未勾选的 switch 必须兜底为 0');
    }

    /**
     * 创建超级管理员
     */
    private function createSuperAdmin(): AdminUser
    {
        $role = \App\Models\AdminRole::create([
            'name' => '超级管理员',
            'code' => 'super_admin',
            'status' => 1,
        ]);

        $admin = AdminUser::create([
            'username' => 'admin' . uniqid(),
            'password' => bcrypt('password'),
            'name' => '测试管理员',
            'status' => 1,
        ]);

        \Illuminate\Support\Facades\DB::table('admin_user_roles')->insert([
            'user_id' => $admin->id,
            'role_id' => $role->id,
        ]);

        return $admin->fresh();
    }
}
