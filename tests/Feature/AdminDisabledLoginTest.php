<?php

namespace Tests\Feature;

use App\Models\AdminUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDisabledLoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_禁用账号无法通过后台表单登录(): void
    {
        $user = AdminUser::create([
            'username' => 'disabled_user',
            'password' => bcrypt('admin123'),
            'name'     => '禁用用户',
            'status'   => 0,
        ]);

        $this->post('/admin/login', [
            'username' => 'disabled_user',
            'password' => 'admin123',
        ])->assertSessionHasErrors('username');

        // 登录记录不更新
        $user->refresh();
        $this->assertNull($user->last_login_at);
        $this->assertEquals(0, $user->login_count);
    }

    public function test_禁用账号已登录会话访问后台接口被踢出(): void
    {
        $user = AdminUser::create([
            'username' => 'disabled_online',
            'password' => bcrypt('admin123'),
            'name'     => '禁用在先登录用户',
            'status'   => 0,
        ]);

        // 模拟禁用前已建立的会话
        $this->actingAs($user, 'admin')
            ->getJson('/api/admin/users')
            ->assertStatus(401)
            ->assertJsonPath('code', 40102);
    }

    public function test_启用账号登录不受影响(): void
    {
        AdminUser::create([
            'username' => 'enabled_user',
            'password' => bcrypt('admin123'),
            'name'     => '正常用户',
            'status'   => 1,
        ]);

        $this->post('/admin/login', [
            'username' => 'enabled_user',
            'password' => 'admin123',
        ])->assertRedirect();
    }
}
