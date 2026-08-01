<?php

namespace App\Apps\CmsproNav\Controllers\Home;

use App\Apps\CmsproNav\Services\ThemeService;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;

/**
 * 导航前台风格控制器
 *
 * 提供自定义风格动态 CSS 输出：GET /theme/{key}.css。
 * 内容来自数据库（theme_key → base_theme + variables），不落文件，升级不丢失。
 */
class ThemeController extends Controller
{
    /**
     * 输出自定义风格 CSS
     *
     * 仅接受 custom_ 前缀且存在（启用）的风格；否则 404。
     * 响应带 Cache-Control 头，内容经 ThemeService 缓存。
     *
     * @param  string $key 风格标识（路由参数）
     * @return Response
     */
    public function css(string $key): Response
    {
        $css = ThemeService::css($key);

        if ($css === null) {
            abort(404);
        }

        return response($css, 200, [
            'Content-Type' => 'text/css; charset=utf-8',
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }
}
