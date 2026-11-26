<?php

namespace Tests\Feature;

use App\Models\AdminUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminAccountProfileAvatarTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_persists_builtin_preset_avatar(): void
    {
        $user = AdminUser::create([
            'username' => 'avataradmin',
            'password' => Hash::make('123456'),
            'name' => '头像管理员',
        ]);

        $response = $this->actingAs($user, 'admin')->putJson('/api/admin/account/profile', [
            'name' => '头像管理员',
            'avatar' => '/CmsProUi/img/avatars/dylan_31.svg',
        ]);

        $response->assertOk();
        $response->assertJson(['code' => 0]);

        $user->refresh();
        $this->assertSame('/CmsProUi/img/avatars/dylan_31.svg', $user->avatar);
        $this->assertSame('头像管理员', $user->name);
    }

    public function test_profile_rejects_non_preset_avatar_path(): void
    {
        $user = AdminUser::create([
            'username' => 'avataradmin2',
            'password' => Hash::make('123456'),
            'name' => '头像管理员2',
            'avatar' => '/CmsProUi/img/avatars/dylan_31.svg',
        ]);

        $response = $this->actingAs($user, 'admin')->putJson('/api/admin/account/profile', [
            'name' => '头像管理员2',
            // 非内置预设库路径（历史论坛应用路径/上传路径/任意地址）一律拒绝
            'avatar' => '/apps/cmspro.forum/img/avatars/qq_1.png',
        ]);

        $response->assertStatus(422);

        $user->refresh();
        $this->assertSame('/CmsProUi/img/avatars/dylan_31.svg', $user->avatar);
    }

    public function test_profile_persists_hd_preset_avatar_with_underscore_in_style(): void
    {
        $user = AdminUser::create([
            'username' => 'avataradminhd',
            'password' => Hash::make('123456'),
            'name' => '高清头像管理员',
        ]);

        // qq_hd 风格名含下划线，历史正则 [a-z0-9-]+ 会误判为非法，此处验证可正常保存
        $response = $this->actingAs($user, 'admin')->putJson('/api/admin/account/profile', [
            'name' => '高清头像管理员',
            'avatar' => '/CmsProUi/img/avatars/qq_hd_2.png',
        ]);

        $response->assertOk();
        $response->assertJson(['code' => 0]);

        $user->refresh();
        $this->assertSame('/CmsProUi/img/avatars/qq_hd_2.png', $user->avatar);
    }

    public function test_profile_without_avatar_keeps_original_value(): void
    {
        $user = AdminUser::create([
            'username' => 'avataradmin3',
            'password' => Hash::make('123456'),
            'name' => '头像管理员3',
            'avatar' => '/CmsProUi/img/avatars/qq_5.png',
        ]);

        $response = $this->actingAs($user, 'admin')->putJson('/api/admin/account/profile', [
            'name' => '头像管理员3改',
        ]);

        $response->assertOk();
        $response->assertJson(['code' => 0]);

        $user->refresh();
        $this->assertSame('/CmsProUi/img/avatars/qq_5.png', $user->avatar);
        $this->assertSame('头像管理员3改', $user->name);
    }
}
