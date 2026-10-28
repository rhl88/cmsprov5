<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response as BaseResponse;

/**
 * 开发模式视图路径提示条中间件
 *
 * 由 config('app.dev_mode')（环境变量 APP_DEV_MODE）控制。开启时在完整 HTML 页面的
 * &lt;body&gt; 之后注入一条固定悬浮提示条，显示当前页面主视图文件相对项目根目录的路径，
 * 框架视图（resources/views）与应用视图（app/Apps/&#42;/resources/views）均适用，
 * 便于开发排查时直接定位页面对应的模板文件。
 *
 * 关闭时（未配置 / 留空 / false）在 handle() 第一行即透传：不注册视图监听器、
 * 不修改响应，生产环境零输出、零额外开销。
 */
class DevViewPathBanner
{
    /**
     * 提示条模板（样式 + 结构 + 交互脚本）
     *
     * 交互说明：
     * - 点击路径文本复制纯路径（不含「当前文件路径：」前缀），复制结果短暂回显；
     * - 点击最右侧 × 仅移除当前页面的提示条 DOM，不写入 Cookie/LocalStorage，
     *   因此刷新或跳转其它页面后仍会按开关正常显示；
     * - 容器固定定位、不占文档流，故不破坏 height:100vh / overflow:hidden 类布局；
     *   容器 pointer-events:none，仅文本与关闭按钮可交互，顶部其余区域鼠标事件穿透；
     * - 两个交互元素使用原生 button，保证键盘可达、辅助技术可识别，并复位浏览器默认外观。
     *
     * 剪贴板兼容：navigator.clipboard 仅在安全上下文（HTTPS/localhost）可用，
     * 项目常以 HTTP 域名访问，故保留 textarea + execCommand('copy') 降级方案。
     *
     * 占位符 {{ pathAttr }} / {{ pathText }} 由 buildBanner() 替换为转义后的路径。
     */
    private const BANNER_TEMPLATE = <<<'HTML'
<style>
#cmspro-dev-view-path { position:fixed; top:0; left:0; right:0; z-index:2147483647; box-sizing:border-box;
    display:flex; align-items:center; height:22px; padding:0 2px 0 10px;
    background:rgba(23,23,23,.92); color:#7ee787;
    font:12px/22px Consolas,Menlo,"Courier New",monospace; pointer-events:none; }
#cmspro-dev-view-path-text { flex:0 1 auto; min-width:0; overflow:hidden; white-space:nowrap;
    text-overflow:ellipsis; text-align:left; -webkit-appearance:none; appearance:none; border:0;
    background:transparent; padding:0; margin:0; font:inherit; color:inherit;
    pointer-events:auto; cursor:pointer; }
#cmspro-dev-view-path-text:hover { color:#fff; text-decoration:underline; }
#cmspro-dev-view-path-close { flex:0 0 auto; margin-left:auto; width:24px; height:22px; line-height:22px;
    text-align:center; -webkit-appearance:none; appearance:none; border:0; background:transparent;
    padding:0; font:inherit; font-size:14px; color:#8b949e; pointer-events:auto; cursor:pointer; }
#cmspro-dev-view-path-close:hover { color:#fff; background:#da3633; }
</style>
<div id="cmspro-dev-view-path">
    <button type="button" id="cmspro-dev-view-path-text" data-path="{{ pathAttr }}"
        title="点击复制文件路径">{{ pathText }}</button>
    <button type="button" id="cmspro-dev-view-path-close"
        title="关闭当前页面的路径提示" aria-label="关闭当前页面的路径提示">&times;</button>
</div>
<script>
(function () {
    var bar = document.getElementById('cmspro-dev-view-path');
    var text = document.getElementById('cmspro-dev-view-path-text');
    var close = document.getElementById('cmspro-dev-view-path-close');
    if (!bar || !text || !close) { return; }

    var path = text.getAttribute('data-path') || '';
    var label = text.textContent;

    function writeClipboard(value) {
        if (navigator.clipboard && window.isSecureContext) {
            return navigator.clipboard.writeText(value);
        }
        return new Promise(function (resolve, reject) {
            var area = document.createElement('textarea');
            area.value = value;
            area.setAttribute('readonly', '');
            area.style.cssText = 'position:fixed;top:-1000px;left:-1000px;opacity:0';
            document.body.appendChild(area);
            area.select();
            var copied = false;
            try { copied = document.execCommand('copy'); } catch (error) { copied = false; }
            document.body.removeChild(area);
            copied ? resolve() : reject(new Error('execCommand copy failed'));
        });
    }

    function flash(message, failed) {
        text.textContent = message;
        text.style.color = failed ? '#ff7b72' : '#7ee787';
        window.setTimeout(function () {
            text.textContent = label;
            text.style.color = '';
        }, 1500);
    }

    text.addEventListener('click', function () {
        writeClipboard(path).then(function () {
            flash('已复制：' + path, false);
        }, function () {
            flash('复制失败，请手动选择复制', true);
        });
    });

    close.addEventListener('click', function () {
        bar.parentNode.removeChild(bar);
    });
})();
</script>
HTML;

    public function handle(Request $request, Closure $next)
    {
        if (! config('app.dev_mode')) {
            return $next($request);
        }

        // 页面主视图 = 本次请求中最先被渲染的视图：@include 的片段与 @extends 的
        // 父布局都在其之后渲染，故取第一个即可，无需改动任何 Blade 模板
        $mainViewPath = null;

        View::composer('*', function ($view) use (&$mainViewPath) {
            $mainViewPath ??= $view->getPath();
        });

        return $this->injectBanner($next($request), $mainViewPath);
    }

    /**
     * 将提示条注入 HTML 响应的 body 起始标签之后
     *
     * @param  BaseResponse  $response  路由返回的响应
     * @param  string|null   $viewPath  页面主视图文件绝对路径
     */
    protected function injectBanner(BaseResponse $response, ?string $viewPath): BaseResponse
    {
        // 仅处理 Illuminate\Http\Response：流式/文件下载响应无字符串响应体可改写
        if ($viewPath === null || ! $response instanceof Response) {
            return $response;
        }

        $content = $response->getContent();

        if (! $this->isFullHtmlPage($response, $content)) {
            return $response;
        }

        $offset = strpos($content, '>', (int) stripos($content, '<body')) + 1;

        $content = substr_replace($content, $this->buildBanner($this->toRelativePath($viewPath)), $offset, 0);

        // Content-Length 可能已由路由层写入，需与新内容长度同步，否则浏览器会截断页面
        if ($response->headers->has('Content-Length')) {
            $response->headers->set('Content-Length', (string) strlen($content));
        }

        return $response->setContent($content);
    }

    /**
     * 生成提示条 HTML 片段
     *
     * 路径写入 data-path 属性与显示文本两处，均经 e() 转义；交互脚本直接从
     * data-path 读取原始路径，避免在 JavaScript 字符串中二次转义。
     *
     * @param  string  $relativePath  页面主视图相对项目根目录的路径
     */
    protected function buildBanner(string $relativePath): string
    {
        return str_replace(
            ['{{ pathAttr }}', '{{ pathText }}'],
            [e($relativePath), e('当前文件路径：' . $relativePath)],
            self::BANNER_TEMPLATE
        );
    }

    /**
     * 判断响应是否为完整 HTML 页面
     *
     * 双重判定：响应体含 body 标签，且 Content-Type 为 html（或未声明）。
     * 借此排除 JSON 接口、文件下载、以及 layer/AJAX 返回的 HTML 片段（无 body 标签），
     * 避免把提示条写进 JSON 响应体导致前端解析失败。
     *
     * @param  string|false  $content  响应体，非字符串响应返回 false
     */
    protected function isFullHtmlPage(BaseResponse $response, string|false $content): bool
    {
        if (! is_string($content) || $content === '' || stripos($content, '<body') === false) {
            return false;
        }

        $contentType = strtolower((string) $response->headers->get('Content-Type'));

        return $contentType === '' || str_contains($contentType, 'html');
    }

    /**
     * 将视图文件绝对路径转为相对项目根目录的路径
     *
     * 使用系统目录分隔符（Windows 下为反斜杠），例如
     * resources\views\admin\account\index.blade.php、
     * app\Apps\CmsproDemo\resources\views\admin\index.blade.php。
     * 项目外视图（如 vendor 包内视图）无法相对化，原样返回绝对路径。
     */
    protected function toRelativePath(string $absolutePath): string
    {
        $separator = DIRECTORY_SEPARATOR;
        $base = rtrim(str_replace('/', $separator, base_path()), $separator) . $separator;
        $path = str_replace('/', $separator, $absolutePath);

        return str_starts_with($path, $base) ? substr($path, strlen($base)) : $path;
    }
}
