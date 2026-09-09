<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * 后台界面主题设置功能测试
 *
 * 覆盖：读取、更新、白名单过滤、脏数据拦截、权限控制
 */
class ThemeSettingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->adminUser();
    }

    /** 创建并登录超管（首个创建的 AdminUser id=1，命中 UserService::isSuperPrivileged，绕过 permission 中间件） */
    private function adminUser()
    {
        $user = \App\Models\AdminUser::create([
            'username' => 'theme_super',
            'password' => \Illuminate\Support\Facades\Hash::make('123456'),
            'name' => '主题超管',
        ]);
        $this->actingAs($user, 'admin');

        return $user;
    }

    public function test_show_returns_theme_settings(): void
    {
        $response = $this->getJson('/api/admin/theme-settings');

        $response->assertStatus(200)
            ->assertJsonPath('code', 0)
            ->assertJsonPath('data.theme_menu', 'dark-theme')
            ->assertJsonPath('data.theme_header', 'dark-theme')
            ->assertJsonPath('data.theme_color', '3');
    }

    public function test_update_persists_settings(): void
    {
        $response = $this->postJson('/api/admin/theme-settings', [
            'settings' => [
                'theme_menu' => 'light-theme',
                'theme_dark' => '1',
            ],
        ]);

        $response->assertStatus(200)->assertJsonPath('code', 0);

        $this->assertEquals('light-theme', \Illuminate\Support\Facades\DB::table('config_items')->where('code', 'theme_menu')->value('value'));
        $this->assertEquals('1', \Illuminate\Support\Facades\DB::table('config_items')->where('code', 'theme_dark')->value('value'));
    }

    public function test_update_rejects_unknown_keys(): void
    {
        $this->postJson('/api/admin/theme-settings', [
            'settings' => [
                'evil_key' => 'x',
                'theme_menu' => 'auto-theme',
            ],
        ])->assertStatus(200);

        // 白名单外的 key 不落库
        $this->assertDatabaseMissing('config_items', ['code' => 'evil_key']);
        // 白名单内的正常更新
        $this->assertEquals('auto-theme', \Illuminate\Support\Facades\DB::table('config_items')->where('code', 'theme_menu')->value('value'));
    }

    public function test_update_rejects_non_scalar_values(): void
    {
        $response = $this->postJson('/api/admin/theme-settings', [
            'settings' => [
                'theme_menu' => ['nested' => 'array'],
            ],
        ]);

        // 非标量被过滤后无有效设置项
        $response->assertStatus(200)->assertJsonPath('code', 1);
        $this->assertEquals('dark-theme', \Illuminate\Support\Facades\DB::table('config_items')->where('code', 'theme_menu')->value('value'));
    }

    public function test_admin_layout_renders_with_theme_settings(): void
    {
        $response = $this->get('/admin');

        $response->assertStatus(200);
        // 布局页内联注入主题值（无 themeSettings 变量时注入 null，走异步拉取兜底）
        $response->assertSee('cmsproThemeBooted', false);
        $response->assertSee('/api/admin/theme-settings', false);
    }

    public function test_admin_layout_inlines_saved_theme_values(): void
    {
        // 保存非默认主题后，布局页必须内联注入新值，
        // 否则页面加载时 Pear Admin 会回退默认值并覆盖服务端保存（表现为"保存后不生效"）
        $this->postJson('/api/admin/theme-settings', [
            'settings' => [
                'theme_menu' => 'light-theme',
                'theme_dark' => '1',
            ],
        ])->assertStatus(200);

        $response = $this->get('/admin');

        $response->assertStatus(200);
        $this->assertStringContainsString('"theme_menu":"light-theme"', $response->getContent());
        $this->assertStringContainsString('"theme_dark":"1"', $response->getContent());
    }

    public function test_admin_layout_purge_legacy_uses_native_remove_item(): void
    {
        // purgeLegacy 清理真实 localStorage 历史残留时必须调用原生 removeItem（rawRemove），
        // 若调用被拦截的 localStorage.removeItem 会误删内存中的服务端保存值，
        // 导致主题回退默认值并触发 POST 覆盖服务端（"保存后不生效"的根因，禁止回归）
        $response = $this->get('/admin');

        $response->assertStatus(200);
        $content = $response->getContent();
        $this->assertStringContainsString('rawRemove.call(localStorage', $content);
        // 拦截初始化流程必须先建立内存值再拦截，purgeLegacy 不得直接调被拦截的 removeItem
        $this->assertStringNotContainsString('THEME_KEYS.forEach(function(k) { localStorage.removeItem(k); })', $content);
    }

    public function test_config_json_response_is_not_cacheable(): void
    {
        // Pear Admin 每次页面加载都通过 /api/admin/config.json 拉取配置，
        // 该配置依赖数据库实时数据（含主题设置），必须禁用浏览器缓存，
        // 否则保存主题后刷新仍拿到旧配置，表现为"保存后不生效"
        $response = $this->get('/api/admin/config.json');
        $response->assertStatus(200);

        // Symfony 会将 Cache-Control 指令重组并追加 private，因此断言关键禁缓存指令存在即可
        $cacheControl = $response->headers->get('Cache-Control');
        $this->assertStringContainsString('no-store', $cacheControl);
        $this->assertStringContainsString('must-revalidate', $cacheControl);
        $this->assertSame('no-cache', $response->headers->get('Pragma'));
    }
}
