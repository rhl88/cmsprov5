<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * 用户登录 redirect 回跳测试
 *
 * 覆盖：
 *   1. 登录页携带 redirect 参数时，表单渲染同名隐藏域（POST 提交可透传）；
 *   2. 登录成功后优先回跳 redirect 指定的站内相对路径；
 *   3. redirect 为外部绝对地址（http://evil.com）时拒绝回跳，回退用户中心；
 *   4. redirect 为协议相对地址（//evil.com）时拒绝回跳，回退用户中心；
 *   5. 未携带 redirect 时，登录成功回退用户中心默认地址。
 */
class UserLoginRedirectTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        User::create([
            'username' => 'redirecttester',
            'email' => 'redirecttester@example.com',
            'password' => Hash::make('secret123'),
            'status' => 1,
        ]);
    }

    public function test_登录页携带redirect参数时渲染隐藏域(): void
    {
        $this->get('/user/login?redirect=' . urlencode('/apps/demo'))
            ->assertOk()
            ->assertSee('name="redirect"', false)
            ->assertSee('value="/apps/demo"', false);
    }

    public function test_登录页未携带redirect时不渲染隐藏域(): void
    {
        $this->get('/user/login')
            ->assertOk()
            ->assertDontSee('name="redirect"', false);
    }

    public function test_登录成功后回跳redirect站内地址(): void
    {
        $this->post('/user/login', [
            'username' => 'redirecttester',
            'password' => 'secret123',
            'redirect' => '/apps/demo',
        ])->assertRedirect('/apps/demo');
    }

    public function test_登录成功后redirect外部地址被拒绝回退默认(): void
    {
        $this->post('/user/login', [
            'username' => 'redirecttester',
            'password' => 'secret123',
            'redirect' => 'http://evil.com/steal',
        ])->assertRedirect('/user/');
    }

    public function test_登录成功后redirect协议相对地址被拒绝(): void
    {
        $this->post('/user/login', [
            'username' => 'redirecttester',
            'password' => 'secret123',
            'redirect' => '//evil.com/steal',
        ])->assertRedirect('/user/');
    }

    public function test_未携带redirect登录成功回退用户中心(): void
    {
        $this->post('/user/login', [
            'username' => 'redirecttester',
            'password' => 'secret123',
        ])->assertRedirect('/user/');
    }
}
