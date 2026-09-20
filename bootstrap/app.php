<?php

use App\Enums\AppStatus;
use App\Http\Middleware\AllowSubdomainCors;
use App\Http\Middleware\CheckPermission;
use App\Http\Middleware\RecordOperationLog;
use App\Http\Middleware\SubdomainSession;
use App\Http\Responses\ApiResponse;
use App\Models\AppModel;
use Illuminate\Auth\Access\AuthorizationException;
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

        $middleware->validateCsrfTokens(except: [
            'api/user/*',
            'api/comment/*',
            'admin/*/api/*',
            'api/v1/*',
            'api/lmarena/*',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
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

        $exceptions->render(function (AuthorizationException $e, $request) {
            if ($request->expectsJson()) {
                return response()->json(
                    ApiResponse::error(40101, '无访问权限'),
                    403
                );
            }

            return response()->view('errors.403', [], 403);
        });

        $exceptions->render(function (ModelNotFoundException $e, $request) {
            if ($request->expectsJson()) {
                return response()->json(
                    ApiResponse::error(40401, '请求的资源不存在'),
                    404
                );
            }

            return response()->view('errors.404', [], 200);
        });

        $exceptions->render(function (NotFoundHttpException $e, $request) {
            $path = $request->path();
            $segments = explode('/', $path);

            // 后端 / 用户端：从路径反推应用 ID（兼容新旧格式，如 cmspro.qrlink、niuren.distributor）
            if (isset($segments[0]) && ($segments[0] === 'admin' || $segments[0] === 'user')) {
                try {
                    $appId = resolve_app_id_from_path($path);
                    $app = $appId ? AppModel::where('app_id', $appId)->first() : null;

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

            return response()->view('errors.404', [], 200);
        });

        // CSRF Token 过期或失效（Laravel prepareException 会将 TokenMismatchException 转为 HttpException(419)）
        $exceptions->render(function (HttpException $e, $request) {
            if ($e->getStatusCode() !== 419) {
                return;
            }

            if ($request->expectsJson()) {
                return response()->json(
                    ApiResponse::error(41901, '页面已过期，请刷新后重试'),
                    419
                );
            }

            // 登录页 CSRF 过期时直接重定向到登录路由，确保获取新 session 和 token
            if ($request->is('admin/login') || $request->is('user/login')) {
                $route = $request->is('user/login') ? '/user/login' : '/admin/login';
                return redirect($route)->with('error', '页面已过期，请刷新后重试');
            }

            return redirect()->back()->with('error', '页面已过期，请刷新后重试');
        });

        $exceptions->render(function (Throwable $e, $request) {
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
