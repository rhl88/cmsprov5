<?php

namespace Tests\Feature;

use App\Models\AdminUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CsrfTokenApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_未登录访问返回401(): void
    {
        $this->getJson('/api/admin/csrf-token')->assertStatus(401);
    }

    public function test_登录后返回当前会话CSRFToken(): void
    {
        $admin = AdminUser::create([
            'username' => 'super',
            'password' => Hash::make('123456'),
            'name' => '超管',
        ]);

        $response = $this->actingAs($admin, 'admin')->getJson('/api/admin/csrf-token');

        $response->assertOk();
        $response->assertJson(['code' => 0]);
        $this->assertNotEmpty($response->json('data.token'), '应返回非空的 CSRF Token');
        $this->assertSame(session()->token(), $response->json('data.token'), '返回的 Token 应与当前会话 Token 一致');
    }
}
