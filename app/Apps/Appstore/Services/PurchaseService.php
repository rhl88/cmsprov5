<?php

namespace App\Apps\Appstore\Services;

use App\Apps\Appstore\Models\MarketApp;
use App\Apps\Appstore\Models\MarketPurchase;
use App\Http\Responses\ApiResponse;
use Illuminate\Support\Facades\Log;

class PurchaseService
{
    protected SiteService $siteService;

    public function __construct(SiteService $siteService)
    {
        $this->siteService = $siteService;
    }

    /**
     * 检查管理员是否已购买某应用
     */
    public function isPurchased(int $adminId, string $appId): bool
    {
        return MarketPurchase::where('admin_id', $adminId)
            ->where('app_id', $appId)
            ->where('status', 1)
            ->exists();
    }

    /**
     * 创建购买订单（通过市场服务端统一下单）
     */
    public function createPurchase(int $adminId, string $appId, string $channel, string $payMethod = 'native'): array
    {
        $app = MarketApp::where('app_id', $appId)->where('status', 1)->first();
        if (!$app) {
            return ApiResponse::error(50006, '应用不存在或已下架');
        }

        $price = (float) ($app->price ?? 0);
        if ($price <= 0) {
            return ApiResponse::error(50007, '该应用为免费应用，无需购买');
        }

        if ($this->isPurchased($adminId, $appId)) {
            return ApiResponse::error(50007, '您已购买该应用，可直接安装');
        }

        // 检查是否有未完成的本地记录（待支付或已关闭）
        $existingPurchase = MarketPurchase::where('admin_id', $adminId)
            ->where('app_id', $appId)
            ->whereIn('status', [0, 2])
            ->orderBy('id', 'desc')
            ->first();

        if ($existingPurchase) {
            // 待支付订单：查询服务端状态，复用或重新获取支付信息
            if ($existingPurchase->status === 0 && !empty($existingPurchase->out_trade_no)) {
                $serverResult = $this->siteService->queryPurchaseOnServer($existingPurchase->out_trade_no);

                if ($serverResult['success']) {
                    $serverData = $serverResult['data'];
                    // 服务端返回了有效的支付信息（待支付状态）
                    if (!empty($serverData['qr_code']) || !empty($serverData['pay_url'])) {
                        return ApiResponse::success([
                            'purchase_id' => $existingPurchase->id,
                            'out_trade_no' => $existingPurchase->out_trade_no,
                            'order_no' => $serverData['order_no'] ?? $existingPurchase->pay_order_no,
                            'price' => $existingPurchase->price,
                            'pay_url' => $serverData['pay_url'] ?? null,
                            'qr_code' => $serverData['qr_code'] ?? null,
                            'message' => $serverData['message'] ?? '存在待支付订单',
                        ]);
                    }
                    // 服务端订单已关闭/不存在，标记本地记录为关闭，走后续重新创建流程
                    $existingPurchase->update(['status' => 2]);
                }
            }

            // 已关闭或服务端无效：复用本地记录，重新向服务端下单
            $siteKey = env('CMSPRO_SITE_KEY', 'local');
            $siteKeyShort = substr(md5($siteKey), 0, 8);
            $outTradeNo = 'MKT_' . $siteKeyShort . '_' . $appId . '_' . time() . mt_rand(100, 999);

            $existingPurchase->update([
                'app_version' => $app->latest_version,
                'price' => $price,
                'out_trade_no' => $outTradeNo,
                'pay_order_no' => null,
                'status' => 0,
            ]);

            $serverResult = $this->siteService->createPurchaseOnServer([
                'out_trade_no' => $outTradeNo,
                'app_id' => $appId,
                'channel' => $channel,
                'pay_method' => $payMethod,
                'subject' => '购买应用：' . $app->name,
                'amount' => $price,
            ]);

            if (!$serverResult['success']) {
                $existingPurchase->update(['status' => 2]);
                return ApiResponse::error(50008, $serverResult['message'] ?? '创建支付订单失败');
            }

            $serverData = $serverResult['data'];
            $existingPurchase->update(['pay_order_no' => $serverData['order_no'] ?? null]);

            return ApiResponse::success([
                'purchase_id' => $existingPurchase->id,
                'out_trade_no' => $outTradeNo,
                'order_no' => $serverData['order_no'] ?? null,
                'price' => $price,
                'pay_url' => $serverData['pay_url'] ?? null,
                'qr_code' => $serverData['qr_code'] ?? null,
            ]);
        }

        // 全新购买：生成商户订单号
        $siteKey = env('CMSPRO_SITE_KEY', 'local');
        $siteKeyShort = substr(md5($siteKey), 0, 8);
        $outTradeNo = 'MKT_' . $siteKeyShort . '_' . $appId . '_' . time() . mt_rand(100, 999);

        // 先创建本地购买记录（用于追踪）
        $purchase = MarketPurchase::create([
            'admin_id' => $adminId,
            'app_id' => $appId,
            'app_version' => $app->latest_version,
            'price' => $price,
            'out_trade_no' => $outTradeNo,
            'status' => 0,
        ]);

        // 调用服务端创建支付订单
        $serverResult = $this->siteService->createPurchaseOnServer([
            'out_trade_no' => $outTradeNo,
            'app_id' => $appId,
            'channel' => $channel,
            'pay_method' => $payMethod,
            'subject' => '购买应用：' . $app->name,
            'amount' => $price,
        ]);

        if (!$serverResult['success']) {
            $purchase->update(['status' => 2]);
            Log::error('服务端创建购买订单失败', [
                'out_trade_no' => $outTradeNo,
                'app_id' => $appId,
                'error' => $serverResult['message'],
            ]);
            return ApiResponse::error(50008, $serverResult['message'] ?? '创建支付订单失败');
        }

        $serverData = $serverResult['data'];
        $purchase->update(['pay_order_no' => $serverData['order_no'] ?? null]);

        return ApiResponse::success([
            'purchase_id' => $purchase->id,
            'out_trade_no' => $outTradeNo,
            'order_no' => $serverData['order_no'] ?? null,
            'price' => $price,
            'pay_url' => $serverData['pay_url'] ?? null,
            'qr_code' => $serverData['qr_code'] ?? null,
        ]);
    }

    /**
     * 查询购买状态
     */
    public function getPurchaseStatus(int $adminId, string $appId): array
    {
        $purchase = MarketPurchase::where('admin_id', $adminId)
            ->where('app_id', $appId)
            ->orderBy('id', 'desc')
            ->first();

        if (!$purchase) {
            return ApiResponse::success(['purchased' => false, 'status' => null]);
        }

        // 本地未支付时，查询服务端最新状态
        if ($purchase->status === 0 && !empty($purchase->out_trade_no)) {
            $serverResult = $this->siteService->queryPurchaseOnServer($purchase->out_trade_no);

            if ($serverResult['success'] && ($serverData = $serverResult['data'])) {
                // 服务端已支付，同步本地状态
                if (($serverData['status'] ?? 0) === 1) {
                    $purchase->update([
                        'status' => 1,
                        'paid_at' => $serverData['paid_at'] ?? now(),
                    ]);
                }
            }
        }

        return ApiResponse::success([
            'purchased' => $purchase->status === 1,
            'status' => $purchase->status,
            'price' => $purchase->price,
            'paid_at' => $purchase->paid_at,
        ]);
    }

    /**
     * 获取管理员已购买应用列表
     */
    public function getPurchasedApps(int $adminId): array
    {
        $purchases = MarketPurchase::with('app')
            ->where('admin_id', $adminId)
            ->where('status', 1)
            ->orderBy('paid_at', 'desc')
            ->get();

        return ApiResponse::success($purchases);
    }

    /**
     * 获取已购买的 app_id 列表
     */
    public function getPurchasedAppIds(int $adminId): array
    {
        return MarketPurchase::where('admin_id', $adminId)
            ->where('status', 1)
            ->pluck('app_id')
            ->toArray();
    }

    /**
     * 从市场服务端同步购买记录
     */
    public function syncFromServer(string $siteKey, int $adminId): array
    {
        $result = $this->siteService->fetchPurchasedApps($siteKey);

        if (!$result['success']) {
            return ApiResponse::error(50009, $result['message'] ?? '同步购买记录失败');
        }

        $synced = 0;
        foreach ($result['apps'] as $appData) {
            $exists = MarketPurchase::where('admin_id', $adminId)
                ->where('app_id', $appData['app_id'])
                ->where('status', 1)
                ->exists();

            if (!$exists) {
                MarketPurchase::create([
                    'admin_id' => $adminId,
                    'app_id' => $appData['app_id'],
                    'app_version' => $appData['app_version'] ?? null,
                    'price' => $appData['price'] ?? 0,
                    'out_trade_no' => $appData['out_trade_no'] ?? 'SYNC_' . $appData['app_id'] . '_' . time(),
                    'status' => 1,
                    'paid_at' => $appData['paid_at'] ?? now(),
                ]);
                $synced++;
            }
        }

        return ApiResponse::success(['synced' => $synced], "同步完成，新增 {$synced} 条记录");
    }
}
