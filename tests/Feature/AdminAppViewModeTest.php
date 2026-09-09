<?php

namespace Tests\Feature;

use App\Models\AdminUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * 应用管理显示模式（admin_app_view_mode）配置项测试
 *
 * 覆盖：迁移幂等创建配置项、batch 接口更新持久化、keyword 查询接口返回。
 */
class AdminAppViewModeTest extends TestCase
{
    use RefreshDatabase;

    public function test_迁移创建应用管理显示模式配置项(): void
    {
        $this->assertDatabaseHas('config_groups', ['code' => 'basic']);

        $this->assertDatabaseHas('config_items', [
            'code' => 'admin_app_view_mode',
            'name' => '应用管理显示模式',
            'value' => 'card',
            'type' => 'select',
            'status' => 1,
        ]);

        // options 应为 JSON 数组，包含卡片/列表两个选项
        $options = json_decode(
            (string) \DB::table('config_items')->where('code', 'admin_app_view_mode')->value('options'),
            true
        );
        $this->assertSame([
            ['value' => 'card', 'label' => '卡片'],
            ['value' => 'list', 'label' => '列表'],
        ], $options);
    }

    public function test_keyword接口可查询显示模式配置(): void
    {
        $super = AdminUser::create([
            'username' => 'superadmin',
            'password' => Hash::make('123456'),
            'name' => '超管',
        ]);

        $response = $this->actingAs($super, 'admin')
            ->getJson('/api/admin/config-items?keyword=admin_app_view_mode');

        $response->assertOk();
        $response->assertJson(['code' => 0]);
        $data = $response->json('data');
        $this->assertNotEmpty($data);
        $this->assertEquals('admin_app_view_mode', $data[0]['code']);
        $this->assertEquals('card', $data[0]['value']);
    }

    public function test_batch接口更新显示模式并持久化(): void
    {
        $super = AdminUser::create([
            'username' => 'superadmin',
            'password' => Hash::make('123456'),
            'name' => '超管',
        ]);

        $itemId = \DB::table('config_items')->where('code', 'admin_app_view_mode')->value('id');

        $response = $this->actingAs($super, 'admin')
            ->postJson('/api/admin/config-items/batch', [
                'items' => [
                    ['id' => $itemId, 'value' => 'list'],
                ],
            ]);

        $response->assertOk();
        $response->assertJson(['code' => 0]);

        $this->assertDatabaseHas('config_items', [
            'code' => 'admin_app_view_mode',
            'value' => 'list',
        ]);
    }
}
