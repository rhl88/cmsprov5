<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\UserGroup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

/**
 * 注册邮箱验证码功能测试
 *
 * 覆盖：发送注册验证码（已注册邮箱拒绝）、
 *       无验证码/错误验证码不予注册、正确验证码注册成功并清除缓存。
 */
class RegisterEmailCodeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // 注册依赖默认用户组，seeder 可能已预置，幂等处理
        UserGroup::firstOrCreate(
            ['code' => 'default'],
            ['name' => '默认组', 'is_default' => 1, 'status' => 1]
        );
        // 模拟后台已配置邮箱（SMTP 用户名已填写）
        config(['mail.mailers.smtp.username' => 'smtp@test.com']);
    }

    public function test_发送注册验证码成功(): void
    {
        config(['mail.default' => 'array']);

        $this->postJson('/api/user/register/email-code', ['email' => 'newuser@test.com'])
            ->assertOk()
            ->assertJson(['code' => 0]);

        $messages = app('mail.manager')->mailer('array')->getSymfonyTransport()->messages()->all();
        $this->assertCount(1, $messages);
        $original = $messages[0]->getOriginalMessage();
        $this->assertSame('newuser@test.com', $original->getTo()[0]->getAddress());
        $this->assertSame('【用户中心】注册验证码', $original->getSubject());
        $this->assertMatchesRegularExpression('/\d{6}/', $original->getHtmlBody());
        $this->assertNotNull(Cache::get('user_register_code:newuser@test.com'));
    }

    public function test_已注册邮箱拒绝发送验证码(): void
    {
        User::create([
            'username' => 'regtest_exists',
            'password' => bcrypt('123456'),
            'email' => 'taken@test.com',
            'status' => 1,
        ]);

        $this->postJson('/api/user/register/email-code', ['email' => 'taken@test.com'])
            ->assertStatus(422)
            ->assertJsonPath('code', 40201)
            ->assertJsonPath('data.email.0', '该邮箱已被注册');
    }

    public function test_未填验证码不予注册(): void
    {
        $payload = [
            'username' => 'regtest_user1',
            'email' => 'reguser1@test.com',
            'password' => '123456',
            'password_confirmation' => '123456',
        ];

        $this->postJson('/api/user/register', $payload)
            ->assertStatus(422)
            ->assertJsonPath('code', 40201)
            ->assertJsonPath('data.email_code.0', '邮箱验证码不能为空');

        $this->assertDatabaseMissing('users', ['username' => 'regtest_user1']);
    }

    public function test_错误验证码不予注册(): void
    {
        Cache::put('user_register_code:reguser2@test.com', '111111', now()->addMinutes(10));

        $payload = [
            'username' => 'regtest_user2',
            'email' => 'reguser2@test.com',
            'password' => '123456',
            'password_confirmation' => '123456',
            'email_code' => '999999',
        ];

        $this->postJson('/api/user/register', $payload)
            ->assertStatus(422)
            ->assertJsonPath('data.email_code.0', '邮箱验证码不正确或已过期');

        $this->assertDatabaseMissing('users', ['username' => 'regtest_user2']);
    }

    public function test_正确验证码注册成功并清除缓存(): void
    {
        Cache::put('user_register_code:reguser3@test.com', '654321', now()->addMinutes(10));

        $payload = [
            'username' => 'regtest_user3',
            'email' => 'reguser3@test.com',
            'password' => '123456',
            'password_confirmation' => '123456',
            'email_code' => '654321',
        ];

        $this->postJson('/api/user/register', $payload)
            ->assertOk()
            ->assertJsonPath('code', 0);

        $this->assertDatabaseHas('users', ['username' => 'regtest_user3', 'email' => 'reguser3@test.com']);
        // 验证码一次性使用，注册成功后失效
        $this->assertNull(Cache::get('user_register_code:reguser3@test.com'));
    }

    public function test_后台未配置邮箱时注册无需验证码(): void
    {
        // 清空 SMTP 用户名，模拟后台未配置邮箱
        config(['mail.mailers.smtp.username' => null]);

        $payload = [
            'username' => 'regtest_user4',
            'email' => 'reguser4@test.com',
            'password' => '123456',
            'password_confirmation' => '123456',
        ];

        $this->postJson('/api/user/register', $payload)
            ->assertOk()
            ->assertJsonPath('code', 0);

        $this->assertDatabaseHas('users', ['username' => 'regtest_user4']);
    }

    public function test_后台未配置邮箱时拒绝发送验证码(): void
    {
        config(['mail.mailers.smtp.username' => null]);

        $this->postJson('/api/user/register/email-code', ['email' => 'newuser@test.com'])
            ->assertStatus(422)
            ->assertJsonPath('data.email.0', '邮件功能未配置，请先在后台系统设置中完成邮箱配置');
    }
}
