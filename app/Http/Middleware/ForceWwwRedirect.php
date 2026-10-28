<?php

namespace App\Http\Middleware;

use App\Providers\AppServiceProvider;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * 强制 WWW 跳转中间件
 *
 * 开启后（config_items.code = force_www_redirect = '1'）：
 * - 已绑定应用的子域名（如 a.xx.com）：正常访问
 * - www 子域名（如 www.xx.com）：正常访问
 * - 根域名（如 xx.com）：跳转到 www.xx.com
 * - 未绑定的子域名（如 b.xx.com）：跳转到 www.xx.com
 *
 * 主域名来源：优先取后台"主域名"配置（config_items.code = main_domain），
 * 未配置时回退 .env 的 APP_URL（与 main_url() 辅助函数保持一致）。
 * 主域名已以 www. 开头时直接作为目标；否则加 www. 前缀。
 *
 * 跳转状态码：
 * - GET / HEAD：301 永久跳转（利于 SEO）
 * - 其他方法（POST / PUT / PATCH / DELETE 等）：308 永久跳转（保留请求方法与请求体，
 *   避免 301 将 POST 转为 GET 而丢失 body）
 *
 * 幂等短路：同一次请求若已被本中间件（应用级路由中间件或系统级全局中间件之一）裁决过，
 * 则直接放行，避免因多个挂载点重复执行产生重复判定或跳转。
 */
class ForceWwwRedirect
{
    /** 请求属性标记：标识本中间件已裁决过该请求，用于多挂载点幂等短路 */
    private const HANDLED_KEY = 'force_www_redirect_handled';

    public function handle(Request $request, Closure $next)
    {
        // 本请求已由本中间件裁决过（应用级或全局级），直接放行，避免重复执行
        if ($request->attributes->has(self::HANDLED_KEY)) {
            return $next($request);
        }

        // 配置开关关闭时直接放行
        if (! $this->isEnabled()) {
            return $this->pass($request, $next);
        }

        $host = $request->getHost();

        // 开发环境或 IP/localhost 放行
        if ($this->shouldSkip($host)) {
            return $this->pass($request, $next);
        }

        // 已是 www. 开头，放行
        if (str_starts_with($host, 'www.')) {
            return $this->pass($request, $next);
        }

        // OPTIONS 预检请求放行：跳转会破坏浏览器跨域预检（CORS），且预检本身无业务意义
        if ($request->isMethod('OPTIONS')) {
            return $this->pass($request, $next);
        }

        // 已绑定应用的子域名，放行
        if (in_array($host, AppServiceProvider::getBoundDomains(), true)) {
            return $this->pass($request, $next);
        }

        // 解析主域名：优先取后台"主域名"配置，未配置时回退 .env 的 APP_URL
        $mainHost = $this->resolveMainHost();
        if (! $mainHost) {
            return $this->pass($request, $next);
        }

        // 目标 host：主域名已 www. 开头则直接用，否则加 www. 前缀
        $targetHost = str_starts_with($mainHost, 'www.') ? $mainHost : 'www.'.$mainHost;

        // 防御性：当前 host 已等于目标 host，放行
        if ($host === $targetHost) {
            return $this->pass($request, $next);
        }

        // 构造目标 URL，保留 scheme、path、query
        $targetUrl = $request->getScheme().'://'.$targetHost.$request->getRequestUri();

        // GET/HEAD 使用 301（利于 SEO）；其余方法使用 308 保留请求方法与请求体
        $statusCode = in_array($request->getMethod(), ['GET', 'HEAD'], true) ? 301 : 308;

        // 预检请求已在上面放行，到达此处即为实际业务请求，标记后响应跳转
        $request->attributes->set(self::HANDLED_KEY, true);

        // 使用 Cache-Control: no-store 防止浏览器永久缓存跳转结果
        // 因为配置（force_www_redirect 开关、应用 access_mode）可能随时变更，
        // 若浏览器缓存 301，配置变更后用户无法访问新地址（Ctrl+F5 也无法清除缓存）
        return redirect()->away($targetUrl, $statusCode)
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
    }

    /**
     * 放行当前请求，并记录裁决标记，供同次请求内后续挂载点幂等短路
     */
    protected function pass(Request $request, Closure $next)
    {
        $request->attributes->set(self::HANDLED_KEY, true);

        return $next($request);
    }

    /**
     * 读取配置开关
     *
     * 直接查表避免依赖模型缓存（与 AppServiceProvider::applySessionLifetime 同样的模式）
     */
    protected function isEnabled(): bool
    {
        try {
            return DB::table('config_items')
                ->where('code', 'force_www_redirect')
                ->where('status', 1)
                ->value('value') === '1';
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * 解析主域名
     *
     * 优先读取后台"主域名"配置（config_items.code = main_domain），
     * 未配置或无法解析时回退 .env 的 APP_URL，保持与历史行为一致。
     *
     * @return string|null 规范化后的纯 host（不含协议与路径），无法解析时返回 null
     */
    protected function resolveMainHost(): ?string
    {
        $configured = $this->normalizeHost($this->configuredMainDomain());
        if ($configured) {
            return $configured;
        }

        $host = parse_url((string) config('app.url'), PHP_URL_HOST);

        return is_string($host) && $host !== '' ? $host : null;
    }

    /**
     * 读取后台"主域名"配置值（直接查表，避免依赖模型缓存）
     */
    protected function configuredMainDomain(): ?string
    {
        try {
            $value = DB::table('config_items')
                ->where('code', 'main_domain')
                ->where('status', 1)
                ->value('value');
        } catch (\Throwable) {
            return null;
        }

        return is_string($value) ? $value : null;
    }

    /**
     * 将主域名配置规范化为纯 host
     *
     * 兼容管理员误填协议或路径（如 https://cmspro.com/、cmspro.com/admin）的情况。
     */
    protected function normalizeHost(?string $value): ?string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }

        // 无协议时补 http:// 前缀，交给 parse_url 统一提取 host
        $host = parse_url(str_contains($value, '://') ? $value : 'http://'.$value, PHP_URL_HOST);

        return is_string($host) && $host !== '' ? $host : null;
    }

    /**
     * 判断是否跳过重定向（开发环境兼容）
     */
    protected function shouldSkip(string $host): bool
    {
        // IP 地址（IPv4/IPv6）
        if (filter_var($host, FILTER_VALIDATE_IP)) {
            return true;
        }

        // localhost 及回环地址
        if (in_array($host, ['localhost', '127.0.0.1', '::1'], true)) {
            return true;
        }

        // 单段主机名（无点号，如 localhost、内部主机名）
        if (! str_contains($host, '.')) {
            return true;
        }

        return false;
    }
}