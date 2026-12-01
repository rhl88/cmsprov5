<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * 子域名跨域 CORS 中间件
 *
 * 当绑定了子域名的应用（如 bbs.cmspro.com）通过 AJAX 请求主域名 API 时，
 * 需要返回正确的 CORS 响应头。
 *
 * 使用 withCredentials=true 时，Access-Control-Allow-Origin 不能为 *，
 * 必须设置为请求来源的具体 origin。
 *
 * 当前放行签到状态查询 API 及统一登录（SSO）的注册验证码、找回密码公开接口，
 * 供子域名应用页面跨域调用主域名 API。
 */
class AllowSubdomainCors
{
    /**
     * 允许跨域访问的 API 路径前缀
     */
    protected array $allowedPaths = [
        'api/user/cmspro/signin/status',
        // 统一登录（SSO）子域名模式：注册邮箱验证码、找回密码接口需跨域请求主域名
        'api/user/register/email-code',
        'api/user/password/email-code',
        'api/user/password/reset-by-code',
        // 应用图标公开 GET 接口：无副作用，作为子域名应用跨域调用主域名 API 的标准探测端点
        'api/app/*',
        // 官网开发动态公开只读接口：供后台仪表盘等任意来源跨域读取最新动态（见 handle 中的公开只读分支）
        'api/home/moments/latest',
        // 墨迹博客（NiurenInkblog）子域名模式：博客账号页与顶栏直连框架用户 API
        'api/user/profile',
        'api/user/avatar',
        'api/user/password',
        'api/user/logout',
        // 墨迹博客（NiurenInkblog）子域名模式：账号绑定面板（bind-center 组件）跨域调用统一登录绑定 API
        'api/cmspro/sso/user/bindings',
        'api/cmspro/sso/user/unbind/*',
        'api/cmspro/sso/user/bind/*',
        'api/cmspro/sso/user/change-email',
        'api/cmspro/sso/user/change-email/code',
        'api/cmspro/sso/auth/*',
    ];

    /**
     * 处理传入请求
     */
    public function handle(Request $request, Closure $next)
    {
        $origin = $request->header('Origin', '');

        // 无 Origin 头（非跨域请求），直接放行
        if (empty($origin)) {
            return $next($request);
        }

        // 检查请求路径是否在白名单中
        $path = $request->decodedPath();
        $matched = false;
        foreach ($this->allowedPaths as $allowed) {
            if (str_ends_with($allowed, '/*')) {
                $prefix = rtrim($allowed, '/*');
                if (str_starts_with($path, $prefix)) {
                    $matched = true;
                    break;
                }
            } elseif ($path === $allowed) {
                $matched = true;
                break;
            }
        }

        if (!$matched) {
            return $next($request);
        }

        // 公开只读接口分支：api/home/moments/latest 为无状态、只读、无需会话凭据的接口，
        // 供后台仪表盘等任意来源（如 www.cmspro.com）跨域读取官网最新动态。
        // 不受绑定子域名限制，Allow-Origin 直接返回 *（不携带凭据，浏览器不会要求预检凭据）。
        if ($path === 'api/home/moments/latest') {
            // 预检请求（OPTIONS）：直接返回 204，不进入路由层
            if ($request->isMethod('OPTIONS')) {
                return response('', 204, [
                    'Access-Control-Allow-Origin' => '*',
                    'Access-Control-Allow-Methods' => 'GET, OPTIONS',
                    // 页面 $.ajaxSetup 全局携带 X-CSRF-TOKEN 头，跨域预检会要求放行该头
                    'Access-Control-Allow-Headers' => 'Content-Type, X-Requested-With, X-CSRF-TOKEN',
                    'Access-Control-Max-Age' => '86400',
                ]);
            }

            /** @var \Illuminate\Http\Response $response */
            $response = $next($request);

            $response->headers->set('Access-Control-Allow-Origin', '*');

            return $response;
        }

        // 检查 origin 是否为已绑定的子域名
        $boundDomains = \App\Providers\AppServiceProvider::getBoundDomains();
        $allowedOrigin = null;

        foreach ($boundDomains as $domain) {
            $originHost = parse_url($origin, PHP_URL_HOST);
            if ($originHost === $domain) {
                $allowedOrigin = $origin;
                break;
            }
        }

        if (!$allowedOrigin) {
            return $next($request);
        }

        // 预检请求（OPTIONS）：直接返回 204，不进入路由层
        // 若不拦截，OPTIONS 请求会被 auth:web 中间件重定向到登录页（无 cookie），
        // 浏览器收到 302 而非 204/200，判定 CORS 失败。
        // 放行方法须覆盖白名单实际用到的方法：博客账号页资料 / 密码走 PUT，
        // 应用侧还有 DELETE 场景；缺方法会导致预检失败、实际请求被浏览器拦截。
        if ($request->isMethod('OPTIONS')) {
            return response('', 204, [
                'Access-Control-Allow-Origin' => $allowedOrigin,
                'Access-Control-Allow-Credentials' => 'true',
                'Access-Control-Allow-Methods' => 'GET, POST, PUT, DELETE, OPTIONS',
                // 页面 $.ajaxSetup 全局携带 X-CSRF-TOKEN 头，跨域预检会要求放行该头
                'Access-Control-Allow-Headers' => 'Content-Type, X-Requested-With, Authorization, X-CSRF-TOKEN, X-XSRF-TOKEN',
                'Access-Control-Max-Age' => '86400',
            ]);
        }

        /** @var \Illuminate\Http\Response $response */
        $response = $next($request);

        $response->headers->set('Access-Control-Allow-Origin', $allowedOrigin);
        $response->headers->set('Access-Control-Allow-Credentials', 'true');

        return $response;
    }
}
