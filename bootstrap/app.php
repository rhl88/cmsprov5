<?php

use App\Enums\AppStatus;
use App\Http\Middleware\AllowSubdomainCors;
use App\Http\Middleware\CheckPermission;
use App\Http\Middleware\RecordOperationLog;
use App\Http\Middleware\SubdomainSession;
use App\Http\Responses\ApiResponse;
use App\Models\AppModel;
use App\Services\AppCircuitBreaker;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'permission' => CheckPermission::class,
            'operation_log' => RecordOperationLog::class,
            'subdomain.session' => SubdomainSession::class,
            'front_user_status' => \App\Http\Middleware\CheckFrontUserStatus::class,
        ]);

        $middleware->redirectGuestsTo(function (\Illuminate\Http\Request $request): string {
            if (str_starts_with($request->path(), 'user')) {
                return '/user/login';
            }

            return '/admin/login';
        });

        // 系统级全局非WWW跳转兜底：覆盖所有请求（含 /admin、/api 及未绑定域名）。
        // 应用级（如 Cmsprohome 官网前台）已单独挂载 ForceWwwRedirect 的路由优先由其自身裁决，
        // 本全局中间件作为兜底，二者共用同一中间件，内部通过请求标记幂等短路，不会重复跳转。
        // 站点关闭拦截：config_items.code = site_closed = '1' 时，前端页面统一返回
        // 「系统关闭升级中…」提示页（HTTP 503）。后台（/admin）与 API（/api/*）不受影响。
        $middleware->prepend(\App\Http\Middleware\SiteClosed::class);

        $middleware->prepend(\App\Http\Middleware\ForceWwwRedirect::class);

        $middleware->prepend(AllowSubdomainCors::class);

        // 链接基座剥离 index.php：开启 APP_STRIP_INDEX_PHP 后，经 /index.php
        // 进入的请求所生成的绝对地址不再带 index.php，避免被导航缓存等机制固化。
        // 置于全局栈最前，确保后续所有 url()/route() 调用拿到干净基座。
        $middleware->prepend(\App\Http\Middleware\StripIndexPhp::class);

        // 开发模式视图路径提示条：APP_DEV_MODE 为 true 时，在 HTML 页面顶部显示当前视图
        // 文件相对项目根目录的路径（含 app/Apps 应用视图）；关闭时中间件内部直接透传。
        // 置于全局栈末尾（最贴近路由），以确保拿到的是路由渲染完成的完整页面响应。
        $middleware->append(\App\Http\Middleware\DevViewPathBanner::class);

        // 正式库同步维护拦截：同步锁存在时前台 503、后台仅 super_admin 放行。
        // 追加在 web/api 组末尾，确保 session 已启动、能解析后台登录用户。
        $middleware->appendToGroup('web', \App\Http\Middleware\DbsyncMaintenance::class);
        $middleware->appendToGroup('api', \App\Http\Middleware\DbsyncMaintenance::class);

        $middleware->validateCsrfTokens(except: [
            'api/user/*',
            'api/comment/*',
            'admin/*/api/*',
            'api/v1/*',
            'api/lmarena/*',
            // XP 在线版后台桌面入口：静态 Next.js 产物无 CSRF token 机制，
            // 写接口豁免 CSRF 后仍受 auth:admin + permission + EnsureXpAdminPermission 保护
            'api/admin/cmspro/windowsxponline/v1/*',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // 应用熔断提示页渲染器。
        // 应用被熔断后其路由不再注册，请求会以 404 落到下方的 NotFoundHttpException 回调，
        // 必须优先于「应用未启用」判断给出明确的故障原因，否则管理员只能看到普通 404，
        // 无从得知应用为何凭空消失。
        $renderCircuitPage = function (string $appId, \Illuminate\Http\Request $request) {
            $state = AppCircuitBreaker::read($appId) ?? [];
            $appName = $appId;

            try {
                $appName = AppModel::where('app_id', $appId)->value('name') ?: $appId;
            } catch (\Throwable) {
                // 数据库不可用时退化为直接展示 app_id
            }

            if ($request->expectsJson()) {
                return response()->json(
                    ApiResponse::error(50301, "应用「{$appName}」启动异常已被自动熔断，请联系管理员"),
                    503
                );
            }

            return response()->view('errors.app-circuit-tripped', [
                'appName' => $appName,
                'appId' => $appId,
                'state' => $state,
                'stateFile' => AppCircuitBreaker::stateFile($appId),
                'retryAfter' => AppCircuitBreaker::retryAfter($appId),
                // 错误详情仅在调试模式展示，避免生产环境向访客泄露内部路径等信息
                'showDetail' => (bool) config('app.debug'),
            ], 503);
        };

        $exceptions->render(function (ValidationException $e, $request) {
            if ($request->expectsJson()) {
                return response()->json(
                    ApiResponse::error(40201, '请求参数不合法', $e->errors()),
                    422
                );
            }

            return redirect()->back()->withInput()->withErrors($e->errors());
        });

        $exceptions->render(function (AuthenticationException $e, $request) {
            if ($request->expectsJson()) {
                return response()->json(
                    ApiResponse::error(40003, '登录已过期，请重新登录'),
                    401
                );
            }

            return redirect()->guest(
                (str_starts_with($request->path(), 'user') || str_starts_with($request->path(), 'boxcode')) ? '/user/login' : route('admin.login')
            );
        });

        // 说明：不在此处注册 AuthorizationException 的渲染回调。prepareException() 会先把它
        // 转成 AccessDeniedHttpException，类型匹配的回调收不到原异常；403 统一由下面的
        // HttpException 回调（$e->getStatusCode() === 403）处理。

        $exceptions->render(function (ModelNotFoundException $e, $request) {
            if ($request->expectsJson()) {
                return response()->json(
                    ApiResponse::error(40401, '请求的资源不存在'),
                    404
                );
            }

            return response()->view('errors.404', [], 404);
        });

        $exceptions->render(function (NotFoundHttpException $e, $request) use ($renderCircuitPage) {
            $path = $request->path();
            $segments = explode('/', $path);

            // 后端 / 用户端：从路径反推应用 ID（兼容新旧格式，如 cmspro.qrlink、niuren.distributor）
            if (isset($segments[0]) && ($segments[0] === 'admin' || $segments[0] === 'user')) {
                try {
                    $appId = resolve_app_id_from_path($path);
                    $app = $appId ? AppModel::where('app_id', $appId)->first() : null;

                    // 熔断优先于「未启用」判断：熔断中的应用在库里仍是启用状态，
                    // 不先拦截就会掉到本回调末尾的普通 404，故障原因被完全掩盖
                    if ($appId !== null && AppCircuitBreaker::isOpen($appId)) {
                        return $renderCircuitPage($appId, $request);
                    }

                    if ($app && $app->status !== AppStatus::ENABLED) {
                        if ($request->expectsJson()) {
                            return response()->json(
                                ApiResponse::error(40301, "应用「{$app->name}」未启用，无法访问"),
                                403
                            );
                        }

                        $view = $segments[0] === 'user'
                            ? 'errors.user-app-disabled'
                            : 'errors.app-disabled';

                        return response()->view($view, ['appName' => $app->name], 403);
                    }
                } catch (\Throwable) {
                }
            }

            // 前端子域名模式：应用禁用后 catch-all 路由 abort(404) 进入此处，
            // 通过绑定域名反推应用 ID，显示应用未启用页
            if (!isset($segments[0]) || $segments[0] !== 'admin' && $segments[0] !== 'user') {
                try {
                    $appId = resolve_app_id_from_domain($request->getHost());
                    $app = $appId ? AppModel::where('app_id', $appId)->first() : null;

                    // 子域名模式下同样优先拦截熔断状态，给出明确原因而非普通 404
                    if ($appId !== null && AppCircuitBreaker::isOpen($appId)) {
                        return $renderCircuitPage($appId, $request);
                    }

                    if ($app && $app->status !== AppStatus::ENABLED) {
                        if ($request->expectsJson()) {
                            return response()->json(
                                ApiResponse::error(40301, "应用「{$app->name}」未启用，无法访问"),
                                403
                            );
                        }

                        return response()->view('errors.app-disabled', ['appName' => $app->name], 403);
                    }
                } catch (\Throwable) {
                }
            }

            if ($request->expectsJson()) {
                return response()->json(
                    ApiResponse::error(40401, '请求的资源不存在'),
                    404
                );
            }

            return response()->view('errors.404', [], 404);
        });

        // 403 权限不足 / 419 CSRF 过期 / 其余 4xx。
        // 403 必须在本回调处理：Laravel 的 prepareException() 会在进入 render 回调之前，
        // 把 AuthorizationException 转换为 Symfony 的 AccessDeniedHttpException（HttpException 子类），
        // 因此「类型为 AuthorizationException」的回调永远匹配不到；而下方 Throwable 兜底又会把
        // 未匹配的 HttpException 统一渲染成 500 —— abort(403)、$this->authorize()、Gate::authorize()、
        // can: 中间件与 FormRequest 鉴权失败都会因此退化成 500。
        // 同理 abort(400/404/405/429) 也会被吞成 500，故在本回调按状态码给出响应；
        // 5xx 与未列出的状态码仍交给 Throwable 兜底，保持 500 语义不变。
        $exceptions->render(function (HttpException $e, $request) {
            $status = $e->getStatusCode();

            if ($status === 403) {
                if ($request->expectsJson()) {
                    return response()->json(
                        ApiResponse::error(40101, '无访问权限'),
                        403,
                        $e->getHeaders()
                    );
                }

                return response()->view('errors.403', [], 403)->withHeaders($e->getHeaders());
            }

            // CSRF Token 过期或失效（prepareException 会将 TokenMismatchException 转为 HttpException(419)）
            if ($status === 419) {
                if ($request->expectsJson()) {
                    return response()->json(
                        ApiResponse::error(41901, '页面已过期，请刷新后重试'),
                        419,
                        $e->getHeaders()
                    );
                }

                // 登录页 CSRF 过期时直接重定向到登录路由，确保获取新 session 和 token
                if ($request->is('admin/login') || $request->is('user/login')) {
                    $route = $request->is('user/login') ? '/user/login' : '/admin/login';
                    return redirect($route)->with('error', '页面已过期，请刷新后重试');
                }

                return redirect()->back()->with('error', '页面已过期，请刷新后重试');
            }

            $messages = [
                400 => '请求不合法',
                404 => '请求的资源不存在',
                405 => '请求方法不被允许',
                429 => '请求过于频繁，请稍后再试',
            ];

            if (! isset($messages[$status])) {
                return;
            }

            // 错误码沿用 status * 100 + 1 的既有约定：40401、41901、50001
            if ($request->expectsJson()) {
                return response()->json(
                    ApiResponse::error($status * 100 + 1, $messages[$status]),
                    $status,
                    $e->getHeaders()
                );
            }

            if ($status === 404) {
                return response()->view('errors.404', [], 404)->withHeaders($e->getHeaders());
            }

            // 400 / 405 / 429 项目内没有专属页面，优先用框架自带视图（vendor 内含 429），
            // 都没有时退化为纯文本，避免再次被兜底成 500
            $frameworkView = "errors::{$status}";
            if (view()->exists($frameworkView)) {
                return response()->view($frameworkView, ['exception' => $e], $status)->withHeaders($e->getHeaders());
            }

            return response($messages[$status], $status)->withHeaders($e->getHeaders());
        });

        $exceptions->render(function (Throwable $e, $request) {
            // 说明：应用启动故障的熔断计数不在此处进行。
            // 应用 Provider 的 register()/boot() 已由 App\Providers\AppServiceProvider
            // 在 booted 回调中用 try-catch 包裹并直接计数，HTTP 与 Console 两种场景
            // 均走同一条路径，异常不会再逃逸到本回调。
            if ($request->expectsJson()) {
                $data = null;
                if (config('app.debug')) {
                    $data = [
                        'exception' => get_class($e),
                        'message' => $e->getMessage(),
                        'file' => $e->getFile(),
                        'line' => $e->getLine(),
                    ];
                }

                return response()->json(
                    ApiResponse::error(50001, '服务器内部错误', $data),
                    500
                );
            }

            if (config('app.debug')) {
                return response()->view('errors.debug', [
                    'exception' => get_class($e),
                    'message' => $e->getMessage(),
                    'file' => $e->getFile(),
                    'line' => $e->getLine(),
                    'trace' => collect($e->getTrace())->map(fn ($frame) => [
                        'file' => $frame['file'] ?? 'internal',
                        'line' => $frame['line'] ?? '',
                        'function' => $frame['function'] ?? '',
                    ])->take(20),
                ], 500);
            }

            return response('服务器内部错误', 500);
        });
    })->create();
