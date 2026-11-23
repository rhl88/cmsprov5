<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SiteClosedTest extends TestCase
{
    use RefreshDatabase;

    /**
     * 写入“站点关闭”开关。
     */
    private function toggleSiteClosed(string $value): void
    {
        // config_items.group_id 关联 config_groups，需先造一个分组
        $groupId = DB::table('config_groups')->insertGetId([
            'name' => '测试分组',
            'code' => 'basic_test',
        ]);

        DB::table('config_items')->insert([
            'group_id' => $groupId,
            'code' => 'site_closed',
            'name' => '站点关闭',
            'value' => $value,
            'type' => 'switch',
            'tips' => '',
        ]);
    }

    public function test_站点关闭时前端页面返回503提示页(): void
    {
        $this->toggleSiteClosed('1');

        $response = $this->get('/');

        $response->assertStatus(503);
        $response->assertSee('系统关闭升级中……');
        $response->assertSee('请稍候访问。');
    }

    public function test_站点关闭时应用前端页面也被拦截(): void
    {
        $this->toggleSiteClosed('1');

        $response = $this->get('/cmspro/forum');

        $response->assertStatus(503);
    }

    public function test_站点关闭时后台放行(): void
    {
        $this->toggleSiteClosed('1');

        $response = $this->get('/admin/login');

        $response->assertStatus(200);
        $response->assertDontSee('系统关闭升级中……');
    }

    public function test_站点关闭时_ap_i请求放行(): void
    {
        $this->toggleSiteClosed('1');

        $response = $this->get('/api/admin/config.json');

        $this->assertNotSame(503, $response->getStatusCode());
        $response->assertDontSee('系统关闭升级中……');
    }

    public function test_站点关闭时静态资源放行(): void
    {
        $this->toggleSiteClosed('1');

        $response = $this->get('/Admin/css/admin.css');

        // 功能测试不经过 Web 服务器的静态文件服务，未匹配路由会返回 404；
        // 此处验证站点关闭中间件对静态资源放行：不返回 503，也不输出关闭提示页。
        $this->assertNotSame(503, $response->getStatusCode());
        $response->assertDontSee('系统关闭升级中……');
    }

    public function test_站点未关闭时前端页面正常访问(): void
    {
        $this->toggleSiteClosed('0');

        $response = $this->get('/user/login');

        $this->assertNotSame(503, $response->getStatusCode());
        $response->assertDontSee('系统关闭升级中……');
    }
}
