<?php

namespace App\Apps\Payment\Console;

use App\Apps\Payment\Events\OrderClosed;
use App\Apps\Payment\Models\PayOrder;
use App\Apps\Payment\Models\PayOrderLog;
use Illuminate\Console\Command;

class CloseExpiredOrders extends Command
{
    protected $signature = 'payment:close-expired';
    protected $description = '关闭超时未支付的支付订单';

    public function handle(): int
    {
        $expiredOrders = PayOrder::where('status', 0)
            ->where('expired_at', '<', now())
            ->get();

        $count = 0;
        foreach ($expiredOrders as $order) {
            $order->update(['status' => 2]);

            PayOrderLog::create([
                'order_id' => $order->id,
                'from_status' => 0,
                'to_status' => 2,
                'action' => 'auto_close',
                'remark' => '订单超时自动关闭',
            ]);

            event(new OrderClosed($order));
            $count++;
        }

        $this->info("已关闭 {$count} 个超时订单");
        return self::SUCCESS;
    }
}
