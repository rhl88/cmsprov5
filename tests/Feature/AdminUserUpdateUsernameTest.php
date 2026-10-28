<?php

namespace Tests\Feature;

use App\Models\AdminUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminUserUpdateUsernameTest extends TestCase
{
    use RefreshDatabase;

    public function test_update_persists_username_via_http(): void
    {
        // 第一个创建的 AdminUser id=1，命中 UserService::isSuperPrivileged 的 id===1 分支
        $super = AdminUser::create([
            'username' => 'superadmin',
            'password' => Hash::make('123456'),
            'name' => '超管',
        ]);

        $target = AdminUser::create([
            'username' => 'oldusername',
            'password' => Hash::make('123456'),
            'name' => '待改用户',
            'email' => 'old@example.cc',
        ]);

        $response = $this->actingAs($super, 'admin')->putJson("/api/admin/users/{$target->id}", [
            'username' => 'brand_new_username',
            'name' => '待改用户改后',
            'email' => 'old@example.cc',
        ]);

        $response->assertOk();
        $response->assertJson(['code' => 0]);

        $target->refresh();
        $this->assertEquals('待改用户改后', $target->name);
        $this->assertEquals('old@example.cc', $target->email);
        $this->assertEquals('brand_new_username', $target->username);
    }
}