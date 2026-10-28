<?php

namespace Tests\Feature;

use App\Models\AdminUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * 系统设置页展示控制（config-groups 接口可见性与排序）
 *
 * 覆盖：
 * - 后台界面偏好分组 theme（界面主题）不出现在 config-groups 接口
 * - 后台界面偏好项 admin_app_view_mode（应用管理显示模式）不暴露在 items 中
 * - basic 组内 default_timezone（默认时区）排序在 site_copyright（版权信息）之前
 */
class ConfigGroupSettingsVisibilityTest extends TestCase
{
    use RefreshDatabase;

    private function loginSuper(): AdminUser
    {
        $super = AdminUser::create([
            'username' => 'superadmin',
            'password' => Hash::make('123456'),
            'name' => '超管',
        ]);

        return $super;
    }

    public function test_config_groups接口不返回theme分组(): void
    {
        $response = $this->actingAs($this->loginSuper(), 'admin')
            ->getJson('/api/admin/config-groups');

        $response->assertOk();
        $response->assertJson(['code' => 0]);

        $codes = array_column($response->json('data'), 'code');
        $this->assertNotContains('theme', $codes);
    }

    public function test_config_groups接口basic组不暴露admin_app_view_mode(): void
    {
        $response = $this->actingAs($this->loginSuper(), 'admin')
            ->getJson('/api/admin/config-groups');

        $response->assertOk();
        $response->assertJson(['code' => 0]);

        $groups = $response->json('data');
        $basic = collect($groups)->firstWhere('code', 'basic');
        $this->assertNotNull($basic);

        $itemCodes = array_column($basic['items'], 'code');
        $this->assertNotContains('admin_app_view_mode', $itemCodes);
    }

    public function test_default_timezone排序在site_copyright之前(): void
    {
        // 模拟生产环境：basic 组已存在这两项（含 seeder），迁移 000003 应将时区置于版权之前
        $basicGroupId = \DB::table('config_groups')->where('code', 'basic')->value('id');
        $this->assertNotNull($basicGroupId);

        \DB::table('config_items')->insert([
            ['group_id' => $basicGroupId, 'code' => 'default_timezone', 'name' => '默认时区', 'value' => 'Asia/Shanghai', 'type' => 'select', 'sort' => 0, 'status' => 1],
            ['group_id' => $basicGroupId, 'code' => 'site_copyright', 'name' => '版权信息', 'value' => '', 'type' => 'textarea', 'sort' => 0, 'status' => 1],
        ]);

        // 重新执行排序迁移，验证其对 sort 字段的实际调整
        $migration = require database_path('migrations/2026_09_09_000003_adjust_basic_config_sort_for_settings.php');
        $migration->up();

        $this->assertDatabaseHas('config_items', [
            'code' => 'default_timezone',
            'sort' => 6,
        ]);
        $this->assertDatabaseHas('config_items', [
            'code' => 'site_copyright',
            'sort' => 7,
        ]);

        $response = $this->actingAs($this->loginSuper(), 'admin')
            ->getJson('/api/admin/config-groups');
        $response->assertOk();
        $response->assertJson(['code' => 0]);

        $groups = $response->json('data');
        $basic = collect($groups)->firstWhere('code', 'basic');
        $this->assertNotNull($basic);

        $itemCodes = array_column($basic['items'], 'code');
        $tzPos = array_search('default_timezone', $itemCodes, true);
        $copyrightPos = array_search('site_copyright', $itemCodes, true);

        $this->assertNotFalse($tzPos, 'basic 组应包含 default_timezone');
        $this->assertNotFalse($copyrightPos, 'basic 组应包含 site_copyright');
        $this->assertLessThan($copyrightPos, $tzPos);
    }
}