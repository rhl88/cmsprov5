<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;

/**
 * 剥离链接基座中的 index.php
 *
 * 请求经 /index.php 或 /index.php/xxx 进入时，Symfony 会把 /index.php 计入
 * Request::getBaseUrl()，Laravel 的 url() / route() 随之生成
 * http://域名/index.php/xxx 形式的绝对地址；该地址一旦被导航缓存等机制固化，
 * 即使访客从干净地址进入也会持续看到带 index.php 的链接。
 *
 * 开关（.env 的 APP_STRIP_INDEX_PHP）开启且当前 base 以 /index.php 结尾时，
 * 把 URL 生成器的根固定为「协议 + 域名 + index.php 之前的目录」，
 * 后续生成的链接不再带 index.php；子目录部署（base 为 /sub/index.php）
 * 会保留 /sub 前缀，只剥掉 index.php。
 * base 为空（正常伪静态直达）时不做任何改动。
 */
class StripIndexPhp
{
    /** 需要从基座末尾剥离的片段 */
    private const INDEX_SEGMENT = '/index.php';

    public function handle(Request $request, Closure $next)
    {
        $base = $request->getBaseUrl();

        if (config('app.strip_index_php', true)
            && $base !== ''
            && str_ends_with($base, self::INDEX_SEGMENT)) {
            $root = $request->getSchemeAndHttpHost()
                .substr($base, 0, -strlen(self::INDEX_SEGMENT));

            URL::forceRootUrl($root);
        }

        return $next($request);
    }
}
