<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class FrontUserDisabledSessionTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(array $overrides = []): User
    {
        return User::create(array_merge([
            'username' => 'frontuser',
            'email'    => 'frontuser@example.com',
            'password' => Hash::make('secret123'),
            'status'   => 1,
        ], $overrides));
    }

    public function test_禁用前台用户登录被拦截(): void
    {
        $this->createUser(['username' => 'front_disabled', 'status' => 0]);

        $this->post('/user/login', [
            'username' => 'front_disabled',
            'password' => 'secret123',
        ])->assertSessionHasErrors('username');
    }

    public function test_禁用前台用户已登录会话访问页面被踢出(): void
    {
        $user = $this->createUser(['status' => 0]);

        $this->actingAs($user, 'web')
            ->get('/user/dashboard')
            ->assertRedirect('/user/login');
    }

    public function test_禁用前台用户已登录会话访问接口返回401(): void
    {
        $user = $this->createUser(['status' => 0]);

        $this->actingAs($user, 'web')
            ->getJson('/api/user/info')
            ->assertStatus(401)
            ->assertJsonPath('code', 40102);
    }

    public function test_启用前台用户会话不受影响(): void
    {
        $user = $this->createUser();

        $this->actingAs($user, 'web')
            ->getJson('/api/user/info')
            ->assertOk()
            ->assertJson(['code' => 0]);
    }
}
