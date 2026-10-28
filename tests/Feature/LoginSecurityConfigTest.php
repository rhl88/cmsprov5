<?php

namespace Tests\Feature;

use App\Models\AdminUser;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LoginSecurityConfigTest extends TestCase
{
    use RefreshDatabase;

    public function test_后台开启验证码后必须提交正确验证码(): void
    {
        $this->setSecurityConfig(['login_captcha' => '1']);
        $this->createAdmin();

        $this->get('/admin/login')
            ->assertOk()
            ->assertSee('name="captcha"', false);

        $this->post('/admin/login', [
            'username' => 'admin',
            'password' => 'secret123',
        ])->assertSessionHasErrors('captcha');

        $this->get('/admin/login');
        $captcha = session('login_security.captcha.admin.code');

        $this->post('/admin/login', [
            'username' => 'admin',
            'password' => 'secret123',
            'captcha' => strtolower($captcha),
        ])->assertRedirect('/admin');
    }

    public function test_关闭验证码后保持原有登录流程(): void
    {
        $this->setSecurityConfig(['login_captcha' => '0']);
        $this->createAdmin();

        $this->get('/admin/login')
            ->assertOk()
            ->assertDontSee('name="captcha"', false);

        $this->post('/admin/login', [
            'username' => 'admin',
            'password' => 'secret123',
        ])->assertRedirect('/admin');
    }

    public function test_后台失败次数达到配置值后按配置时长锁定(): void
    {
        $this->setSecurityConfig([
            'login_captcha' => '0',
            'login_lock_attempts' => '2',
            'login_lock_duration' => '1',
        ]);
        $this->createAdmin();

        $credentials = ['username' => 'admin', 'password' => 'wrong-password'];
        $this->post('/admin/login', $credentials)->assertSessionHasErrors('username');
        $this->post('/admin/login', $credentials)->assertSessionHasErrors('username');

        $this->post('/admin/login', [
            'username' => 'admin',
            'password' => 'secret123',
        ])->assertSessionHasErrors('username');
        $this->assertGuest('admin');

        $this->travel(61)->seconds();

        $this->post('/admin/login', [
            'username' => 'admin',
            'password' => 'secret123',
        ])->assertRedirect('/admin');
    }

    public function test_登录成功后清除失败计数(): void
    {
        $this->setSecurityConfig([
            'login_captcha' => '0',
            'login_lock_attempts' => '2',
            'login_lock_duration' => '10',
        ]);
        $this->createAdmin();

        $this->post('/admin/login', [
            'username' => 'admin',
            'password' => 'wrong-password',
        ]);
        $this->post('/admin/login', [
            'username' => 'admin',
            'password' => 'secret123',
        ])->assertRedirect('/admin');

        $this->post('/admin/logout');
        $this->post('/admin/login', [
            'username' => 'admin',
            'password' => 'wrong-password',
        ]);

        $this->post('/admin/login', [
            'username' => 'admin',
            'password' => 'secret123',
        ])->assertRedirect('/admin');
    }

    public function test_用户网页登录使用配置化账号锁定(): void
    {
        $this->setSecurityConfig([
            'login_captcha' => '0',
            'login_lock_attempts' => '1',
            'login_lock_duration' => '5',
        ]);
        $this->createUser();

        $this->post('/user/login', [
            'username' => 'frontuser',
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('username');

        $this->post('/user/login', [
            'username' => 'frontuser@example.com',
            'password' => 'secret123',
        ])->assertSessionHasErrors('username');
        $this->assertGuest('web');
    }

    public function test_用户登录接口提供并校验验证码(): void
    {
        $this->setSecurityConfig(['login_captcha' => '1']);
        $this->createUser();

        $this->getJson('/api/login-security/user')
            ->assertOk()
            ->assertJsonPath('code', 0)
            ->assertJsonPath('data.captcha_enabled', true)
            ->assertJsonStructure(['data' => ['captcha_image']]);

        $captcha = session('login_security.captcha.user.code');

        $this->postJson('/api/user/login', [
            'username' => 'frontuser',
            'password' => 'secret123',
            'captcha' => $captcha,
        ])->assertOk()->assertJsonPath('code', 0);

        $this->postJson('/api/user/login', [
            'username' => 'frontuser',
            'password' => 'secret123',
            'captcha' => $captcha,
        ])->assertStatus(422)->assertJsonPath('code', 40201);
    }

    public function test_安全配置拒绝越界的锁定参数(): void
    {
        $this->setSecurityConfig([
            'login_lock_attempts' => '5',
            'login_lock_duration' => '30',
        ]);
        $admin = $this->createAdmin();
        $items = DB::table('config_items')
            ->whereIn('code', ['login_lock_attempts', 'login_lock_duration'])
            ->pluck('id', 'code');

        $this->actingAs($admin, 'admin')
            ->postJson('/api/admin/config-items/batch', [
                'items' => [
                    ['id' => $items['login_lock_attempts'], 'value' => '0'],
                    ['id' => $items['login_lock_duration'], 'value' => '1441'],
                ],
            ])
            ->assertOk()
            ->assertJsonPath('code', 40201);

        $this->assertDatabaseHas('config_items', [
            'code' => 'login_lock_attempts',
            'value' => '5',
        ]);
        $this->assertDatabaseHas('config_items', [
            'code' => 'login_lock_duration',
            'value' => '30',
        ]);

        $this->actingAs($admin, 'admin')
            ->putJson('/api/admin/config-items/'.$items['login_lock_attempts'], [
                'value' => 'not-a-number',
            ])
            ->assertOk()
            ->assertJsonPath('code', 40201);

        $this->assertDatabaseHas('config_items', [
            'code' => 'login_lock_attempts',
            'value' => '5',
        ]);
    }

    private function setSecurityConfig(array $values): void
    {
        $groupId = DB::table('config_groups')->insertGetId([
            'name' => '安全配置',
            'code' => 'security',
            'status' => 1,
        ]);

        foreach ($values as $code => $value) {
            DB::table('config_items')->insert([
                'group_id' => $groupId,
                'name' => $code,
                'code' => $code,
                'value' => $value,
                'type' => $code === 'login_captcha' ? 'switch' : 'number',
                'status' => 1,
            ]);
        }
    }

    private function createAdmin(): AdminUser
    {
        return AdminUser::create([
            'username' => 'admin',
            'password' => Hash::make('secret123'),
            'name' => '管理员',
            'status' => 1,
        ]);
    }

    private function createUser(): User
    {
        return User::create([
            'username' => 'frontuser',
            'email' => 'frontuser@example.com',
            'password' => Hash::make('secret123'),
            'status' => 1,
        ]);
    }
}
