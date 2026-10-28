<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * 验证前台"记住登录状态"功能的端到端测试。
 *
 * 覆盖场景：
 * 1. 勾选 remember 登录 → 下发 remember cookie + 写入 remember_token
 * 2. 不勾选 remember 登录 → 无 remember cookie + remember_token 为空
 * 3. session 失效后 → remember cookie 自动重建登录状态
 */
class UserRememberLoginTest extends TestCase
{
    use RefreshDatabase;

    /**
     * 创建一个测试用前台用户。
     */
    private function createUser(): User
    {
        return User::create([
            'username' => 'testuser',
            'email'    => 'testuser@example.com',
            'password' => Hash::make('secret123'),
            'status'   => 1,
        ]);
    }

    /**
     * 从响应中提取 remember cookie。
     */
    private function extractRememberCookie($response): ?\Symfony\Component\HttpFoundation\Cookie
    {
        return collect($response->headers->getCookies())
            ->first(fn ($cookie) => str_starts_with($cookie->getName(), 'remember_web_'));
    }

    public function test_勾选记住登录状态会下发remember_cookie并写入token(): void
    {
        $user = $this->createUser();

        $response = $this->post('/user/login', [
            'username' => 'testuser',
            'password' => 'secret123',
            'remember' => 1,
        ]);

        $response->assertRedirect('/user/');

        $rememberCookie = $this->extractRememberCookie($response);
        $this->assertNotNull($rememberCookie, '应下发 remember_web_* cookie');

        $user->refresh();
        $this->assertNotNull($user->remember_token, 'users.remember_token 应已写入');
    }

    public function test_不勾选记住登录状态不下发remember_cookie且token为空(): void
    {
        $user = $this->createUser();

        $response = $this->post('/user/login', [
            'username' => 'testuser',
            'password' => 'secret123',
        ]);

        $response->assertRedirect('/user/');

        $rememberCookie = $this->extractRememberCookie($response);
        $this->assertNull($rememberCookie, '不应下发 remember cookie');

        $user->refresh();
        $this->assertNull($user->remember_token, 'users.remember_token 应为空');
    }

    public function test_session失效后remember_cookie自动重建登录状态(): void
    {
        $user = $this->createUser();

        // 勾选 remember 登录
        $response = $this->post('/user/login', [
            'username' => 'testuser',
            'password' => 'secret123',
            'remember' => 1,
        ]);

        $rememberCookie = $this->extractRememberCookie($response);
        $this->assertNotNull($rememberCookie, '前置条件：remember cookie 已下发');

        $user->refresh();
        $this->assertNotNull($user->remember_token, '前置条件：remember_token 已写入');

        // 清除 session 中的认证数据，模拟 session 过期后内容为空
        $this->flushSession();
        // 携带 remember cookie 发起请求，应自动重建登录状态
        $this->withCookie($rememberCookie->getName(), $rememberCookie->getValue());

        // 访问需要认证的前台用户中心，remember cookie 应自动重建登录状态
        $this->get('/user/')->assertOk();
    }
}
