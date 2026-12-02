<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Services\AppBackupService;
use App\Services\AppInstallerService;
use App\Services\AppManagerService;
use App\Services\AppMarketService;
use App\Services\AppPackageChunkUploadService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class AppController extends Controller
{
    protected AppManagerService $managerService;

    protected AppInstallerService $installerService;

    protected AppMarketService $marketService;

    protected AppBackupService $backupService;

    public function __construct(
        AppManagerService $managerService,
        AppInstallerService $installerService,
        AppMarketService $marketService,
        AppBackupService $backupService
    ) {
        $this->managerService = $managerService;
        $this->installerService = $installerService;
        $this->marketService = $marketService;
        $this->backupService = $backupService;
    }

    /**
     * 清理输出缓冲区并返回 JSON 响应
     *
     * 应用安装/卸载过程中会直接 require 迁移文件等 PHP 文件，
     * 若这些文件开头带有 UTF-8 BOM 或其他意外输出，会导致 JSON 响应体前混入
     * 非 JSON 字符，使前端 jQuery 解析失败进入 error 回调。
     * 此方法在返回 JSON 前清理所有输出层，确保响应体是纯 JSON。
     */
    protected function cleanJsonResponse(array $data): \Illuminate\Http\JsonResponse
    {
        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        return response()->json($data);
    }

    public function index()
    {
        $result = $this->managerService->getInstalledApps();

        return response()->json($result);
    }

    public function available()
    {
        $result = $this->managerService->getAllAvailableApps();

        return response()->json($result);
    }

    public function show(string $appId)
    {
        $result = $this->managerService->getApp($appId);

        return response()->json($result);
    }

    public function upload(Request $request)
    {
        $request->validate([
            'package' => 'required|file|max:51200',
        ]);

        $file = $request->file('package');
        if (!$file || strtolower($file->getClientOriginalExtension()) !== 'zip') {
            return response()->json(\App\Http\Responses\ApiResponse::error(40001, '仅支持 .zip 格式的应用包'));
        }

        $targetAppId = $request->input('app_id');

        $result = $this->installerService->uploadAndInstall($file, $targetAppId, $this->parseParentMenuIds($request));

        return $this->cleanJsonResponse($result);
    }

    /**
     * 应用包分片上传：初始化会话
     *
     * 与附件分片三接口（AttachmentController::chunkInit 等）同一套协议：
     * init 同时承担通道判定与前置校验——服务端按 PHP 体积限制算出权威 chunk_size，
     * size <= chunk_size 时返回 use_chunk=false 让前端回退 apps/upload 单请求通道。
     * 仅接受 .zip 应用包，大小上限 2GB（AppPackageChunkUploadService）。
     */
    public function chunkInit(Request $request, AppPackageChunkUploadService $chunkService)
    {
        if ($denied = $this->ensureCanUploadPackage($request)) {
            return $denied;
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'size' => 'required|integer|min:1',
            'identifier' => 'required|string|max:64',
        ], [], ['name' => '应用包文件名', 'size' => '文件大小', 'identifier' => '文件标识']);

        try {
            return response()->json($chunkService->init(
                $validated['name'],
                (int) $validated['size'],
                strtolower($validated['identifier'])
            ));
        } catch (\Exception $e) {
            return $this->cleanJsonResponse(ApiResponse::error(50001, '分片初始化失败：'.$e->getMessage()));
        }
    }

    /**
     * 应用包分片上传：接收单个分片
     *
     * 每个请求只承载一个小分片，单请求耗时与体积远低于 PHP 与 nginx 限制，
     * 不会触发 post_max_size 丢弃请求体或 fastcgi_read_timeout 切断连接；
     * 同一序号重复上传由 Service 层幂等覆盖，支撑前端断点续传与自动重试。
     */
    public function chunkUpload(Request $request, AppPackageChunkUploadService $chunkService)
    {
        if ($denied = $this->ensureCanUploadPackage($request)) {
            return $denied;
        }

        $validated = $request->validate([
            'upload_id' => 'required|string|max:64',
            'chunk_index' => 'required|integer|min:0',
            'chunk' => 'required|file',
        ], [], ['upload_id' => '上传会话', 'chunk_index' => '分片序号', 'chunk' => '分片内容']);

        try {
            return response()->json($chunkService->saveChunk(
                strtolower($validated['upload_id']),
                (int) $validated['chunk_index'],
                $request->file('chunk')
            ));
        } catch (\Exception $e) {
            return response()->json(ApiResponse::error(50001, '分片接收失败：'.$e->getMessage()));
        }
    }

    /**
     * 应用包分片上传：合并分片并安装/升级
     *
     * 合并产物移动到 package_path 后交给 installFromUploadedZip()，
     * 响应结构与 apps/upload 完全一致（app_id 不匹配、依赖缺失等业务错误原样透传）。
     * 缺片时返回 40201 + missing 序号数组，前端可凭同一 identifier 续传。
     */
    public function chunkComplete(Request $request, AppPackageChunkUploadService $chunkService)
    {
        if ($denied = $this->ensureCanUploadPackage($request)) {
            return $denied;
        }

        $validated = $request->validate([
            'upload_id' => 'required|string|max:64',
            'name' => 'required|string|max:255',
            'app_id' => 'nullable|string|max:100',
        ], [], ['upload_id' => '上传会话', 'name' => '应用包文件名']);

        try {
            $result = $chunkService->complete(
                strtolower($validated['upload_id']),
                $validated['name'],
                [
                    'app_id' => $validated['app_id'] ?? null,
                    'parent_menu_ids' => $this->parseParentMenuIds($request),
                ]
            );

            return $this->cleanJsonResponse($result);
        } catch (\Exception $e) {
            return $this->cleanJsonResponse(ApiResponse::error(50001, '分片合并失败：'.$e->getMessage()));
        }
    }

    /**
     * 应用包分片三接口的权限闸门
     *
     * CheckPermission 按 URI 推导出的 admin.apps.chunk.* 权限码未登记在
     * admin_permissions 表时会被直接放行，这里显式复用 apps/upload 的既有权限，
     * 避免分片接口绕过单请求上传通道的权限控制。
     * 不能用 abort(403)：框架兜底的 Throwable 渲染器会把未匹配的 HttpException
     * 统一转成 500，必须直接返回统一结构的响应（与 AttachmentController 同一套做法）。
     */
    protected function ensureCanUploadPackage(Request $request): ?\Illuminate\Http\JsonResponse
    {
        if ($request->user('admin')?->hasPermission('admin.apps.upload')) {
            return null;
        }

        return response()->json(ApiResponse::error(40301, '无应用上传权限'), 403);
    }

    public function install(Request $request, string $appId)
    {
        $result = $this->installerService->installFromMarket($appId, $this->parseParentMenuIds($request));

        return $this->cleanJsonResponse($result);
    }

    public function localInstall(Request $request, string $appId)
    {
        $result = $this->installerService->installFromLocal($appId, $this->parseParentMenuIds($request));

        return $this->cleanJsonResponse($result);
    }

    /**
     * 解析各终端顶级菜单挂载位置
     *
     * 优先读取 parent_menu_ids（键为 admin/user/home 终端类型），
     * 兼容旧版仅有的 parent_menu_id（视为 admin 终端）。
     *
     * @return array<string,int> 终端类型 => 父菜单 ID
     */
    protected function parseParentMenuIds(Request $request): array
    {
        $ids = [];

        $rawIds = $request->input('parent_menu_ids');
        if (is_array($rawIds)) {
            foreach (['admin', 'user', 'home'] as $terminal) {
                $value = $rawIds[$terminal] ?? null;
                if ($value !== null && $value !== '') {
                    $ids[$terminal] = (int) $value;
                }
            }
        }

        if (!array_key_exists('admin', $ids)) {
            $legacyId = $request->input('parent_menu_id');
            if ($legacyId !== null && $legacyId !== '') {
                $ids['admin'] = (int) $legacyId;
            }
        }

        return $ids;
    }

    /**
     * 检测应用清单中声明的菜单终端
     *
     * 读取本地 manifest.json，返回各终端是否存在菜单定义，
     * 供前端安装弹窗按需显示对应终端的菜单挂载位置选择器。
     */
    public function menuTerminals(string $appId)
    {
        $manifest = $this->readLocalManifest($appId);

        if ($manifest === null) {
            return response()->json(ApiResponse::error(50002, '应用缺少 manifest.json 文件'));
        }

        return response()->json(ApiResponse::success([
            'admin' => !empty($manifest['menus']),
            'user' => !empty($manifest['user_menus']),
            'home' => !empty($manifest['home_menus']),
        ]));
    }

    /**
     * 市场安装预检：下载应用包并检测菜单终端
     *
     * 市场应用的清单在包内，本地无 manifest 可读，需先下载应用包解析清单。
     * 下载的应用包保留在本地缓存目录，正式安装时直接复用，避免重复下载。
     */
    public function marketInstallPrepare(string $appId)
    {
        // 检查付费应用是否已购买（远程校验）
        $purchaseCheck = $this->checkMarketPurchase($appId);
        if ($purchaseCheck !== null) {
            return response()->json($purchaseCheck);
        }

        try {
            $zipPath = $this->marketService->downloadPackage($appId, 'latest');

            $validation = $this->installerService->validatePackage($zipPath);
            if ($validation['code'] !== 0) {
                return $this->cleanJsonResponse($validation);
            }

            $manifest = $validation['data']['manifest'];
        } catch (\Throwable $e) {
            return $this->cleanJsonResponse(ApiResponse::error(50013, $e->getMessage()));
        }

        return $this->cleanJsonResponse(ApiResponse::success([
            'admin' => !empty($manifest['menus']),
            'user' => !empty($manifest['user_menus']),
            'home' => !empty($manifest['home_menus']),
        ]));
    }

    /**
     * 市场应用包流式下载（2.1.164 安装进度可视化）
     *
     * 以 NDJSON 分行流式响应输出真实下载进度（progress 行携带 downloaded/total 字节），
     * 前端 fetch reader 逐行解析驱动进度条。响应头 X-Accel-Buffering: no 关闭 nginx
     * 反代缓冲（无需调整服务器配置）。10 分钟内的预下载缓存直接复用（cached 行跳过
     * 下载阶段）；下载完成的包落在标准缓存路径，正式安装复用避免二次下载。
     */
    public function marketInstallDownloadStream(string $appId)
    {
        // 检查付费应用是否已购买（远程校验）；失败返回普通 JSON，前端按错误响应解析
        $purchaseCheck = $this->checkMarketPurchase($appId);
        if ($purchaseCheck !== null) {
            return response()->json($purchaseCheck);
        }

        $cached = $this->getCachedMarketPackage($appId);
        if ($cached !== null) {
            return $this->downloadStreamResponse(function () use ($cached) {
                $this->sendStreamLine(['type' => 'cached', 'total' => (int) filesize($cached)]);
                $this->sendStreamLine(['type' => 'done', 'zip_path' => basename($cached)]);
            });
        }

        // 进度行节流：按百分比变化发送（最多约 100 行），避免小块高频输出
        $lastPercent = -1;

        return $this->downloadStreamResponse(function () use ($appId, &$lastPercent) {
            try {
                $zipPath = $this->marketService->downloadPackageStream($appId, 'latest', function (int $downloaded, int $total) use (&$lastPercent) {
                    if ($total <= 0) {
                        return; // 总大小未知时不逐块发送，前端以不确定进度条展示
                    }
                    $percent = (int) floor($downloaded / $total * 100);
                    if ($percent > $lastPercent || $downloaded >= $total) {
                        $lastPercent = $percent;
                        $this->sendStreamLine(['type' => 'progress', 'downloaded' => $downloaded, 'total' => $total]);
                    }
                });
                $this->sendStreamLine(['type' => 'done', 'zip_path' => basename($zipPath)]);
            } catch (\Throwable $e) {
                $this->sendStreamLine(['type' => 'error', 'message' => $e->getMessage()]);
            }
        });
    }

    /**
     * 市场应用包分步下载初始化（断点续传）：付费校验 → 探测远端元信息与本地断点。
     *
     * 返回 range=false（旧版市场端不支持 Range）时前端回退 download-stream 原通道。
     */
    public function marketInstallPrepareDownload(string $appId, Request $request)
    {
        $purchaseCheck = $this->checkMarketPurchase($appId);
        if ($purchaseCheck !== null) {
            return response()->json($purchaseCheck);
        }

        $version = $this->sanitizeMarketVersion((string) $request->input('version', 'latest'));

        return $this->cleanJsonResponse($this->marketService->preparePackageDownload($this->sanitizeMarketAppId($appId), $version));
    }

    /**
     * 市场应用包分步下载单片：Range 请求追加写盘，断点以服务端 .tmp 实际大小为准。
     */
    public function marketInstallDownloadChunk(string $appId, Request $request)
    {
        $version = $this->sanitizeMarketVersion((string) $request->input('version', 'latest'));
        $offset = (int) $request->input('offset', -1);
        $length = (int) $request->input('length', 0);
        $total = (int) $request->input('total', 0);
        if ($offset < 0 || $length <= 0 || $total <= 0 || $length > 8 * 1048576) {
            return $this->cleanJsonResponse(\App\Http\Responses\ApiResponse::error(50001, '分片参数无效'));
        }

        return $this->cleanJsonResponse($this->marketService->downloadPackageChunk($this->sanitizeMarketAppId($appId), $version, $offset, $length, $total));
    }

    /**
     * 市场应用包分步下载收尾：校验 ZIP 有效性并落位为正式缓存包。
     */
    public function marketInstallFinishDownload(string $appId, Request $request)
    {
        $version = $this->sanitizeMarketVersion((string) $request->input('version', 'latest'));

        return $this->cleanJsonResponse($this->marketService->finishPackageDownload($this->sanitizeMarketAppId($appId), $version));
    }

    /**
     * 分步下载参数净化：appId 挡路径分隔符（防目录穿越），version 按既有口径净化。
     */
    protected function sanitizeMarketAppId(string $appId): string
    {
        return preg_replace('/[^0-9A-Za-z._\-]/', '', $appId);
    }

    protected function sanitizeMarketVersion(string $version): string
    {
        return preg_replace('/[^0-9A-Za-z.\-]/', '', $version) ?: 'latest';
    }

    /**
     * 市场安装依赖预检（2.1.164）：真正安装前独立校验依赖
     *
     * 从 10 分钟内的预下载缓存包解析 manifest 并执行依赖检查，返回结构化清单
     * （missing_apps/disabled_apps），前端据此在「执行安装」阶段前弹出依赖引导。
     */
    public function marketInstallCheckDependencies(string $appId)
    {
        $purchaseCheck = $this->checkMarketPurchase($appId);
        if ($purchaseCheck !== null) {
            return response()->json($purchaseCheck);
        }

        $zipPath = $this->getCachedMarketPackage($appId);
        if ($zipPath === null) {
            // 10 分钟窗口已过但本地包可能仍完整有效（如安装依赖耗时较久后返回重试）：
            // ZIP 完整性校验通过则续期复用（touch 刷新 mtime，后续安装接口同样命中缓存），
            // 避免与 prepare 阶段「包完整即复用」的口径不一致而误报「应用包尚未下载」
            $zipPath = config('apps.package_path') . '/' . $this->sanitizeMarketAppId($appId) . '-latest.zip';
            if (! $this->marketService->hasValidCachedPackage($zipPath)) {
                return $this->cleanJsonResponse(ApiResponse::error(50013, '应用包尚未下载，请先执行下载阶段'));
            }
            touch($zipPath);
        }

        return $this->cleanJsonResponse($this->installerService->previewDependencies($appId, $zipPath));
    }

    /**
     * 本地应用安装依赖预检（2.1.164）：本地应用目录读取 manifest 并执行依赖检查
     */
    public function localCheckDependencies(string $appId)
    {
        return $this->cleanJsonResponse($this->installerService->previewDependencies($appId));
    }

    /**
     * NDJSON 流式响应封装：回调内逐行输出，X-Accel-Buffering: no 关闭反代缓冲
     */
    protected function downloadStreamResponse(\Closure $writer)
    {
        return response()->stream(function () use ($writer) {
            // 关闭全部输出缓冲层级，确保进度行即时送达前端
            while (ob_get_level() > 0) {
                @ob_end_flush();
            }
            $writer();
        }, 200, [
            'Content-Type' => 'application/x-ndjson',
            'Cache-Control' => 'no-store',
            'X-Accel-Buffering' => 'no',
        ]);
    }

    /**
     * 输出一行 NDJSON 并立即 flush
     */
    protected function sendStreamLine(array $payload): void
    {
        echo json_encode($payload, JSON_UNESCAPED_UNICODE) . "\n";
        if (ob_get_level() > 0) {
            @ob_flush();
        }
        flush();
    }

    /**
     * 校验付费应用是否已购买（远程校验）
     */
    protected function checkMarketPurchase(string $appId): ?array
    {        $appResult = $this->marketService->getAppDetail($appId);
        if (isset($appResult['data']) && (float) ($appResult['data']['price'] ?? 0) > 0) {
            $purchasedResult = $this->marketService->getPurchasedApps();
            $purchasedAppIds = collect($purchasedResult['data'] ?? [])->pluck('app_id')->map(fn ($v) => strtolower($v))->toArray();
            if (!in_array(strtolower($appId), $purchasedAppIds, true)) {
                return ApiResponse::error(50010, '该应用为付费应用，请先购买');
            }
        }

        return null;
    }

    /**
     * 读取本地应用目录的 manifest.json
     */
    protected function readLocalManifest(string $appId): ?array
    {
        $appPath = app_path('Apps') . '/' . app_id_to_class_name($appId);
        $manifestPath = $appPath . '/manifest.json';

        if (!is_file($manifestPath)) {
            return null;
        }

        $manifest = json_decode((string) file_get_contents($manifestPath), true);

        return is_array($manifest) ? $manifest : null;
    }

    public function uninstall(string $appId)
    {
        $result = $this->installerService->uninstall($appId);

        return $this->cleanJsonResponse($result);
    }

    public function delete(string $appId)
    {
        $result = $this->installerService->deleteAppFiles($appId);

        return $this->cleanJsonResponse($result);
    }

    public function icon(string $appId)
    {
        $appsPath = app_path('Apps');
        if (is_dir($appsPath)) {
            $dirs = scandir($appsPath);
            foreach ($dirs as $dir) {
                if ($dir === '.' || $dir === '..') {
                    continue;
                }

                $manifestPath = $appsPath . DIRECTORY_SEPARATOR . $dir . DIRECTORY_SEPARATOR . 'manifest.json';
                if (! file_exists($manifestPath)) {
                    continue;
                }

                $manifest = json_decode(file_get_contents($manifestPath), true);
                if (($manifest['id'] ?? '') === $appId) {
                    $appDir = $appsPath . DIRECTORY_SEPARATOR . $dir;

                    $svgPath = $appDir . DIRECTORY_SEPARATOR . 'icon.svg';
                    if (file_exists($svgPath)) {
                        return response()->file($svgPath, [
                            'Content-Type' => 'image/svg+xml',
                            'Cache-Control' => 'public, max-age=86400',
                        ]);
                    }

                    $pngPath = $appDir . DIRECTORY_SEPARATOR . 'icon.png';
                    if (file_exists($pngPath)) {
                        return response()->file($pngPath, [
                            'Content-Type' => 'image/png',
                            'Cache-Control' => 'public, max-age=86400',
                        ]);
                    }
                    break;
                }
            }
        }

        abort(404);
    }

    public function enable(string $appId)
    {
        $result = $this->managerService->enableApp($appId);

        return response()->json($result);
    }

    public function disable(string $appId)
    {
        $result = $this->managerService->disableApp($appId);

        return response()->json($result);
    }

    public function upgrade(string $appId, Request $request)
    {
        $targetVersion = (string) $request->query('version', '');
        $result = $this->installerService->upgrade($appId, $targetVersion);

        return $this->cleanJsonResponse($result);
    }

    public function export(string $appId)
    {
        $result = $this->installerService->export($appId);

        if (is_array($result)) {
            return response()->json($result);
        }

        $zipFilePath = $result;
        if (!file_exists($zipFilePath)) {
            return response()->json(\App\Http\Responses\ApiResponse::error(50001, '导出包生成失败'));
        }

        return response()->download($zipFilePath, basename($zipFilePath), [
            'Content-Type' => 'application/zip',
        ])->deleteFileAfterSend(true);
    }

    public function checkUpdates(Request $request)
    {
        $lazy = (bool) $request->query('lazy', false);
        $result = $this->managerService->checkUpdates($lazy);

        return response()->json($result);
    }

    public function getConfig(string $appId)
    {
        $result = $this->managerService->getAppConfig($appId);

        return response()->json($result);
    }

    public function saveConfig(Request $request, string $appId)
    {
        $result = $this->managerService->saveAppConfig($appId, $request->all());

        return response()->json($result);
    }

    public function marketApps(Request $request)
    {
        $result = $this->marketService->getApps($request->all());

        return response()->json($result);
    }

    public function marketAppDetail(string $appId)
    {
        $result = $this->marketService->getAppDetail($appId);

        return response()->json($result);
    }

    public function marketCategories()
    {
        $result = $this->marketService->getCategories();

        return response()->json($result);
    }

    /**
     * 市场首页聚合数据（随机推荐/官方精选/推荐位），代理远程市场 /api/market/home
     */
    public function marketHome(Request $request)
    {
        // refresh=1：跳过缓存重新拉取（前端「不可错过的应用」换一批）
        $result = $this->marketService->getHome($request->boolean('refresh'));

        return response()->json($result);
    }

    /**
     * 创建购买订单（系统级 API，远程调用 v5.cmspro.cn）
     *
     * 客户站点后台应用市场购买应用时调用，通过 AppMarketService 远程请求
     * v5.cmspro.cn 的 /api/market/purchase/create 接口创建支付订单。
     */
    public function marketPurchaseCreate(Request $request)
    {
        // 记录完整的请求参数
        $requestData = $request->all();
        Log::info('购买订单创建请求开始', [
            'request_data' => $requestData,
            'remote_addr' => $request->getClientIp(),
            'user_agent' => $request->userAgent(),
            'headers' => $request->headers->all()
        ]);

        try {
            $request->validate([
                'app_id' => 'required|string|max:64',
                'channel' => 'nullable|string|in:wechat,alipay,qqpay,unionpay',
                'pay_method' => 'nullable|string|in:native,h5,jsapi',
                'subject' => 'nullable|string|max:200',
                'amount' => 'nullable|numeric|min:0.01',
            ], [
                'app_id.required' => 'app_id参数不能为空',
                'app_id.max' => 'app_id参数长度不能超过64个字符',
                'channel.in' => 'channel参数值不合法，只允许：wechat,alipay,qqpay,unionpay',
                'pay_method.in' => 'pay_method参数值不合法，只允许：native,h5,jsapi',
                'amount.min' => 'amount参数值必须大于等于0.01',
            ]);
            
            Log::info('购买订单请求参数验证通过', ['validated_data' => $requestData]);

        } catch (\ValidationException $e) {
            Log::warning('购买订单请求参数验证失败', [
                'errors' => $e->validator->errors()->toArray(),
                'request_data' => $requestData,
                'validation_rules' => [
                    'app_id' => 'required|string|max:64',
                    'channel' => 'nullable|string|in:wechat,alipay,qqpay,unionpay',
                    'pay_method' => 'nullable|string|in:native,h5,jsapi',
                    'subject' => 'nullable|string|max:200',
                    'amount' => 'nullable|numeric|min:0.01'
                ]
            ]);
            
            return response()->json([
                'code' => 40201,
                'message' => '请求参数不合法：' . $e->validator->errors()->first(),
                'data' => null
            ], 200);
        }

        $adminId = auth('admin')->id();
        $appId = $request->input('app_id');
        
        Log::info('验证用户信息', [
            'admin_id' => $adminId,
            'app_id' => $appId
        ]);

        // 生成商户订单号（符合微信支付规范：<=32 字符，字母数字下划线）
        $outTradeNo = 'MKT' . dechex($adminId) . '_' . time() . '_' . mt_rand(1000, 9999);
        Log::info('生成商户订单号', [
            'admin_id' => $adminId,
            'out_trade_no' => $outTradeNo
        ]);

        $data = [
            'out_trade_no' => $outTradeNo,
            'app_id' => $appId,
            'channel' => $request->input('channel', 'wechat'),
            'pay_method' => $request->input('pay_method', 'native'),
            'subject' => $request->input('subject', '购买应用：' . $appId),
        ];

        if ($request->filled('amount')) {
            $data['amount'] = $request->input('amount');
            Log::info('应用金额参数', ['amount' => $data['amount']]);
        }
        
        Log::info('最终请求数据', [
            'data' => $data,
            'adminId' => $adminId,
            'outTradeNo' => $outTradeNo
        ]);

        $result = $this->marketService->createPurchase($data);
        
        Log::info('购买订单创建最终结果', [
            'result' => $result,
            'out_trade_no' => $outTradeNo,
            'adminId' => $adminId,
            'app_id' => $appId
        ]);

        // 补充 out_trade_no 给前端（用于轮询查询）
        if (isset($result['data']) && is_array($result['data'])) {
            $result['data']['out_trade_no'] = $outTradeNo;
            Log::info('补充订单号', ['out_trade_no' => $outTradeNo]);
        }

        return response()->json($result);
    }

    /**
     * 查询购买订单状态
     */
    public function marketPurchaseStatus(Request $request)
    {
        $request->validate([
            'out_trade_no' => 'required|string|max:64',
        ]);

        $result = $this->marketService->queryPurchase($request->input('out_trade_no'));

        return response()->json($result);
    }

    /**
     * 已购买应用列表
     */
    public function marketPurchaseList()
    {
        $result = $this->marketService->getPurchasedApps();

        return response()->json($result);
    }

    /**
     * 站点注册状态
     */
    public function marketSiteStatus()
    {
        $result = $this->marketService->getSiteStatus();

        return response()->json($result);
    }

    /**
     * 注册站点到 v5.cmspro.cn
     */
    public function marketSiteRegister()
    {
        $force = (bool) request()->input('force', false);
        $result = $this->marketService->registerSite($force);

        return response()->json($result);
    }

    /**
     * 站点身份验证（供 v5.cmspro.cn 反向调用）
     *
     * v5.cmspro.cn 注册/校验站点时，会通过 HTTP 请求客户站点的此接口，
     * 客户站点返回本地 CMSPRO_SITE_KEY，服务端据此验证域名所有权。
     */
    public function marketSiteVerifyIdentity()
    {
        $siteKey = (string) config('apps.site_key', '');

        return response()->json([
            'site_key' => $siteKey,
            'domain' => request()->getHost(),
        ]);
    }

    /**
     * 同步站点身份到服务端（域名变更后使用）
     */
    public function marketSiteSync()
    {
        $result = $this->marketService->syncSiteIdentity();

        return response()->json($result);
    }

    public function marketInstall(Request $request, string $appId)
    {
        // 检查付费应用是否已购买（远程校验）
        $purchaseCheck = $this->checkMarketPurchase($appId);
        if ($purchaseCheck !== null) {
            return response()->json($purchaseCheck);
        }

        try {
            // 优先复用预检接口已下载的应用包（10 分钟内有效），避免重复下载
            $zipPath = $this->getCachedMarketPackage($appId) ?? $this->marketService->downloadPackage($appId, 'latest');
            $result = $this->installerService->installFromZip($zipPath, $this->parseParentMenuIds($request));
        } catch (\Throwable $e) {
            $result = ApiResponse::error(50013, $e->getMessage());
        }

        return $this->cleanJsonResponse($result);
    }

    /**
     * 获取预检阶段缓存的本地应用包（10 分钟内有效）
     */
    protected function getCachedMarketPackage(string $appId): ?string
    {
        $zipPath = config('apps.package_path') . '/' . $appId . '-latest.zip';

        if (is_file($zipPath) && (time() - (int) filemtime($zipPath)) <= 600) {
            return $zipPath;
        }

        return null;
    }

    public function logs(Request $request)
    {
        $result = $this->managerService->getOperationLogs($request->all());

        return response()->json($result);
    }

    /**
     * 根据应用 ID 定位应用目录
     *
     * 遍历 app/Apps 下各目录的 manifest.json，匹配 id 后返回应用目录绝对路径。
     */
    protected function findAppDir(string $appId): ?string
    {
        $appsPath = app_path('Apps');
        if (! is_dir($appsPath)) {
            return null;
        }

        foreach (scandir($appsPath) as $dir) {
            if ($dir === '.' || $dir === '..') {
                continue;
            }

            $manifestPath = $appsPath . DIRECTORY_SEPARATOR . $dir . DIRECTORY_SEPARATOR . 'manifest.json';
            if (! file_exists($manifestPath)) {
                continue;
            }

            $manifest = json_decode((string) file_get_contents($manifestPath), true);
            if (($manifest['id'] ?? '') === $appId) {
                return $appsPath . DIRECTORY_SEPARATOR . $dir;
            }
        }

        return null;
    }

    /**
     * 获取应用 doc 目录下的文档列表（目录树）
     */
    public function appDocs(string $appId)
    {
        $appDir = $this->findAppDir($appId);
        if (! $appDir) {
            return response()->json(\App\Http\Responses\ApiResponse::error(50006, '应用不存在'));
        }

        $docDir = $appDir . DIRECTORY_SEPARATOR . 'doc';
        if (! is_dir($docDir)) {
            return response()->json(\App\Http\Responses\ApiResponse::success(['tree' => [], 'has_doc' => false]));
        }

        return response()->json(\App\Http\Responses\ApiResponse::success([
            'tree' => $this->scanDocTree($docDir),
            'has_doc' => true,
        ]));
    }

    /**
     * 递归扫描 doc 目录，返回目录树（仅 .md 文件）
     */
    protected function scanDocTree(string $dir): array
    {
        $items = [];

        foreach (scandir($dir) as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }

            $fullPath = $dir . DIRECTORY_SEPARATOR . $entry;

            if (is_dir($fullPath)) {
                $children = $this->scanDocTree($fullPath);
                if (! empty($children)) {
                    $items[] = [
                        'type' => 'directory',
                        'name' => $entry,
                        'children' => $children,
                    ];
                }
            } elseif (is_file($fullPath) && strtolower(pathinfo($entry, PATHINFO_EXTENSION)) === 'md') {
                $items[] = [
                    'type' => 'file',
                    'name' => $entry,
                    'path' => $this->relativeDocPath($dir, $fullPath),
                ];
            }
        }

        // 目录在前、文件在后，文件按名称排序
        usort($items, function ($a, $b) {
            if ($a['type'] !== $b['type']) {
                return $a['type'] === 'directory' ? -1 : 1;
            }
            return strcmp($a['name'], $b['name']);
        });

        return $items;
    }

    /**
     * 计算文件相对 doc 目录的路径（使用 / 分隔）
     */
    protected function relativeDocPath(string $docDir, string $fullPath): string
    {
        return str_replace('\\', '/', ltrim(substr($fullPath, strlen($docDir)), '/\\'));
    }

    /**
     * 读取应用 doc 目录下指定文档内容
     */
    public function appDocContent(string $appId, Request $request)
    {
        $appDir = $this->findAppDir($appId);
        if (! $appDir) {
            return response()->json(\App\Http\Responses\ApiResponse::error(50006, '应用不存在'));
        }

        $path = (string) $request->input('path', '');
        $docDir = $appDir . DIRECTORY_SEPARATOR . 'doc';

        // 安全检查：禁止路径穿越，仅允许 .md 文件
        if ($path === '' || str_contains($path, '..') || str_starts_with($path, '/') || str_contains($path, '\\')) {
            return response()->json(\App\Http\Responses\ApiResponse::error(40001, '文档路径不合法'));
        }
        if (strtolower(pathinfo($path, PATHINFO_EXTENSION)) !== 'md') {
            return response()->json(\App\Http\Responses\ApiResponse::error(40001, '仅支持 .md 文档'));
        }

        $fullPath = $docDir . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $path);
        if (! is_file($fullPath)) {
            return response()->json(\App\Http\Responses\ApiResponse::error(50006, '文档不存在'));
        }

        $content = (string) file_get_contents($fullPath);

        return response()->json(\App\Http\Responses\ApiResponse::success([
            'path' => $path,
            'name' => basename($path),
            'content' => $content,
        ]));
    }

    /**
     * 下载应用 doc 目录下指定文档（返回原始 MD 文件）
     */
    public function appDocDownload(string $appId, Request $request)
    {
        $appDir = $this->findAppDir($appId);
        if (! $appDir) {
            return response()->json(\App\Http\Responses\ApiResponse::error(50006, '应用不存在'));
        }

        $path = (string) $request->input('path', '');
        $docDir = $appDir . DIRECTORY_SEPARATOR . 'doc';

        if ($path === '' || str_contains($path, '..') || str_starts_with($path, '/') || str_contains($path, '\\')) {
            return response()->json(\App\Http\Responses\ApiResponse::error(40001, '文档路径不合法'));
        }
        if (strtolower(pathinfo($path, PATHINFO_EXTENSION)) !== 'md') {
            return response()->json(\App\Http\Responses\ApiResponse::error(40001, '仅支持 .md 文档'));
        }

        $fullPath = $docDir . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $path);
        if (! is_file($fullPath)) {
            return response()->json(\App\Http\Responses\ApiResponse::error(50006, '文档不存在'));
        }

        return response()->download($fullPath, basename($path), [
            'Content-Type' => 'text/markdown; charset=utf-8',
        ]);
    }

    public function backupList(string $appId)
    {
        $result = $this->backupService->getBackupList($appId);

        return response()->json($result);
    }

    public function backupCreate(string $appId, Request $request)
    {
        $volumeSize = (int) $request->input('volume_size', 2);
        $volumeSize = max(1, min(100, $volumeSize));
        $result = $this->backupService->createBackup($appId, $volumeSize);

        return response()->json($result);
    }

    /**
     * 备份 - 第一步：准备
     */
    public function backupPrepare(string $appId, Request $request): \Illuminate\Http\JsonResponse
    {
        $volumeSize = (int) $request->input('volume_size', 2);
        $volumeSize = max(1, min(100, $volumeSize));
        $backupType = (string) $request->input('backup_type', 'full');
        if (! in_array($backupType, ['full', 'data', 'app'], true)) {
            $backupType = 'full';
        }

        $result = $this->backupService->prepareBackup($appId, $volumeSize, $backupType);

        return response()->json($result);
    }

    /**
     * 备份 - 第二步：备份单表（支持分页）
     */
    public function backupTable(string $appId, Request $request): \Illuminate\Http\JsonResponse
    {
        $sessionId = $request->input('session_id');
        $table = $request->input('table');
        $volumeSize = (int) $request->input('volume_size', 2);
        $volumeSize = max(1, min(100, $volumeSize));
        $lastIdInput = $request->input('last_id');

        if (empty($sessionId) || empty($table)) {
            return response()->json(\App\Http\Responses\ApiResponse::error(40001, 'session_id 和 table 不能为空'));
        }

        // last_id 为空字符串或 null 时表示第一页
        $lastId = null;
        if ($lastIdInput !== null && $lastIdInput !== '' && $lastIdInput !== 'null') {
            $lastId = (int) $lastIdInput;
        }

        $result = $this->backupService->backupTable($appId, $sessionId, $table, $volumeSize, $lastId);

        return response()->json($result);
    }

    /**
     * 备份 - 第三步：完成
     */
    public function backupFinish(string $appId, Request $request): \Illuminate\Http\JsonResponse
    {
        $sessionId = $request->input('session_id');
        if (empty($sessionId)) {
            return response()->json(\App\Http\Responses\ApiResponse::error(40001, 'session_id 不能为空'));
        }

        $result = $this->backupService->finishBackup($appId, $sessionId);

        return response()->json($result);
    }

    public function backupRestore(int $backupId)
    {
        $result = $this->backupService->restoreBackup($backupId);

        return response()->json($result);
    }

    public function backupDelete(int $backupId)
    {
        $result = $this->backupService->deleteBackup($backupId);

        return response()->json($result);
    }

    public function backupDownload(int $backupId)
    {
        $filePath = $this->backupService->getBackupFilePath($backupId);
        if (! $filePath) {
            return response()->json(\App\Http\Responses\ApiResponse::error(50023, '备份文件不存在或已失效'));
        }

        $fileName = basename($filePath);

        return response()->download($filePath, $fileName, [
            'Content-Type' => 'application/zip',
        ]);
    }

    public function backupImport(Request $request, string $appId)
    {
        $request->validate([
            'package' => 'required|file|max:512000',
        ]);

        $file = $request->file('package');
        if (strtolower($file->getClientOriginalExtension()) !== 'zip') {
            return response()->json(\App\Http\Responses\ApiResponse::error(40001, '仅支持 .zip 格式的备份包'));
        }

        $result = $this->backupService->importBackup($appId, $file);

        return response()->json($result);
    }

    /**
     * 列出服务器本地备份目录中的文件
     */
    public function backupLocalFiles(string $appId)
    {
        $result = $this->backupService->listLocalBackupFiles($appId);

        return response()->json($result);
    }

    /**
     * 上传统份文件到服务器（仅保存，不恢复）
     */
    public function backupUploadFile(Request $request, string $appId)
    {
        $request->validate([
            'package' => 'required|file|max:512000',
        ]);

        $file = $request->file('package');
        if (strtolower($file->getClientOriginalExtension()) !== 'zip') {
            return response()->json(\App\Http\Responses\ApiResponse::error(40001, '仅支持 .zip 格式的备份包'));
        }

        $result = $this->backupService->uploadBackupFile($appId, $file);

        return response()->json($result);
    }

    /**
     * 从服务器本地备份文件恢复应用
     */
    public function backupImportLocal(Request $request, string $appId)
    {
        $request->validate([
            'file_name' => 'required|string|max:255',
        ]);

        $fileName = $request->input('file_name');
        $result = $this->backupService->importLocalBackup($appId, $fileName);

        return response()->json($result);
    }

    /**
     * 分步恢复 - 第一步：准备
     */
    public function restorePrepare(Request $request, string $appId)
    {
        $backupId = $request->input('backup_id') ? (int) $request->input('backup_id') : null;
        $localFileName = $request->input('local_file_name');

        $result = $this->backupService->prepareRestore($appId, $backupId, $localFileName);

        return response()->json($result);
    }

    /**
     * 分步恢复 - 第二步：恢复单表
     */
    public function restoreTableStep(Request $request, string $appId)
    {
        $sessionId = $request->input('session_id');
        $table = $request->input('table');
        $offset = (int) ($request->input('offset', 0));

        if (empty($sessionId) || empty($table)) {
            return response()->json(\App\Http\Responses\ApiResponse::error(40001, 'session_id 和 table 不能为空'));
        }

        $result = $this->backupService->restoreTableStep($appId, $sessionId, $table, $offset);

        return response()->json($result);
    }

    /**
     * 分步恢复 - 第三步：完成
     */
    public function restoreFinish(Request $request, string $appId)
    {
        $sessionId = $request->input('session_id');
        if (empty($sessionId)) {
            return response()->json(\App\Http\Responses\ApiResponse::error(40001, 'session_id 不能为空'));
        }

        $result = $this->backupService->finishRestore($appId, $sessionId);

        return response()->json($result);
    }
}
