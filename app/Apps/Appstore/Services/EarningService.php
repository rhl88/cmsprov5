<?php

namespace App\Apps\Appstore\Services;

use App\Apps\Appstore\Models\MarketApp;
use App\Apps\Appstore\Models\MarketDeveloper;
use App\Apps\Appstore\Models\MarketEarning;
use App\Apps\Appstore\Models\MarketPurchase;
use App\Models\ConfigItem;
use Illuminate\Support\Facades\DB;

class EarningService
{
    /**
     * 获取全局默认平台分成比例
     */
    public function getDefaultPlatformRate(): string
    {
        $item = ConfigItem::where('code', 'app_appstore_default_platform_rate')->first();

        return $item ? $item->value : '30.00';
    }

    /**
     * 获取应用的分成比例（应用级优先，否则全局默认）
     */
    public function getAppPlatformRate(string $appId): string
    {
        $app = MarketApp::where('app_id', $appId)->first();

        if ($app && $app->platform_rate !== null) {
            return (string) $app->platform_rate;
        }

        return $this->getDefaultPlatformRate();
    }

    /**
     * 创建收入明细并更新开发者余额
     */
    public function createEarning(MarketPurchase $purchase): MarketEarning
    {
        $app = MarketApp::where('app_id', $purchase->app_id)->first();

        if (!$app || !$app->developer_id) {
            throw new \RuntimeException('应用不存在或未关联开发者');
        }

        $platformRate = $this->getAppPlatformRate($purchase->app_id);
        $totalAmount = (string) $purchase->price;
        $platformFee = bcmul($totalAmount, bcdiv($platformRate, '100', 4), 2);
        $developerIncome = bcsub($totalAmount, $platformFee, 2);

        return DB::transaction(function () use ($purchase, $app, $platformRate, $totalAmount, $platformFee, $developerIncome) {
            $earning = MarketEarning::create([
                'developer_id' => $app->developer_id,
                'purchase_id' => $purchase->id,
                'app_id' => $purchase->app_id,
                'app_name' => $app->name,
                'total_amount' => $totalAmount,
                'platform_rate' => $platformRate,
                'platform_fee' => $platformFee,
                'developer_income' => $developerIncome,
            ]);

            // 更新开发者余额和累计收入
            $developer = MarketDeveloper::lockForUpdate()->find($app->developer_id);
            if ($developer) {
                $developer->balance = bcadd((string) $developer->balance, $developerIncome, 2);
                $developer->total_earnings = bcadd((string) $developer->total_earnings, $developerIncome, 2);
                $developer->save();
            }

            return $earning;
        });
    }

    /**
     * 获取开发者收入汇总
     */
    public function getDeveloperSummary(int $developerId): array
    {
        $developer = MarketDeveloper::find($developerId);

        if (!$developer) {
            return ['code' => 50006, 'message' => '开发者不存在'];
        }

        return [
            'balance' => $developer->balance,
            'total_earnings' => $developer->total_earnings,
            'total_withdrawn' => $developer->total_withdrawn,
            'frozen' => bcsub((string) $developer->total_earnings, bcadd((string) $developer->balance, (string) $developer->total_withdrawn, 2), 2),
        ];
    }

    /**
     * 获取开发者收入明细列表
     */
    public function getDeveloperEarnings(int $developerId, array $params = []): array
    {
        $query = MarketEarning::where('developer_id', $developerId)
            ->orderBy('id', 'desc');

        if (!empty($params['app_id'])) {
            $query->where('app_id', $params['app_id']);
        }

        $perPage = intval($params['per_page'] ?? $params['limit'] ?? 15);
        $page = intval($params['page'] ?? 1);
        $paginator = $query->paginate($perPage, ['*'], 'page', $page);

        return \App\Http\Responses\ApiResponse::paginate($paginator);
    }
}
