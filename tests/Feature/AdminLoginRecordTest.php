<?php

namespace Tests\Feature;

use App\Models\AdminUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminLoginRecordTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // 为保证 admin.cppro 等需要的基础表存在，测试仅针对 admin_users / admin_user_roles
        // 通过迁移创建 admin_users 表即可
    }

    public function test_后台表单登录成功会更新登录记录(): void
    {
        $user = AdminUser::create([
            'username' => 'admin',
            'password' => bcrypt('admin123'),
            'name'     => '管理员',
            'status'   => 1,
        ]);

        $this->assertNull($user->last_login_at);
        $this->assertEquals(0, $user->login_count);

        $this->post('/admin/login', [
            'username' => 'admin',
            'password' => 'admin123',
        ])->assertRedirect();

        $user->refresh();
        $this->assertNotNull($user->last_login_at);
        $this->assertEquals(1, $user->login_count);
        $this->assertNotNull($user->last_login_ip);
    }

    public function test_后台登录次数持续累加(): void
    {
        $user = AdminUser::create([
            'username' => 'admin2',
            'password' => bcrypt('admin123'),
            'name'     => '管理员2',
            'status'   => 1,
            'login_count' => 5,
        ]);

        $this->post('/admin/login', [
            'username' => 'admin2',
            'password' => 'admin123',
        ])->assertRedirect();

        $user->refresh();
        $this->assertEquals(6, $user->login_count);
    }

    public function test_后台登录失败不更新登录记录(): void
    {
        $user = AdminUser::create([
            'username' => 'admin3',
            'password' => bcrypt('admin123'),
            'name'     => '管理员3',
            'status'   => 1,
            'login_count' => 3,
        ]);

        $this->post('/admin/login', [
            'username' => 'admin3',
            'password' => 'wrong',
        ])->assertSessionHasErrors('username');

        $user->refresh();
        $this->assertEquals(3, $user->login_count);
        $this->assertNull($user->last_login_at);
    }
}
