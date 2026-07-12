<?php

namespace App\Apps\Onlinepay\Console;

use App\Apps\Onlinepay\Events\OrderClosed;
use App\Apps\Onlinepay\Models\PayOrder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Event;

class CloseExpiredOrders extends Command
{
    protected $signature = 'onlinepay:close-expired';

    protected $description = '关闭过期的在线支付订单';

    public function handle(): int
    {
        $expiredOrders = PayOrder::where('status', 0)
            ->where('expired_at', '<', now())
            ->get();

        $count = 0;

        foreach ($expiredOrders as $order) {
            $order->update(['status' => 2]);
            Event::dispatch(new OrderClosed($order));
            $count++;
        }

        $this->info("已关闭 {$count} 个过期订单");

        return self::SUCCESS;
    }
}
