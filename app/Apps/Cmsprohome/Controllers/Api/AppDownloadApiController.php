<?php

namespace App\Apps\Cmsprohome\Controllers\Api;

use App\Apps\Appstore\Models\MarketApp;
use App\Apps\Appstore\Models\MarketAppVersion;
use App\Apps\Appstore\Models\MarketPurchase;
use App\Apps\Appstore\Services\PurchaseService;
use App\Apps\Appstore\Services\SiteService;
use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;

class AppDownloadApiController extends Controller
{
    protected PurchaseService $purchaseService;

    public function __construct(PurchaseService $purchaseService)
    {
        $this->purchaseService = $purchaseService;
    }

    /**
     * 下载应用（免费应用直接下载，付费应用需检查购买状态）
     * 免费应用下载时自动记录用户获取记录
     */
    public function download(Request $request, $appId)
    {
        $user = auth('web')->user();
        if (!$user) {
            return response()->json(ApiResponse::error(401, '请先登录'));
        }

        $app = MarketApp::where('app_id', $appId)->where('status', 1)->first();
        if (!$app) {
            return response()->json(ApiResponse::error(50006, '应用不存在或已下架'));
        }

        $price = (float) ($app->price ?? 0);
        $isFree = $price <= 0;

        // 付费应用：检查是否已购买
        if (!$isFree) {
            $purchased = MarketPurchase::where('user_id', $user->id)
                ->where('app_id', $appId)
                ->where('status', 1)
                ->exists();

            if (!$purchased) {
                return response()->json(ApiResponse::error(50010, '该应用为付费应用，请先购买'));
            }
        } else {
            // 免费应用：检查是否已有获取记录，没有则记录
            $hasRecord = MarketPurchase::where('user_id', $user->id)
                ->where('app_id', $appId)
                ->where('status', 1)
                ->exists();

            if (!$hasRecord) {
                MarketPurchase::create([
                    'admin_id' => 0,
                    'user_id' => $user->id,
                    'app_id' => $appId,
                    'app_version' => $app->latest_version,
                    'price' => 0,
                    'out_trade_no' => 'FREE_' . $appId . '_' . time() . mt_rand(100, 999),
                    'status' => 1,
                ]);
            }
        }

        // 获取版本
        $version = $request->input('version');
        if (empty($version)) {
            $version = $app->latest_version;
        }

        $query = MarketAppVersion::where('app_id', $appId);
        if ($version && strtolower($version) !== 'latest') {
            $query->where('version', $version);
        }

        $versionRecord = $query->where('status', 1)
            ->orderBy('create_time', 'desc')
            ->first();

        if (!$versionRecord) {
            return response()->json(ApiResponse::error(50006, '版本不存在'));
        }

        // 递增下载量
        $app->increment('downloads');

        // 优先下载预打包文件
        if ($versionRecord->package_path && File::exists($versionRecord->package_path)) {
            return response()->download(
                $versionRecord->package_path,
                "{$appId}-{$version}.zip",
                ['Content-Type' => 'application/zip']
            );
        }

        // 实时打包应用目录
        $appPath = config('apps.path') . '/' . app_id_to_class_name($appId);
        if (!File::isDirectory($appPath)) {
            return response()->json(ApiResponse::error(50001, '应用包不存在'));
        }

        $packagePath = storage_path('app_packages');
        if (!File::isDirectory($packagePath)) {
            File::makeDirectory($packagePath, 0755, true);
        }

        $zipFileName = "{$appId}-{$version}.zip";
        $zipFilePath = "{$packagePath}/{$zipFileName}";

        $zip = new \ZipArchive;
        if ($zip->open($zipFilePath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            return response()->json(ApiResponse::error(50001, '无法创建应用包'));
        }

        $files = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($appPath, \RecursiveDirectoryIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::LEAVES_ONLY
        );

        $appPathReal = realpath($appPath);
        $addedDirs = [];
        foreach ($files as $file) {
            if (!$file->isFile()) {
                continue;
            }
            $filePath = $file->getRealPath();
            $relativePath = substr($filePath, strlen($appPathReal) + 1);
            $relativePath = str_replace('\\', '/', $relativePath);

            $dirPath = dirname($relativePath);
            while ($dirPath !== '.' && $dirPath !== '') {
                if (!isset($addedDirs[$dirPath])) {
                    $zip->addEmptyDir($dirPath);
                    $addedDirs[$dirPath] = true;
                }
                $dirPath = dirname($dirPath);
            }

            $zip->addFile($filePath, $relativePath);
        }

        $zip->close();

        return response()->download($zipFilePath, $zipFileName, [
            'Content-Type' => 'application/zip',
        ])->deleteFileAfterSend(true);
    }

    /**
     * 创建付费应用购买订单
     */
    public function createPurchase(Request $request): JsonResponse
    {
        $request->validate([
            'app_id' => 'required|string|max:64',
            'channel' => 'required|string|in:wechat,alipay,qqpay,unionpay',
        ]);

        $user = auth('web')->user();
        if (!$user) {
            return response()->json(ApiResponse::error(401, '请先登录'));
        }

        $appId = $request->input('app_id');
        $channel = $request->input('channel');

        $app = MarketApp::where('app_id', $appId)->where('status', 1)->first();
        if (!$app) {
            return response()->json(ApiResponse::error(50006, '应用不存在或已下架'));
        }

        $price = (float) ($app->price ?? 0);
        if ($price <= 0) {
            return response()->json(ApiResponse::error(50007, '该应用为免费应用，无需购买'));
        }

        // 检查是否已购买
        $purchased = MarketPurchase::where('user_id', $user->id)
            ->where('app_id', $appId)
            ->where('status', 1)
            ->exists();

        if ($purchased) {
            return response()->json(ApiResponse::error(50007, '您已购买该应用，可直接下载'));
        }

        // 检查是否有未完成的本地记录
        $existingPurchase = MarketPurchase::where('user_id', $user->id)
            ->where('app_id', $appId)
            ->whereIn('status', [0, 2])
            ->orderBy('id', 'desc')
            ->first();

        $siteKey = env('CMSPRO_SITE_KEY', 'local');
        $siteKeyShort = substr(md5($siteKey), 0, 8);
        $outTradeNo = 'MKT_' . $siteKeyShort . '_' . $appId . '_' . time() . mt_rand(100, 999);

        $siteService = new SiteService();

        if ($existingPurchase) {
            // 待支付订单：查询服务端状态
            if ($existingPurchase->status === 0 && !empty($existingPurchase->out_trade_no)) {
                $serverResult = $siteService->queryPurchaseOnServer($existingPurchase->out_trade_no);

                if ($serverResult['success']) {
                    $serverData = $serverResult['data'];
                    if (!empty($serverData['qr_code']) || !empty($serverData['pay_url'])) {
                        return response()->json(ApiResponse::success([
                            'purchase_id' => $existingPurchase->id,
                            'out_trade_no' => $existingPurchase->out_trade_no,
                            'order_no' => $serverData['order_no'] ?? $existingPurchase->pay_order_no,
                            'price' => $existingPurchase->price,
                            'pay_url' => $serverData['pay_url'] ?? null,
                            'qr_code' => $serverData['qr_code'] ?? null,
                            'message' => $serverData['message'] ?? '存在待支付订单',
                        ]));
                    }
                    $existingPurchase->update(['status' => 2]);
                }
            }

            // 复用本地记录，重新向服务端下单
            $existingPurchase->update([
                'app_version' => $app->latest_version,
                'price' => $price,
                'out_trade_no' => $outTradeNo,
                'pay_order_no' => null,
                'status' => 0,
            ]);

            $serverResult = $siteService->createPurchaseOnServer([
                'out_trade_no' => $outTradeNo,
                'app_id' => $appId,
                'channel' => $channel,
                'pay_method' => 'native',
                'subject' => '购买应用：' . $app->name,
                'amount' => $price,
            ]);

            if (!$serverResult['success']) {
                $existingPurchase->update(['status' => 2]);
                return response()->json(ApiResponse::error(50008, $serverResult['message'] ?? '创建支付订单失败'));
            }

            $serverData = $serverResult['data'];
            $existingPurchase->update(['pay_order_no' => $serverData['order_no'] ?? null]);

            return response()->json(ApiResponse::success([
                'purchase_id' => $existingPurchase->id,
                'out_trade_no' => $outTradeNo,
                'order_no' => $serverData['order_no'] ?? null,
                'price' => $price,
                'pay_url' => $serverData['pay_url'] ?? null,
                'qr_code' => $serverData['qr_code'] ?? null,
            ]));
        }

        // 全新购买
        $purchase = MarketPurchase::create([
            'admin_id' => 0,
            'user_id' => $user->id,
            'app_id' => $appId,
            'app_version' => $app->latest_version,
            'price' => $price,
            'out_trade_no' => $outTradeNo,
            'status' => 0,
        ]);

        $serverResult = $siteService->createPurchaseOnServer([
            'out_trade_no' => $outTradeNo,
            'app_id' => $appId,
            'channel' => $channel,
            'pay_method' => 'native',
            'subject' => '购买应用：' . $app->name,
            'amount' => $price,
        ]);

        if (!$serverResult['success']) {
            $purchase->update(['status' => 2]);
            return response()->json(ApiResponse::error(50008, $serverResult['message'] ?? '创建支付订单失败'));
        }

        $serverData = $serverResult['data'];
        $purchase->update(['pay_order_no' => $serverData['order_no'] ?? null]);

        return response()->json(ApiResponse::success([
            'purchase_id' => $purchase->id,
            'out_trade_no' => $outTradeNo,
            'order_no' => $serverData['order_no'] ?? null,
            'price' => $price,
            'pay_url' => $serverData['pay_url'] ?? null,
            'qr_code' => $serverData['qr_code'] ?? null,
        ]));
    }

    /**
     * 查询购买状态
     */
    public function purchaseStatus(Request $request): JsonResponse
    {
        $request->validate([
            'app_id' => 'required|string|max:64',
        ]);

        $user = auth('web')->user();
        if (!$user) {
            return response()->json(ApiResponse::error(401, '请先登录'));
        }

        $appId = $request->input('app_id');

        $purchase = MarketPurchase::where('user_id', $user->id)
            ->where('app_id', $appId)
            ->orderBy('id', 'desc')
            ->first();

        if (!$purchase) {
            return response()->json(ApiResponse::success(['purchased' => false, 'status' => null]));
        }

        // 本地未支付时，查询服务端最新状态
        if ($purchase->status === 0 && !empty($purchase->out_trade_no)) {
            $siteService = new SiteService();
            $serverResult = $siteService->queryPurchaseOnServer($purchase->out_trade_no);

            if ($serverResult['success'] && ($serverData = $serverResult['data'])) {
                if (($serverData['status'] ?? 0) === 1) {
                    $purchase->update([
                        'status' => 1,
                        'paid_at' => $serverData['paid_at'] ?? now(),
                    ]);
                }
            }
        }

        return response()->json(ApiResponse::success([
            'purchased' => $purchase->status === 1,
            'status' => $purchase->status,
            'price' => $purchase->price,
            'paid_at' => $purchase->paid_at,
        ]));
    }

    /**
     * 检查登录状态和应用购买信息
     */
    public function checkDownload(Request $request): JsonResponse
    {
        $user = auth('web')->user();
        $appId = $request->input('app_id');

        if (!$user) {
            return response()->json(ApiResponse::success([
                'logged_in' => false,
                'is_free' => null,
                'purchased' => false,
            ]));
        }

        $app = MarketApp::where('app_id', $appId)->where('status', 1)->first();
        if (!$app) {
            return response()->json(ApiResponse::error(50006, '应用不存在'));
        }

        $price = (float) ($app->price ?? 0);
        $isFree = $price <= 0;

        $purchased = false;
        if (!$isFree) {
            $purchased = MarketPurchase::where('user_id', $user->id)
                ->where('app_id', $appId)
                ->where('status', 1)
                ->exists();
        }

        return response()->json(ApiResponse::success([
            'logged_in' => true,
            'is_free' => $isFree,
            'purchased' => $purchased,
            'price' => $app->price,
            'app_name' => $app->name,
        ]));
    }

    /**
     * 获取当前登录用户的已获取应用列表（下载过或购买过，去重）
     */
    public function myApps(Request $request): JsonResponse
    {
        $user = auth('web')->user();
        if (!$user) {
            return response()->json(ApiResponse::error(401, '请先登录'));
        }

        // 查询用户所有已获取的应用记录（status=1），按 app_id 去重
        $purchases = MarketPurchase::where('user_id', $user->id)
            ->where('status', 1)
            ->orderBy('create_time', 'desc')
            ->get()
            ->groupBy('app_id')
            ->map(function ($records) {
                // 取最新的一条记录
                $latest = $records->first();
                return [
                    'app_id' => $latest->app_id,
                    'app_version' => $latest->app_version,
                    'price' => $latest->price,
                    'type' => $latest->price > 0 ? 'purchase' : 'download',
                    'create_time' => $latest->create_time,
                ];
            })
            ->values();

        // 关联应用详情
        $appIds = $purchases->pluck('app_id')->toArray();
        $apps = MarketApp::where('status', 1)
            ->where('review_status', 'approved')
            ->whereIn('app_id', $appIds)
            ->with('category')
            ->get()
            ->keyBy('app_id');

        $items = $purchases->map(function ($record) use ($apps) {
            $app = $apps->get($record['app_id']);
            if (!$app) {
                return null;
            }
            return [
                'app_id' => $app->app_id,
                'name' => $app->name,
                'description' => $app->description,
                'icon' => $app->icon,
                'latest_version' => $app->latest_version,
                'price' => $app->price,
                'downloads' => $app->downloads,
                'rating' => $app->rating,
                'category' => $app->category ? [
                    'name' => $app->category->name,
                ] : null,
                'type' => $record['type'],
                'acquired_time' => $record['create_time'],
            ];
        })->filter()->values();

        return response()->json(ApiResponse::success([
            'items' => $items,
            'total' => $items->count(),
        ]));
    }
}
