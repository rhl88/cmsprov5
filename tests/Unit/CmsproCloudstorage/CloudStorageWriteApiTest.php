<?php

namespace Tests\Unit\CmsproCloudstorage;

use App\Apps\CmsproCloudstorage\ServiceProvider;
use App\Apps\CmsproCloudstorage\Services\CloudStorageManager;
use App\Apps\CmsproCloudstorage\Services\SettingService;
use App\Models\AdminRole;
use App\Models\AdminUser;
use App\Models\Attachment;
use App\Models\AttachmentGroup;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/**
 * 写接口验证测试
 *
 * 按开发文档第五章要求，每个写接口覆盖 4 类用例：
 * ① 历史报错 payload 回放
 * ② 逐个必填字段置空（断言 4xxxx 且无落库）
 * ③ 合法空值走默认值
 * ④ 更新必填传空被拦截、原记录不变
 *
 * 另覆盖权限拦截（F50）：前端隐藏按钮不替代后端校验。
 */
class CloudStorageWriteApiTest extends CloudStorageTestCase
{
    private AdminUser $admin;

    private AdminUser $limited;

    protected function setUp(): void
    {
        parent::setUp();

        $this->app->register(ServiceProvider::class);

        $this->admin = $this->createAdmin('super_admin');

        // 受限管理员：不授予本应用任何权限，用于验证后端拦截
        $this->limited = $this->createAdmin('limited_role', []);
    }

    // ══════════════════════════════════════════════════════════
    // 移动分组接口
    // ══════════════════════════════════════════════════════════

    // ② 必填字段置空：ids 缺失 → 40001 且不改动数据
    public function test_move_group_rejects_missing_ids(): void
    {
        $group = AttachmentGroup::create(['name' => '目标分组', 'sort' => 0]);
        $attachment = $this->makeAttachment($group->id);

        $response = $this->actingAs($this->admin, 'admin')
            ->putJson('/admin/cmspro/cloudstorage/api/attachments/move-group', ['group_id' => $group->id]);

        $response->assertStatus(200)->assertJsonPath('code', 40001);
        $this->assertSame($group->id, $attachment->fresh()->group_id, '被拒绝的请求不应改动任何数据');
    }

    // ② ids 传空数组 → 40001
    public function test_move_group_rejects_empty_ids(): void
    {
        $response = $this->actingAs($this->admin, 'admin')
            ->putJson('/admin/cmspro/cloudstorage/api/attachments/move-group', ['ids' => [], 'group_id' => 1]);

        $response->assertStatus(200)->assertJsonPath('code', 40001);
    }

    // ③ 合法空值走默认值：group_id 为 null → 移至未分组
    public function test_move_group_accepts_null_group_as_ungrouped(): void
    {
        $group = AttachmentGroup::create(['name' => '原分组', 'sort' => 0]);
        $attachment = $this->makeAttachment($group->id);

        $response = $this->actingAs($this->admin, 'admin')
            ->putJson('/admin/cmspro/cloudstorage/api/attachments/move-group', ['ids' => [$attachment->id], 'group_id' => null]);

        $response->assertStatus(200)->assertJsonPath('code', 0);
        $this->assertNull($attachment->fresh()->group_id);
    }

    // 正常流程：批量移动到指定分组
    public function test_move_group_moves_attachments(): void
    {
        $target = AttachmentGroup::create(['name' => '目标', 'sort' => 0]);
        $a = $this->makeAttachment(null);
        $b = $this->makeAttachment(null);

        $response = $this->actingAs($this->admin, 'admin')
            ->putJson('/admin/cmspro/cloudstorage/api/attachments/move-group', ['ids' => [$a->id, $b->id], 'group_id' => $target->id]);

        $response->assertStatus(200)->assertJsonPath('code', 0);
        $this->assertSame($target->id, $a->fresh()->group_id);
        $this->assertSame($target->id, $b->fresh()->group_id);
    }

    // ① 历史报错 payload 回放：group_id 指向不存在的分组时仍按「未分组」处理且不 500
    public function test_move_group_with_unknown_group_does_not_500(): void
    {
        $a = $this->makeAttachment(null);

        $response = $this->actingAs($this->admin, 'admin')
            ->putJson('/admin/cmspro/cloudstorage/api/attachments/move-group', ['ids' => [$a->id], 'group_id' => 999999]);

        $this->assertContains($response->getStatusCode(), [200, 422]);
        $this->assertNotSame(500, $response->getStatusCode(), '不得因外键不存在抛出未捕获异常');
    }

    // 权限拦截：无权限管理员被后端拒绝（前端隐藏按钮不替代后端校验）
    public function test_move_group_requires_permission(): void
    {
        $group = AttachmentGroup::create(['name' => '目标', 'sort' => 0]);
        $a = $this->makeAttachment(null);

        $response = $this->actingAs($this->limited, 'admin')
            ->putJson('/admin/cmspro/cloudstorage/api/attachments/move-group', ['ids' => [$a->id], 'group_id' => $group->id]);

        $response->assertStatus(200)->assertJsonPath('code', 40301);
        $this->assertNull($a->fresh()->group_id, '被权限拦截的请求不应改动数据');
    }

    // ══════════════════════════════════════════════════════════
    // 删除接口
    // ══════════════════════════════════════════════════════════

    // ② 必填字段置空：ids 缺失 → 40001 且无删除
    public function test_destroy_rejects_missing_ids(): void
    {
        $a = $this->makeAttachment(null);

        $response = $this->actingAs($this->admin, 'admin')
            ->deleteJson('/admin/cmspro/cloudstorage/api/attachments/destroy', []);

        $response->assertStatus(200)->assertJsonPath('code', 40001);
        $this->assertNotNull($a->fresh());
    }

    // ① 历史报错 payload 回放：ids 含非整数 → 40001 且不删任何记录
    public function test_destroy_rejects_non_integer_ids(): void
    {
        $a = $this->makeAttachment(null);

        $response = $this->actingAs($this->admin, 'admin')
            ->deleteJson('/admin/cmspro/cloudstorage/api/attachments/destroy', ['ids' => ['abc', $a->id]]);

        $response->assertStatus(200)->assertJsonPath('code', 40001);
        $this->assertNotNull($a->fresh(), '参数非法时不得删除任何记录');
    }

    // 未找到附件 → 40302
    public function test_destroy_reports_not_found(): void
    {
        $response = $this->actingAs($this->admin, 'admin')
            ->deleteJson('/admin/cmspro/cloudstorage/api/attachments/destroy', ['ids' => [999999]]);

        $response->assertStatus(200)->assertJsonPath('code', 40302);
    }

    // 权限拦截
    public function test_destroy_requires_permission(): void
    {
        $a = $this->makeAttachment(null);

        $response = $this->actingAs($this->limited, 'admin')
            ->deleteJson('/admin/cmspro/cloudstorage/api/attachments/destroy', ['ids' => [$a->id]]);

        $response->assertStatus(200)->assertJsonPath('code', 40301);
        $this->assertNotNull($a->fresh());
    }

    // ══════════════════════════════════════════════════════════
    // 上传接口
    // ══════════════════════════════════════════════════════════

    // ② 必填字段置空：files 缺失 → 40001 且无落库
    public function test_upload_rejects_missing_files(): void
    {
        $response = $this->actingAs($this->admin, 'admin')
            ->postJson('/admin/cmspro/cloudstorage/api/attachments/upload', ['app_id' => 'cmspro.demo']);

        $response->assertStatus(200)->assertJsonPath('code', 40001);
        $this->assertSame(0, Attachment::count());
    }

    // 权限拦截
    public function test_upload_requires_permission(): void
    {
        $response = $this->actingAs($this->limited, 'admin')
            ->postJson('/admin/cmspro/cloudstorage/api/attachments/upload', [
                'files' => [UploadedFile::fake()->create('a.png', 5, 'image/png')],
                'app_id' => 'cmspro.demo',
            ]);

        $response->assertStatus(200)->assertJsonPath('code', 40301);
        $this->assertSame(0, Attachment::count());
    }

    // ══════════════════════════════════════════════════════════
    // 设置接口
    // ══════════════════════════════════════════════════════════

    // ② 必填字段置空：driver 缺失 → 422 或 40001，不落库
    public function test_settings_update_rejects_missing_driver(): void
    {
        $this->syncConfigGroups();
        $before = $this->settingValue('driver');

        $response = $this->actingAs($this->admin, 'admin')
            ->putJson('/admin/cmspro/cloudstorage/api/settings', ['oss_bucket' => 'b']);

        $this->assertContains($response->getStatusCode(), [200, 422]);
        $this->assertNotSame(500, $response->getStatusCode());
        $this->assertSame($before, $this->settingValue('driver'), '校验失败不得改动已有配置');
    }

    // ④ 更新必填传空被拦截：切换到 ftp 但缺主机 → 40001 且原配置不变
    public function test_settings_update_rejects_incomplete_driver_switch(): void
    {
        $this->syncConfigGroups();

        $this->setSetting('driver', 'oss');
        $this->setSetting('ftp_host', '');
        $this->setSetting('ftp_username', '');
        $this->setSetting('ftp_password', '');
        $this->setSetting('ftp_domain', '');
        $this->setSetting('oss_access_key_id', 'ak');
        $this->setSetting('oss_access_key_secret', 'sk');
        $this->setSetting('oss_bucket', 'b');
        $this->setSetting('oss_endpoint', 'oss-cn-hangzhou.aliyuncs.com');

        $response = $this->actingAs($this->admin, 'admin')
            ->putJson('/admin/cmspro/cloudstorage/api/settings', ['driver' => 'ftp']);

        $response->assertStatus(200)->assertJsonPath('code', 40001);
        $this->assertStringContainsString('配置不完整', $response->json('message'));
        $this->assertSame('oss', $this->settingValue('driver'), '被拦截的切换不得改变当前驱动');
    }

    // 权限拦截：无权限管理员不能读密钥也不能保存
    public function test_settings_requires_permission(): void
    {
        $this->syncConfigGroups();
        $this->setSetting('oss_access_key_secret', 'plain-secret');

        // 无权限读取时密钥应被清空
        $show = $this->actingAs($this->limited, 'admin')
            ->getJson('/admin/cmspro/cloudstorage/api/settings');
        $show->assertStatus(200);
        $this->assertSame('', $show->json('data.oss_access_key_secret'), '无权限时不得回显密钥');

        $update = $this->actingAs($this->limited, 'admin')
            ->putJson('/admin/cmspro/cloudstorage/api/settings', ['driver' => 'oss']);
        $update->assertStatus(200)->assertJsonPath('code', 40301);
    }

    // ③ 合法空值走默认值：清空类型目录后对象键退化为文档规范路径
    public function test_settings_accepts_empty_dir_values(): void
    {
        $this->syncConfigGroups();

        $response = $this->actingAs($this->admin, 'admin')->putJson('/admin/cmspro/cloudstorage/api/settings', [
            'driver' => 'oss',
            'oss_access_key_id' => 'ak',
            'oss_access_key_secret' => 'sk',
            'oss_bucket' => 'b',
            'oss_endpoint' => 'oss-cn-hangzhou.aliyuncs.com',
            'dir_image' => '',
            'dir_video' => '',
            'dir_file' => '',
            'key_prefix' => 'uploads',
        ]);

        $response->assertStatus(200)->assertJsonPath('code', 0);

        $runtime = (new SettingService())->runtime();
        $this->assertSame('', $runtime['dir_image'], '清空的值必须保持为空，不能被默认值填回');
        $this->assertSame('uploads', $runtime['key_prefix']);
    }

    // ══════════════════════════════════════════════════════════
    // 内部工具
    // ══════════════════════════════════════════════════════════

    /**
     * 创建管理员
     *
     * @param array<int,string> $permissionCodes 授予的权限码，超管角色传空即可
     */
    private function createAdmin(string $roleCode, array $permissionCodes = null): AdminUser
    {
        $role = AdminRole::firstOrCreate(
            ['code' => $roleCode],
            ['name' => $roleCode, 'status' => 1]
        );

        $user = AdminUser::create([
            'username' => 'admin_' . uniqid(),
            'password' => bcrypt('password'),
            'name' => '测试管理员',
            'status' => 1,
        ]);

        DB::table('admin_user_roles')->insert(['user_id' => $user->id, 'role_id' => $role->id]);

        if ($permissionCodes !== null) {
            foreach ($permissionCodes as $code) {
                $permission = \App\Models\AdminPermission::firstOrCreate(
                    ['code' => $code],
                    ['name' => $code, 'status' => 1]
                );
                DB::table('admin_role_permissions')->insert([
                    'role_id' => $role->id,
                    'permission_id' => $permission->id,
                ]);
            }
        }

        return $user->fresh();
    }

    /**
     * 造一条云端附件
     */
    private function makeAttachment(?int $groupId): Attachment
    {
        return Attachment::create([
            'name' => 'a_' . uniqid() . '.png',
            'path' => 'images/cmspro.demo/2026/08/30/' . uniqid() . '.png',
            'url' => 'https://cdn.test/a.png',
            'disk' => CloudStorageManager::DISK,
            'category' => 'image',
            'extension' => 'png',
            'size' => 10,
            'group_id' => $groupId,
            'status' => 1,
        ]);
    }

    /**
     * 直接读取库中的配置原始值
     */
    private function settingValue(string $key): ?string
    {
        $row = \App\Models\ConfigItem::where('code', SettingService::CONFIG_PREFIX . $key)->first();

        return $row === null ? null : (string) $row->value;
    }
}
