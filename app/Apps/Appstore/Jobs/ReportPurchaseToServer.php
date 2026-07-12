<?php

namespace App\Apps\Appstore\Jobs;

use App\Apps\Appstore\Models\MarketPurchase;
use App\Apps\Appstore\Services\SiteService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Log;

class ReportPurchaseToServer implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $backoff = 60;

    public function __construct(public int $purchaseId) {}

    public function handle(SiteService $siteService): void
    {
        $purchase = MarketPurchase::find($this->purchaseId);

        if (!$purchase || $purchase->status !== 1) {
            return;
        }

        $result = $siteService->reportPurchase([
            'app_id' => $purchase->app_id,
            'out_trade_no' => $purchase->out_trade_no,
            'price' => (float) $purchase->price,
            'paid_at' => $purchase->paid_at ? $purchase->paid_at->format('Y-m-d H:i:s') : null,
        ]);

        if (!$result['success']) {
            Log::warning('上报购买记录到市场服务端失败', [
                'purchase_id' => $purchase->id,
                'attempt' => $this->attempts(),
            ]);
        }
    }
}
