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

    /**
     * 两个不同用户上传同一文件：都必须留下自己的上传记录，但共用同一份物理文件
     *
     * 修复前：md5 命中去重后直接返回已有记录，B 的上传行为完全丢失（悖论）。
     */
    public function test_不同用户上传同内容文件各自留痕且共用物理文件(): void
    {
        $userA = $this->createFrontUser('user_a');
        $userB = $this->createFrontUser('user_b');

        $this->actingAs($userA, 'web');
        $first = $this->service->upload($this->fakePngFile());
        $this->assertEquals(0, $first['code']);

        $this->actingAs($userB, 'web');
        $second = $this->service->upload($this->fakePngFile());
        $this->assertEquals(0, $second['code']);

        // 两条记录，各自归属正确
        $this->assertSame(2, Attachment::count());
        $recordA = Attachment::find($first['data']['id']);
        $recordB = Attachment::find($second['data']['id']);
        $this->assertNotSame($recordA->id, $recordB->id);
        $this->assertSame($userA->id, $recordA->user_id);
        $this->assertSame($userB->id, $recordB->user_id);

        // 物理文件只有一份，两条记录指向同一 path（不重复占存储）
        $this->assertSame($recordA->path, $recordB->path);
        $this->assertSame($recordA->url, $recordB->url);
    }

    /**
     * 同内容但文件名不同：新记录的 name/extension 必须与自己的文件名自洽
     *
     * 同一张图 A 存为 photo.png、B 存为 photo.jpg 时，B 的记录不能变成
     * 「name=photo.jpg 但 extension=png」的分裂状态。
     */
    public function test_同内容不同文件名时记录字段与自身文件名自洽(): void
    {
        $userA = $this->createFrontUser('ext_a');
        $userB = $this->createFrontUser('ext_b');

        $this->actingAs($userA, 'web');
        $first = $this->service->upload(UploadedFile::fake()->create('photo.png', 10));

        $this->actingAs($userB, 'web');
        $second = $this->service->upload(UploadedFile::fake()->create('photo.jpg', 10));

        $this->assertEquals(0, $first['code']);
        $this->assertEquals(0, $second['code']);
        $this->assertSame(2, Attachment::count());

        $recordB = Attachment::find($second['data']['id']);
        $this->assertSame('photo.jpg', $recordB->name);
        $this->assertSame('jpg', $recordB->extension);
        // 访问地址仍指向源物理文件，路径扩展名与源一致，浏览器按真实字节识别类型
        $this->assertSame(Attachment::find($first['data']['id'])->path, $recordB->path);
    }

    /**
     * 同一用户重复上传同一文件：复用自己已有记录，列表不出现重复行
     */
    public function test_同一用户重复上传同内容文件复用原记录(): void
    {
        $user = $this->createFrontUser('user_same');
        $this->actingAs($user, 'web');

        $first = $this->service->upload($this->fakePngFile());
        $second = $this->service->upload($this->fakePngFile());

        $this->assertEquals(0, $first['code']);
        $this->assertEquals(0, $second['code']);
        $this->assertSame(1, Attachment::count());
        $this->assertSame($first['data']['id'], $second['data']['id']);
    }

    /**
     * 删除仍有其他引用的记录：只删记录，物理文件保留（否则会弄丢别人的附件）
     */
    public function test_删除共享记录时保留仍被引用的物理文件(): void
    {
        $userA = $this->createFrontUser('del_a');
        $userB = $this->createFrontUser('del_b');

        $this->actingAs($userA, 'web');
        $first = $this->service->upload($this->fakePngFile());
        $this->actingAs($userB, 'web');
        $second = $this->service->upload($this->fakePngFile());

        $path = Attachment::find($first['data']['id'])->path;
        $this->assertTrue(Storage::disk('public_uploads')->exists($path));

        $result = $this->service->destroy([$first['data']['id']]);

        $this->assertEquals(0, $result['code']);
        $this->assertNull(Attachment::find($first['data']['id']));
        $this->assertNotNull(Attachment::find($second['data']['id']));
        // 关键：B 的文件不能被 A 的删除动作带走
        Storage::disk('public_uploads')->assertExists($path);
    }

    /**
     * 删除最后一个引用：记录与物理文件一并删除
     */
    public function test_删除最后一个引用时同步删除物理文件(): void
    {
        $userA = $this->createFrontUser('last_a');
        $userB = $this->createFrontUser('last_b');

        $this->actingAs($userA, 'web');
        $first = $this->service->upload($this->fakePngFile());
        $this->actingAs($userB, 'web');
        $second = $this->service->upload($this->fakePngFile());

        $path = Attachment::find($first['data']['id'])->path;

        $this->service->destroy([$first['data']['id']]);
        $this->service->destroy([$second['data']['id']]);

        $this->assertSame(0, Attachment::count());
        Storage::disk('public_uploads')->assertMissing($path);
    }

    /**
     * 批量删除同一物理文件的多条共享记录：文件被清理一次且彻底消失
     */
    public function test_批量删除共享记录时物理文件最终被清理(): void
    {
        $userA = $this->createFrontUser('batch_a');
        $userB = $this->createFrontUser('batch_b');

        $this->actingAs($userA, 'web');
        $first = $this->service->upload($this->fakePngFile());
        $this->actingAs($userB, 'web');
        $second = $this->service->upload($this->fakePngFile());

        $path = Attachment::find($first['data']['id'])->path;

        $result = $this->service->destroy([$first['data']['id'], $second['data']['id']]);

        $this->assertEquals(0, $result['code']);
        $this->assertSame(0, Attachment::count());
        Storage::disk('public_uploads')->assertMissing($path);
    }

    /**
     * 共享文件被替换时不得就地覆盖，否则会改掉其他引用者看到的内容
     */
    public function test_替换共享文件时写入新路径不影响其他引用者(): void
    {
        $userA = $this->createFrontUser('rep_a');
        $userB = $this->createFrontUser('rep_b');

        $this->actingAs($userA, 'web');
        $first = $this->service->upload($this->fakePngFile());
        $this->actingAs($userB, 'web');
        $second = $this->service->upload($this->fakePngFile());

        $sharedPath = Attachment::find($first['data']['id'])->path;
        Storage::disk('public_uploads')->put($sharedPath, 'original-content');

        $result = $this->service->replace($first['data']['id'], UploadedFile::fake()->create('new.png', 20));
        $this->assertEquals(0, $result['code']);

        $replaced = Attachment::find($first['data']['id']);
        $untouched = Attachment::find($second['data']['id']);

        // 被替换的记录改指向新文件
        $this->assertNotSame($sharedPath, $replaced->path);
        Storage::disk('public_uploads')->assertExists($replaced->path);
        // 另一条记录仍指向原文件，且内容未被改写
        $this->assertSame($sharedPath, $untouched->path);
        $this->assertSame('original-content', Storage::disk('public_uploads')->get($sharedPath));
    }

    /**
     * 两条记录共享同一物理文件时，引用计数应正确排除自身
     */
    public function test_引用计数排除自身(): void
    {
        $userA = $this->createFrontUser('ref_a');
        $userB = $this->createFrontUser('ref_b');

        $this->actingAs($userA, 'web');
        $first = $this->service->upload($this->fakePngFile());
        $this->actingAs($userB, 'web');
        $second = $this->service->upload($this->fakePngFile());

        $recordA = Attachment::find($first['data']['id']);
        $recordB = Attachment::find($second['data']['id']);

        $this->assertSame(1, $this->service->countOtherFileReferences($recordA));
        $this->assertSame(1, $this->service->countOtherFileReferences($recordB));
    }

    /**
     * disk 为空的历史记录必须与 disk=public_uploads 的记录算作同一物理文件
     *
     * 这是误删文件的真实成因：`where('disk', null)` 在 SQL 里恒为假（NULL 比较结果为
     * UNKNOWN），两条记录互相「看不见」，双方都以为自己是最后一个引用者，
     * 先删的一方就会把文件删掉，另一方随即变成指向空文件的死链。
     *
     * 生产库 disk 列有默认值 'local' 且可为 NULL，历史数据两种空值形态都可能存在；
     * 测试库该列为 NOT NULL，故用空串代表「未设置 disk」，归一化后与 NULL 同组。
     */
    public function test_disk为空的记录与public_uploads算同一物理文件(): void
    {
        $path = '2026/11/25/legacy_shared.png';
        Storage::disk('public_uploads')->put($path, 'legacy-content');

        $legacy = Attachment::create([
            'name' => 'legacy.png',
            'path' => $path,
            'url' => '/uploads/'.$path,
            'mime_type' => 'image/png',
            'extension' => 'png',
            'size' => 100,
            'hash' => 'legacy-hash',
            'disk' => '',            // 历史记录：disk 未设置（空串）
            'category' => 'image',
            'status' => 1,
        ]);

        $modern = Attachment::create([
            'name' => 'modern.png',
            'path' => $path,
            'url' => '/uploads/'.$path,
            'mime_type' => 'image/png',
            'extension' => 'png',
            'size' => 100,
            'hash' => 'modern-hash',
            'disk' => 'public_uploads',
            'category' => 'image',
            'status' => 1,
        ]);

        // 双方都必须看得见对方
        $this->assertSame(1, $this->service->countOtherFileReferences($legacy));
        $this->assertSame(1, $this->service->countOtherFileReferences($modern));

        // 删除历史记录：文件必须保留给另一条记录
        $this->service->destroy([$legacy->id]);
        Storage::disk('public_uploads')->assertExists($path);

        // 删除最后一条：文件才被清理
        $this->service->destroy([$modern->id]);
        Storage::disk('public_uploads')->assertMissing($path);
    }

    private function createFrontUser(string $username): User
    {
        return User::create([
            'username' => $username,
            'password' => Hash::make('secret'),
            'nickname' => $username,
        ]);
    }
}