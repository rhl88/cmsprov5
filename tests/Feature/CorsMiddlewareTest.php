<?php

namespace Tests\Feature;

use App\Http\Middleware\AllowSubdomainCors;
use Illuminate\Http\Request;
use Tests\TestCase;

/**
 * AllowSubdomainCors 中间件测试：验证官网开发动态公开只读接口的跨域放行逻辑
 */
class CorsMiddlewareTest extends TestCase
{
    /**
     * 公开只读接口 api/home/moments/latest 应对任意来源放行并返回 CORS 头
     */
    public function test_公开只读接口对任意来源返回CORS头(): void
    {
        $middleware = new AllowSubdomainCors();

        $request = Request::create('/api/home/moments/latest', 'GET');
        $request->headers->set('Origin', 'http://www.cmspro.com');

        $response = $middleware->handle($request, function () {
            return response()->json(['code' => 0, 'message' => 'success', 'data' => []]);
        });

        $this->assertEquals('*', $response->headers->get('Access-Control-Allow-Origin'));
        $this->assertNull($response->headers->get('Access-Control-Allow-Credentials'));
        $this->assertEquals(200, $response->getStatusCode());
    }

    /**
     * 公开只读接口的 OPTIONS 预检请求应直接返回 204 且带 CORS 头
     */
    public function test_公开只读接口预检请求返回204(): void
    {
        $middleware = new AllowSubdomainCors();

        $request = Request::create('/api/home/moments/latest', 'OPTIONS');
        $request->headers->set('Origin', 'http://www.cmspro.com');

        $response = $middleware->handle($request, function () {
            return response('', 200);
        });

        $this->assertEquals(204, $response->getStatusCode());
        $this->assertEquals('*', $response->headers->get('Access-Control-Allow-Origin'));
    }

    /**
     * 非白名单路径即使带 Origin 也不附加 CORS 头（维持原有受限策略）
     */
    public function test_非白名单路径不附加CORS头(): void
    {
        $middleware = new AllowSubdomainCors();

        $request = Request::create('/api/admin/dashboard/stats', 'GET');
        $request->headers->set('Origin', 'http://www.cmspro.com');

        $response = $middleware->handle($request, function () {
            return response()->json(['code' => 0]);
        });

        $this->assertNull($response->headers->get('Access-Control-Allow-Origin'));
    }
}
