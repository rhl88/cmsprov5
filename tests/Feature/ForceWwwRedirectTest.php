<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ForceWwwRedirectTest extends TestCase
{
    use RefreshDatabase;

    /**
     * 返回（或创建）测试用配置分组，供各配置项复用。
     */
    private function configGroupId(): int
    {
        $id = DB::table('config_groups')->where('code', 'basic_test')->value('id');
        if ($id) {
            return (int) $id;
        }

        return (int) DB::table('config_groups')->insertGetId([
            'name' => '测试分组',
            'code' => 'basic_test',
        ]);
    }

    /**
     * 写入配置项（按 code 唯一定位，避免与迁移写入的同名配置项并存）。
     *
     * 中间件按 code 全局读取配置值，若同时存在多条同 code 记录会取到错误的一条，
     * 故此处统一使用 updateOrInsert 归并为单条记录。
     */
    private function putConfigItem(string $code, string $name, string $value, string $type): void
    {
        DB::table('config_items')->updateOrInsert(
            ['code' => $code],
            [
                'group_id' => $this->configGroupId(),
                'name' => $name,
                'value' => $value,
                'type' => $type,
                'tips' => '',
                'status' => 1,
            ]
        );
    }

    /**
     * 在 config_items 写入“非WWW跳转”开关。
     */
    private function toggleSwitch(string $value): void
    {
        $this->putConfigItem('force_www_redirect', '非WWW跳转', $value, 'switch');
    }

    /**
     * 在 config_items 写入“主域名”配置。
     */
    private function setMainDomain(string $value): void
    {
        $this->putConfigItem('main_domain', '主域名', $value, 'text');
    }

    protected function hostRequest(string $method, string $uri, string $host)
    {
        // 使用绝对 URL 确保请求 Host 精确为给定 host（测试默认 localhost 会被中间件跳过）
        return $this->call($method, "http://{$host}{$uri}");
    }

    public function test_get_request_on_non_www_binds_to_www_with_301(): void
    {
        $this->toggleSwitch('1');

        // 未绑定应用的子域名（box.cmspro.com）+ GET：301 跳转到 www 主域名，并保留 path 与 query
        $response = $this->hostRequest('GET', '/foo?x=1', 'box.cmspro.com');

        $response->assertStatus(301);
        $response->assertRedirect('http://www.cmspro.com/foo?x=1');
        // 测试框架会对 Cache-Control 规范化（追加 private 并重排），仅校验关键指令存在
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $this->assertStringContainsString('no-cache', $response->headers->get('Cache-Control'));
    }

    public function test_post_request_on_api_keeps_method_with_308(): void
    {
        $this->toggleSwitch('1');

        // 未绑定子域名 + POST（携带请求体）：使用 308 保留请求方法与 body，避免 301 转 GET 丢数据
        $response = $this->hostRequest('POST', '/api/something', 'box.cmspro.com');

        $response->assertStatus(308);
        $this->assertEquals('http://www.cmspro.com/api/something', $response->headers->get('Location'));
    }

    public function test_options_preflight_is_passed_through(): void
    {
        $this->toggleSwitch('1');

        // OPTIONS 预检请求放行，避免破坏跨域 CORS 预检
        $response = $this->hostRequest('OPTIONS', '/api/something', 'box.cmspro.com');

        $this->assertNotSame([301, 308], [$response->getStatusCode(), $response->getStatusCode()]);
        $this->assertNull($response->headers->get('Location'));
    }

    public function test_switch_disabled_passes_through(): void
    {
        $this->toggleSwitch('0');

        // 开关关闭时不跳转
        $response = $this->hostRequest('GET', '/foo', 'box.cmspro.com');

        $this->assertNotSame(301, $response->getStatusCode());
        $this->assertNotSame(308, $response->getStatusCode());
        $this->assertNull($response->headers->get('Location'));
    }

    public function test_bound_app_subdomain_passes_through(): void
    {
        $this->toggleSwitch('1');

        // 模拟 box.cmspro.com 为已绑定应用的子域名：应放行，不跳转
        $prop = new \ReflectionProperty(\App\Providers\AppServiceProvider::class, 'boundDomains');
        $prop->setAccessible(true);
        $original = $prop->getValue(null);
        $prop->setValue(null, ['box.cmspro.com']);

        try {
            $response = $this->hostRequest('GET', '/', 'box.cmspro.com');

            $this->assertNotSame(301, $response->getStatusCode());
            $this->assertNotSame(308, $response->getStatusCode());
            $this->assertNull($response->headers->get('Location'));
        } finally {
            $prop->setValue(null, $original);
        }
    }

    public function test_main_domain_config_overrides_app_url(): void
    {
        $this->toggleSwitch('1');
        $this->setMainDomain('example.com');

        // 配置主域名后，非WWW域名跳转到该主域名的 www 版本
        $response = $this->hostRequest('GET', '/foo', 'box.other.com');

        $response->assertStatus(301);
        $response->assertRedirect('http://www.example.com/foo');
    }

    public function test_blank_main_domain_falls_back_to_app_url(): void
    {
        $this->toggleSwitch('1');
        $this->setMainDomain('');

        // 主域名留空时回退 .env 的 APP_URL（www.cmspro.com）
        $response = $this->hostRequest('GET', '/foo', 'box.other.com');

        $response->assertStatus(301);
        $response->assertRedirect('http://www.cmspro.com/foo');
    }

    public function test_main_domain_with_scheme_and_path_is_normalized(): void
    {
        $this->toggleSwitch('1');
        $this->setMainDomain('https://example.com/');

        // 主域名误填协议与路径时，规范化后仍能正确跳转
        $response = $this->hostRequest('GET', '/foo', 'box.other.com');

        $response->assertStatus(301);
        $response->assertRedirect('http://www.example.com/foo');
    }
}