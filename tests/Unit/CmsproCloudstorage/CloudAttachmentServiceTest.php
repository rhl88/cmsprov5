<?php

namespace Tests\Unit\CmsproCloudstorage;

use App\Apps\CmsproCloudstorage\Models\CloudObject;
use App\Apps\CmsproCloudstorage\ServiceProvider;
use App\Apps\CmsproCloudstorage\Services\CloudAttachmentService;
use App\Apps\CmsproCloudstorage\Services\CloudStorageManager;
use App\Apps\CmsproCloudstorage\Services\Drivers\CloudDriverInterface;
use App\Apps\CmsproCloudstorage\Services\Drivers\DriverException;
use App\Models\Attachment;
use App\Services\AttachmentService;
use Illuminate\Http\UploadedFile;

/**
 * 云端上传 / 删除链路测试
 *
 * 用探针管理器（SpyManager）替代真实云驱动，验证「接管后」的完整行为，
 * 不依赖任何真实云账号与网络。
 *
 * 测试清单：
 * - U-01: 接管后上传写入云端，记录 disk=cloudstorage 且 url 为云端地址
 * - U-02: 上传写入云端对象台账
 * - U-03: 秒传命中已有哈希时不重复上传
 * - U-04: 删除云端附件时同步删除云端对象
 * - U-05: 混合删除（云端 + 本地）互不影响
 * - U-06: 云端写入失败时返回错误且不脏写数据库
 * - U-07: 关闭删除同步时只删数据库记录
 */
class CloudAttachmentServiceTest extends CloudStorageTestCase
{
    private SpyCloudStorageManager $spy;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setSetting('enabled', '1');
        $this->setSetting('driver', 'oss');
        $this->setSetting('oss_access_key_id', 'ak');
        $this->setSetting('oss_access_key_secret', 'sk');
        $this->setSetting('oss_bucket', 'my-bucket');
        $this->setSetting('oss_endpoint', 'oss-cn-hangzhou.aliyuncs.com');
        $this->setSetting('limit_image_extensions', 'png,jpg');
        $this->setSetting('limit_image_max_size', '5');

        // 先注册 Provider 建立绑定，再用探针实例覆盖（bind 会清除已有 instance）
        $this->app->register(ServiceProvider::class);

        $this->spy = new SpyCloudStorageManager();
        $this->app->instance(CloudStorageManager::class, $this->spy);
    }

    // U-08: 附件上传记录规范 —— 「谁 / 从哪个 IP / 通过什么渠道 / 由哪个应用 / 传了什么 / 何时」全部可追溯
    public function test_upload_record_is_fully_traceable(): void
    {
        $admin = \App\Models\AdminUser::create([
            'username' => 'tester' . uniqid(),
            'password' => bcrypt('password'),
            'name' => '测试管理员',
            'status' => 1,
        ]);
        $this->actingAs($admin, 'admin');

        $service = $this->app->make(AttachmentService::class);
        $file = UploadedFile::fake()->create('report.pdf', 30, 'application/pdf');

        $result = $service->upload($file, null, 'cmspro.demo', [
            'channel' => 'admin',
            'ip' => '203.0.113.9',
            'user_agent' => 'Mozilla/5.0 (Test Runner)',
        ]);

        $this->assertSame(0, $result['code'], $result['message'] ?? '');

        $a = $result['data'];

        // 谁上传：后台登录态 → user_id + uploader_type=admin
        $this->assertSame($admin->id, (int) $a->user_id);
        $this->assertSame('admin', $a->uploader_type);

        // 来源 IP / 上传渠道 / UA
        $this->assertSame('203.0.113.9', $a->ip);
        $this->assertSame('admin', $a->channel);
        $this->assertSame('Mozilla/5.0 (Test Runner)', $a->user_agent);

        // 所属应用
        $this->assertSame('cmspro.demo', $a->app_id);

        // 传了什么：文件本体 + hash（用于去重与校验）
        $this->assertSame('report.pdf', $a->name);
        $this->assertSame('pdf', $a->extension);
        $this->assertSame('application/pdf', $a->mime_type);
        $this->assertGreaterThan(0, (int) $a->size);
        $this->assertSame(32, strlen((string) $a->hash), '必须记录 32 位 MD5');
        $this->assertSame(md5_file($file->getRealPath()), $a->hash);

        // 何时：create_time 已写入且格式为 Y-m-d H:i:s
        $this->assertNotNull($a->create_time);
        $this->assertMatchesRegularExpression(
            '/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/',
            (string) $a->create_time,
            '日期时间必须统一 Y-m-d H:i:s，禁止 ISO 8601'
        );
    }

    // U-09: 公共上传强制校验 —— system 类上传缺 app_id 或 channel 即拒绝
    public function test_public_upload_requires_app_id_and_channel(): void
    {
        $service = $this->app->make(AttachmentService::class);
        $file = UploadedFile::fake()->create('a.png', 12, 'image/png');

        // 缺 channel
        $missingChannel = $service->upload($file, null, 'cmspro.demo', []);
        $this->assertSame(40203, $missingChannel['code']);

        // 缺 app_id
        $missingApp = $service->upload($file, null, null, ['channel' => 'public']);
        $this->assertSame(40203, $missingApp['code']);

        $this->assertSame(0, Attachment::count(), '被拒绝的上传不应留下任何记录');
    }

    // U-01: 接管后上传写入云端
    public function test_upload_writes_to_cloud(): void
    {
        $service = $this->app->make(AttachmentService::class);
        $this->assertTrue($service->takeOver());

        $file = UploadedFile::fake()->create('avatar.png', 12, 'image/png');
        $result = $service->upload($file, null, 'cmspro.demo', ['channel' => 'admin', 'ip' => '127.0.0.1']);

        $this->assertSame(0, $result['code'], $result['message'] ?? '');

        $attachment = $result['data'];
        $this->assertSame(CloudStorageManager::DISK, $attachment->disk);
        $this->assertSame('image', $attachment->category);

        // 对象键：类型目录 + 应用隔离 + 日期分层 + 随机文件名
        $this->assertStringStartsWith('images/cmspro.demo/' . date('Y/m/d') . '/', (string) $attachment->path);
        $this->assertSame('https://cdn.test/' . $attachment->path, $attachment->url);

        // 探针确实收到了写入调用，且带上了正确的 MIME
        $this->assertCount(1, $this->spy->uploaded);
        $this->assertSame($attachment->path, $this->spy->uploaded[0]['key']);
        $this->assertSame('image/png', $this->spy->uploaded[0]['mime']);
    }

    // U-02: 上传写入云端对象台账
    public function test_upload_records_object_ledger(): void
    {
        $service = $this->app->make(AttachmentService::class);
        $file = UploadedFile::fake()->create('doc.pdf', 20, 'application/pdf');
        $result = $service->upload($file, null, 'cmspro.demo', ['channel' => 'admin']);

        $this->assertSame(0, $result['code']);

        $object = CloudObject::where('attachment_id', $result['data']->id)->first();

        $this->assertNotNull($object);
        $this->assertSame('oss', $object->driver);
        $this->assertSame($result['data']->path, $object->object_key);
        $this->assertSame(CloudObject::STATUS_NORMAL, (int) $object->status);
    }

    // U-03: 秒传命中已有哈希时不重复上传
    public function test_hash_dedup_skips_re_upload(): void
    {
        $this->setSetting('hash_check', '1');

        $service = $this->app->make(AttachmentService::class);
        $content = str_repeat('same-content', 10);

        $first = $service->upload(
            UploadedFile::fake()->createWithContent('a.png', $content),
            null,
            'cmspro.demo',
            ['channel' => 'admin']
        );
        $second = $service->upload(
            UploadedFile::fake()->createWithContent('b.png', $content),
            null,
            'cmspro.demo',
            ['channel' => 'admin']
        );

        $this->assertSame(0, $first['code']);
        $this->assertSame(0, $second['code']);
        $this->assertSame($first['data']->id, $second['data']->id, '相同内容应复用同一条附件记录');
        $this->assertCount(1, $this->spy->uploaded, '第二次不应再写入云端');
    }

    // U-04: 删除云端附件时同步删除云端对象
    public function test_destroy_syncs_cloud_object(): void
    {
        $this->setSetting('delete_sync', '1');

        $service = $this->app->make(AttachmentService::class);
        $result = $service->upload(
            UploadedFile::fake()->create('a.png', 12, 'image/png'),
            null,
            'cmspro.demo',
            ['channel' => 'admin']
        );
        $id = $result['data']->id;
        $key = (string) $result['data']->path;

        $del = $service->destroy([$id]);

        $this->assertSame(0, $del['code'], $del['message'] ?? '');
        $this->assertContains($key, $this->spy->deleted);
        $this->assertNull(Attachment::find($id));

        $object = CloudObject::where('attachment_id', $id)->first();
        $this->assertSame(CloudObject::STATUS_DELETED, (int) $object->status);
    }

    // U-05: 混合删除（云端 + 本地）互不影响
    public function test_destroy_handles_mixed_cloud_and_local(): void
    {
        $service = $this->app->make(AttachmentService::class);

        $cloud = $service->upload(
            UploadedFile::fake()->create('a.png', 12, 'image/png'),
            null,
            'cmspro.demo',
            ['channel' => 'admin']
        );

        // 模拟一条历史本地附件（应用启用前上传）
        $local = Attachment::create([
            'name' => 'old.png',
            'path' => '2026/01/01/old.png',
            'url' => '/uploads/2026/01/01/old.png',
            'disk' => 'public_uploads',
            'category' => 'image',
            'extension' => 'png',
            'size' => 10,
            'status' => 1,
        ]);

        \Illuminate\Support\Facades\Storage::fake('public_uploads');
        \Illuminate\Support\Facades\Storage::disk('public_uploads')->put($local->path, 'x');

        $del = $service->destroy([$cloud['data']->id, $local->id]);

        $this->assertSame(0, $del['code'], $del['message'] ?? '');
        $this->assertStringContainsString('云端对象', $del['message']);
        $this->assertNull(Attachment::find($local->id));
        $this->assertContains((string) $cloud['data']->path, $this->spy->deleted);
        \Illuminate\Support\Facades\Storage::disk('public_uploads')->assertMissing($local->path);
    }

    // U-06: 云端写入失败时返回错误且不脏写数据库
    public function test_upload_failure_returns_error_without_db_record(): void
    {
        $this->spy->failOnPut = true;

        $service = $this->app->make(AttachmentService::class);
        $result = $service->upload(
            UploadedFile::fake()->create('a.png', 12, 'image/png'),
            null,
            'cmspro.demo',
            ['channel' => 'admin']
        );

        $this->assertSame(50002, $result['code']);
        $this->assertStringContainsString('云端上传失败', $result['message']);
        $this->assertSame(0, Attachment::count(), '上传失败不应留下附件记录');
    }

    // U-07: 关闭删除同步时只删数据库记录
    public function test_destroy_without_sync_keeps_cloud_object(): void
    {
        $this->setSetting('delete_sync', '0');

        $service = $this->app->make(AttachmentService::class);
        $result = $service->upload(
            UploadedFile::fake()->create('a.png', 12, 'image/png'),
            null,
            'cmspro.demo',
            ['channel' => 'admin']
        );

        $del = $service->destroy([$result['data']->id]);

        $this->assertSame(0, $del['code']);
        $this->assertSame([], $this->spy->deleted, '关闭同步后不应调用云端删除');
        $this->assertNull(Attachment::find($result['data']->id));
    }
}

/**
 * 探针云存储管理器
 *
 * 记录全部云端读写调用，供断言使用；不产生任何真实网络请求。
 */
class SpyCloudStorageManager extends CloudStorageManager
{
    /**
     * 收到的写入调用
     */
    public array $uploaded = [];

    /**
     * 收到的删除调用
     */
    public array $deleted = [];

    /**
     * 置为 true 时模拟云端写入失败
     */
    public bool $failOnPut = false;

    public function isReady(): bool
    {
        return true;
    }

    public function reason(): ?string
    {
        return null;
    }

    public function driver(): ?CloudDriverInterface
    {
        return null;
    }

    public function put(string $key, $contents, string $mimeType = ''): void
    {
        if ($this->failOnPut) {
            throw new DriverException('模拟云端写入失败');
        }

        $this->uploaded[] = [
            'key' => $key,
            'mime' => $mimeType,
        ];
    }

    public function url(string $key): string
    {
        return 'https://cdn.test/' . ltrim($key, '/');
    }

    public function delete(string $key): bool
    {
        $this->deleted[] = $key;

        return true;
    }

    public function exists(string $key): bool
    {
        foreach ($this->uploaded as $item) {
            if ($item['key'] === $key) {
                return true;
            }
        }

        return false;
    }
}
