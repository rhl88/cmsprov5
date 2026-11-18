<?php

namespace Tests\Unit;

use App\Models\AdminUser;
use App\Models\Attachment;
use App\Models\User;
use App\Services\AttachmentService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AttachmentServiceTest extends TestCase
{
    use RefreshDatabase;

    protected AttachmentService $service;

    protected function setUp(): void
    {
        parent::setUp();
        // attachments 表由 install.sql 建立、不在 migrations 中，测试库需手动建表
        if (! Schema::hasTable('attachments')) {
            Schema::create('attachments', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id')->nullable();
                $table->string('uploader_type', 20)->nullable();
                $table->string('ip', 45)->nullable();
                $table->string('channel', 50)->nullable();
                $table->string('user_agent', 400)->nullable();
                $table->string('name')->nullable();
                $table->string('path')->nullable();
                $table->string('url')->nullable();
                $table->string('mime_type')->nullable();
                $table->string('extension')->nullable();
                $table->bigInteger('size')->default(0);
                $table->string('hash', 64)->nullable()->index();
                $table->string('disk', 30)->nullable();
                $table->string('category', 20)->nullable();
                $table->unsignedBigInteger('group_id')->nullable();
                $table->string('app_id', 64)->nullable();
                $table->tinyInteger('status')->default(1);
                $table->timestamp('create_time')->nullable();
                $table->timestamp('update_time')->nullable();
            });
        }
        Storage::fake('public_uploads');
        $this->service = new AttachmentService;
    }

    private function fakePngFile(): UploadedFile
    {
        return UploadedFile::fake()->create('demo.png', 10);
    }

    public function test_replace_keeps_url_and_updates_file_meta(): void
    {
        $attachment = $this->createAttachment('old.png', 'image');

        $result = $this->service->replace($attachment->id, UploadedFile::fake()->create('new.jpg', 20));

        $this->assertEquals(0, $result['code']);
        $attachment->refresh();
        // 替换必须保持附件 ID 与 URL 不变，已引用该地址的页面继续有效
        $this->assertSame($attachment->id, $result['data']['id']);
        $this->assertSame('/uploads/2026/11/11/old.png', $attachment->url);
        $this->assertSame('2026/11/11/old.png', $attachment->path);
        // 名称、扩展名、大小、哈希随新文件更新
        $this->assertSame('new.jpg', $attachment->name);
        $this->assertSame('jpg', $attachment->extension);
        $this->assertSame(20 * 1024, (int) $attachment->size);
        $this->assertNotSame('old-hash', $attachment->hash);
        Storage::disk('public_uploads')->assertExists('2026/11/11/old.png');
    }

    public function test_replace_rejects_different_category(): void
    {
        $attachment = $this->createAttachment('old.png', 'image');

        $result = $this->service->replace($attachment->id, UploadedFile::fake()->create('doc.pdf', 10));

        $this->assertNotEquals(0, $result['code']);
        $attachment->refresh();
        $this->assertSame('old.png', $attachment->name);
        $this->assertSame('/uploads/2026/11/11/old.png', $attachment->url);
    }

    public function test_replace_missing_attachment_returns_error(): void
    {
        $result = $this->service->replace(999999, UploadedFile::fake()->create('new.png', 10));

        $this->assertNotEquals(0, $result['code']);
    }

    private function createAttachment(string $name, string $category): Attachment
    {
        $path = '2026/11/11/'.$name;
        Storage::disk('public_uploads')->put($path, 'old-content');

        return Attachment::create([
            'name' => $name,
            'path' => $path,
            'url' => '/uploads/'.$path,
            'mime_type' => 'image/png',
            'extension' => pathinfo($name, PATHINFO_EXTENSION),
            'size' => 100,
            'hash' => 'old-hash',
            'disk' => 'public_uploads',
            'category' => $category,
            'status' => 1,
        ]);
    }

    public function test_public_upload_without_app_id_and_channel_is_rejected(): void
    {
        // 未登录（system）上传，未提供 app_id 与 channel，应被拒绝以保证可追溯
        $result = $this->service->upload($this->fakePngFile());

        $this->assertNotEquals(0, $result['code'] ?? 0);
        $this->assertEmpty(Attachment::all());
    }

    public function test_public_upload_records_system_uploader_with_app_and_channel(): void
    {
        $result = $this->service->upload($this->fakePngFile(), null, 'cmspro.blog', ['channel' => 'plugin']);

        $this->assertEquals(0, $result['code']);
        $attachment = Attachment::find($result['data']['id']);
        $this->assertSame('system', $attachment->uploader_type);
        $this->assertNull($attachment->user_id);
        $this->assertSame('plugin', $attachment->channel);
        $this->assertSame('cmspro.blog', $attachment->app_id);
    }

    public function test_admin_upload_records_admin_uploader(): void
    {
        $admin = AdminUser::create([
            'username' => 'uploader_admin',
            'password' => Hash::make('secret'),
            'name' => '测试管理员',
        ]);
        $this->actingAs($admin, 'admin');

        $result = $this->service->upload($this->fakePngFile());

        $this->assertEquals(0, $result['code']);
        $attachment = Attachment::find($result['data']['id']);
        $this->assertSame('admin', $attachment->uploader_type);
        $this->assertSame($admin->id, $attachment->user_id);
        // 登录用户未显式传渠道时，按其账号体系兜底为 admin
        $this->assertSame('admin', $attachment->channel);
    }

    public function test_avatar_upload_prefix_follows_explicit_account_type(): void
    {
        // 同浏览器同时登录后台管理员与前台用户：头像文件名前缀必须按显式传入的账号体系生成，互不覆盖
        $admin = AdminUser::create([
            'username' => 'avatar_admin',
            'password' => Hash::make('secret'),
            'name' => '头像管理员',
        ]);
        $frontUser = User::create([
            'username' => 'avatar_user',
            'password' => Hash::make('secret'),
            'nickname' => '头像用户',
        ]);

        $this->actingAs($admin, 'admin');
        $this->actingAs($frontUser, 'web');

        $adminResult = $this->service->uploadAvatar($this->fakePngFile(), 'admin');
        $userResult = $this->service->uploadAvatar($this->fakePngFile(), 'user');

        $this->assertEquals(0, $adminResult['code']);
        $this->assertEquals(0, $userResult['code']);

        $adminAttachment = Attachment::find($adminResult['data']['id']);
        $userAttachment = Attachment::find($userResult['data']['id']);

        $this->assertSame('admin', $adminAttachment->uploader_type);
        $this->assertSame('system/avatars/admin_'.$admin->id.'.png', $adminAttachment->path);
        $this->assertSame('user', $userAttachment->uploader_type);
        $this->assertSame('system/avatars/user_'.$frontUser->id.'.png', $userAttachment->path);

        // 两份头像文件各自存在，未因前缀误判而相互覆盖
        Storage::disk('public_uploads')->assertExists($adminAttachment->path);
        Storage::disk('public_uploads')->assertExists($userAttachment->path);
    }

    public function test_index_keyword_matches_original_and_stored_filename(): void
    {
        // 模拟真实上传后的数据形态：原始名 640.png，存储路径含 40 位随机重命名的存储文件名
        $path = '2026/11/18/QNjG9VUZYVW81JaMV5eqRuhvw5B1pPJtrVrrIN5d.png';
        Attachment::create([
            'name' => '640.png',
            'path' => $path,
            'url' => '/uploads/'.$path,
            'mime_type' => 'image/png',
            'extension' => 'png',
            'size' => 100,
            'category' => 'image',
            'status' => 1,
        ]);

        // 按原始文件名搜索：命中
        $byOriginal = $this->service->index(['keyword' => '640.png']);
        $this->assertSame(1, $byOriginal['data']['pagination']['total']);

        // 按上传后重命名的存储文件名搜索：同样命中（本次修复点）
        $byStored = $this->service->index(['keyword' => 'QNjG9VUZYVW81JaMV5eqRuhvw5B1pPJtrVrrIN5d.png']);
        $this->assertSame(1, $byStored['data']['pagination']['total']);
        $this->assertSame('640.png', $byStored['data']['items'][0]->name);

        // 均不匹配时无结果
        $byMiss = $this->service->index(['keyword' => 'not-exists.png']);
        $this->assertSame(0, $byMiss['data']['pagination']['total']);
    }

    public function test_index_keyword_combines_with_category_filter(): void
    {
        // 两条记录的存储路径含相同片段但分类不同：验证 keyword 的 OR 闭包不破坏与 category 的 AND 组合
        Attachment::create([
            'name' => 'a.png',
            'path' => '2026/11/18/aaaaQNjG9VUZbbbb.png',
            'url' => '/uploads/2026/11/18/aaaaQNjG9VUZbbbb.png',
            'mime_type' => 'image/png',
            'extension' => 'png',
            'size' => 100,
            'category' => 'image',
            'status' => 1,
        ]);
        Attachment::create([
            'name' => 'b.txt',
            'path' => '2026/11/18/ccccQNjG9VUZdddd.txt',
            'url' => '/uploads/2026/11/18/ccccQNjG9VUZdddd.txt',
            'mime_type' => 'text/plain',
            'extension' => 'txt',
            'size' => 50,
            'category' => 'file',
            'status' => 1,
        ]);

        $result = $this->service->index(['keyword' => 'QNjG9VUZ', 'category' => 'file']);

        // 只命中 file 分类那条；若 OR 未用闭包包裹，image 那条也会被带出
        $this->assertSame(1, $result['data']['pagination']['total']);
        $this->assertSame('b.txt', $result['data']['items'][0]->name);
    }
}