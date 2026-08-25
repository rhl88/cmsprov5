<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * 找回密码邮箱验证码接口测试
 *
 * 覆盖：发送验证码（邮件视图真实渲染、收件人与主题正确，回归 Message::view() 不存在的问题）、
 *       未注册邮箱拒绝、邮箱格式校验。
 */
class PasswordEmailCodeTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(string $email): User
    {
        return User::create([
            'username' => 'pwtest_' . uniqid(),
            'password' => bcrypt('123456'),
            'nickname' => '测试用户',
            'email' => $email,
            'status' => 1,
        ]);
    }

    public function test_发送验证码成功并使用视图渲染邮件(): void
    {
        // 使用 array 驱动真实构建邮件，验证视图渲染与消息组装无异常
        config(['mail.default' => 'array']);
        $this->createUser('test@test.com');

        $this->postJson('/api/user/password/email-code', ['email' => 'test@test.com'])
            ->assertOk()
            ->assertJson(['code' => 0]);

        $messages = $this->arrayTransportSentMessages();
        $this->assertCount(1, $messages);

        $original = $messages[0]->getOriginalMessage();
        $this->assertSame('test@test.com', $original->getTo()[0]->getAddress());
        $this->assertSame('【用户中心】密码重置验证码', $original->getSubject());
        // 验证码渲染进邮件正文
        $this->assertMatchesRegularExpression('/\d{6}/', $original->getHtmlBody());
    }

    public function test_未注册邮箱返回参数错误(): void
    {
        config(['mail.default' => 'array']);

        $this->postJson('/api/user/password/email-code', ['email' => 'nobody@test.com'])
            ->assertStatus(422)
            ->assertJsonPath('code', 40201)
            ->assertJsonPath('data.email.0', '该邮箱未注册');

        $this->assertEmpty($this->arrayTransportSentMessages());
    }

    private function arrayTransportSentMessages(): array
    {
        return app('mail.manager')->mailer('array')->getSymfonyTransport()->messages()->all();
    }

    public function test_邮箱格式校验失败(): void
    {
        $this->postJson('/api/user/password/email-code', ['email' => 'not-an-email'])
            ->assertStatus(422)
            ->assertJsonPath('code', 40201)
            ->assertJsonPath('data.email.0', 'The email field must be a valid email address.');
    }
}