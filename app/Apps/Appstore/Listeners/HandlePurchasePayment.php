<?php

namespace App\Apps\Appstore\Listeners;

use App\Apps\Appstore\Models\MarketPurchase;
use App\Apps\Appstore\Services\EarningService;
use App\Apps\Appstore\Jobs\ReportPurchaseToServer;
use App\Apps\Onlinepay\Events\OrderPaid;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class HandlePurchasePayment
{
    protected EarningService $earningService;

    public function __construct(EarningService $earningService)
    {
        $this->earningService = $earningService;
    }

    public function handle(OrderPaid $event): void
    {
        $order = $event->order;

        // 仅处理应用购买订单（out_trade_no 以 MKT_ 开头）
        if (!str_starts_with($order->out_trade_no, 'MKT_')) {
            return;
        }

        // 仅处理 payment 类型
        if ($order->type !== 'payment') {
            return;
        }

        // 查找购买记录
        $purchase = MarketPurchase::where('out_trade_no', $order->out_trade_no)->first();
        if (!$purchase || $purchase->status !== 0) {
            return;
        }

        DB::transaction(function () use ($purchase, $order) {
            // 更新购买状态
            $purchase->update([
                'status' => 1,
                'pay_order_no' => $order->order_no,
                'paid_at' => now(),
            ]);

            // 计算分成并创建收入明细
            $this->earningService->createEarning($purchase);
        });

        // 异步上报市场服务端
        ReportPurchaseToServer::dispatch($purchase->id);
    }
}
