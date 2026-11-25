<?php

namespace Tests\Feature;

use App\Models\AdminUser;
use App\Models\Attachment;
use App\Services\AttachmentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * 附件「同内容多上传者」链路测试（HTTP 层）
 *
 * 覆盖用户反馈的悖论：A、B 两个管理员上传同一文件时，B 的上传记录曾因 md5 去重被吞掉。
 * 现要求两者各自留痕、物理文件共用一份，删除时按引用数决定是否删文件。
 */
class AttachmentSharedUploadTest extends TestCase
{
    use RefreshDatabase;

    protected AdminUser $adminA;

    protected AdminUser $adminB;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public_uploads');

        $this->adminA = $this->createAdmin('admin_a');
        $this->adminB = $this->createAdmin('admin_b');

        $this->seedUploadConfig();
    }

    protected function createAdmin(string $username): AdminUser
    {
        return AdminUser::create([
            'username' => $username,
            'password' => Hash::make('password'),
            'name' => $username,
            'status' => 1,
        ]);
    }

    protected function seedUploadConfig(): void
    {
        $groupId = DB::table('config_groups')->insertGetId([
            'name' => '上传设置', 'code' => 'upload', 'sort' => 2, 'status' => 1,
            'create_time' => now()->format('Y-m-d H:i:s'),
            'update_time' => now()->format('Y-m-d H:i:s'),
        ]);

        foreach ([
            'upload_image_max_size' => '5120',
            'upload_file_max_size' => '20480',
            'upload_video_max_size' => '102400',
            'upload_image_extensions' => 'jpg,jpeg,png,gif,bmp,webp',
            'upload_file_extensions' => 'pdf,doc,docx,xls,xlsx,ppt,pptx,zip,rar',
            'upload_video_extensions' => 'mp4,mp3',
            'upload_hash_check' => '1',
        ] as $code => $value) {
            DB::table('config_items')->insert([
                'group_id' => $groupId, 'name' => $code, 'code' => $code, 'value' => $value,
                'type' => 'text', 'sort' => 0, 'status' => 1,
                'create_time' => now()->format('Y-m-d H:i:s'),
                'update_time' => now()->format('Y-m-d H:i:s'),
            ]);
        }
    }

    /**
     * 让管理员具备附件上传/删除权限（框架按权限码校验）
     */
    protected function grantAttachmentPermissions(AdminUser $admin): void
    {
        $roleId = DB::table('admin_roles')->insertGetId([
            'name' => '超管', 'code' => 'super_admin_'.$admin->id, 'status' => 1,
            'create_time' => now()->format('Y-m-d H:i:s'),
            'update_time' => now()->format('Y-m-d H:i:s'),
        ]);
        DB::table('admin_user_roles')->insert([
            'user_id' => $admin->id, 'role_id' => $roleId,
            'create_time' => now()->format('Y-m-d H:i:s'),
            'update_time' => now()->format('Y-m-d H:i:s'),
        ]);

        foreach (['admin.attachment.upload', 'admin.attachment.destroy', 'admin.attachment.batch-delete'] as $code) {
            $permissionId = DB::table('admin_permissions')->where('code', $code)->value('id');
            if (! $permissionId) {
                $permissionId = DB::table('admin_permissions')->insertGetId([
                    'name' => $code, 'code' => $code, 'status' => 1,
                    'create_time' => now()->format('Y-m-d H:i:s'),
                    'update_time' => now()->format('Y-m-d H:i:s'),
                ]);
            }
            DB::table('admin_role_permissions')->insert([
                'role_id' => $roleId, 'permission_id' => $permissionId,
                'create_time' => now()->format('Y-m-d H:i:s'),
                'update_time' => now()->format('Y-m-d H:i:s'),
            ]);
        }
    }

    /**
     * A、B 上传同一文件：两条记录各自留痕，物理文件共用一份
     */
    public function test_两个管理员上传同一文件各自留痕(): void
    {
        $this->grantAttachmentPermissions($this->adminA);
        $this->grantAttachmentPermissions($this->adminB);

        $content = 'same-file-content-for-two-admins';

        $this->actingAs($this->adminA, 'admin');
        $resA = $this->post('/api/admin/attachments/upload', [
            'files' => [UploadedFile::fake()->createWithContent('same.png', $content)],
        ]);
        $resA->assertOk();
        $this->assertSame(0, $resA->json('code'));
        $idA = $resA->json('data.success.0.id');

        $this->actingAs($this->adminB, 'admin');
        $resB = $this->post('/api/admin/attachments/upload', [
            'files' => [UploadedFile::fake()->createWithContent('same.png', $content)],
        ]);
        $resB->assertOk();
        $this->assertSame(0, $resB->json('code'));
        $idB = $resB->json('data.success.0.id');

        // 核心断言：B 不再是「无记录」，两条记录都在且归属明确
        $this->assertNotSame($idA, $idB);
        $this->assertSame(2, Attachment::count());
        $this->assertSame($this->adminA->id, Attachment::find($idA)->user_id);
        $this->assertSame($this->adminB->id, Attachment::find($idB)->user_id);

        // 物理文件只占一份
        $this->assertSame(Attachment::find($idA)->path, Attachment::find($idB)->path);
    }

    /**
     * 删除 A 的记录：只删记录，文件保留给 B
     */
    public function test_删除其一记录后另一用户文件仍可访问(): void
    {
        $this->grantAttachmentPermissions($this->adminA);
        $this->grantAttachmentPermissions($this->adminB);

        $content = 'shared-delete-content';

        $this->actingAs($this->adminA, 'admin');
        $idA = $this->post('/api/admin/attachments/upload', [
            'files' => [UploadedFile::fake()->createWithContent('share.png', $content)],
        ])->json('data.success.0.id');

        $this->actingAs($this->adminB, 'admin');
        $idB = $this->post('/api/admin/attachments/upload', [
            'files' => [UploadedFile::fake()->createWithContent('share.png', $content)],
        ])->json('data.success.0.id');

        $path = Attachment::find($idA)->path;
        Storage::disk('public_uploads')->assertExists($path);

        $this->actingAs($this->adminA, 'admin');
        $del = $this->deleteJson('/api/admin/attachments/destroy', ['ids' => [$idA]]);
        $del->assertOk();
        $this->assertSame(0, $del->json('code'));

        $this->assertNull(Attachment::find($idA));
        $this->assertNotNull(Attachment::find($idB));
        // B 的文件必须完好
        Storage::disk('public_uploads')->assertExists($path);
    }

    /**
     * 删除最后一条记录：文件一并清理
     */
    public function test_删除最后一个引用后文件被清理(): void
    {
        $this->grantAttachmentPermissions($this->adminA);
        $this->grantAttachmentPermissions($this->adminB);

        $content = 'last-ref-content';

        $this->actingAs($this->adminA, 'admin');
        $idA = $this->post('/api/admin/attachments/upload', [
            'files' => [UploadedFile::fake()->createWithContent('last.png', $content)],
        ])->json('data.success.0.id');

        $this->actingAs($this->adminB, 'admin');
        $idB = $this->post('/api/admin/attachments/upload', [
            'files' => [UploadedFile::fake()->createWithContent('last.png', $content)],
        ])->json('data.success.0.id');

        $path = Attachment::find($idA)->path;

        $this->actingAs($this->adminA, 'admin');
        $this->deleteJson('/api/admin/attachments/destroy', ['ids' => [$idA]])->assertOk();
        $this->deleteJson('/api/admin/attachments/destroy', ['ids' => [$idB]])->assertOk();

        $this->assertSame(0, Attachment::count());
        Storage::disk('public_uploads')->assertMissing($path);
    }

    /**
     * 同一管理员重复上传同一文件：仍只有一条记录
     */
    public function test_同一管理员重复上传不产生重复记录(): void
    {
        $this->grantAttachmentPermissions($this->adminA);
        $this->actingAs($this->adminA, 'admin');

        $content = 'repeat-content';

        $first = $this->post('/api/admin/attachments/upload', [
            'files' => [UploadedFile::fake()->createWithContent('r.png', $content)],
        ])->json('data.success.0.id');

        $second = $this->post('/api/admin/attachments/upload', [
            'files' => [UploadedFile::fake()->createWithContent('r.png', $content)],
        ])->json('data.success.0.id');

        $this->assertSame($first, $second);
        $this->assertSame(1, Attachment::count());
    }
}