<?php

namespace App\Apps\Payment\Listeners;

use App\Apps\Payment\Events\RefundCompleted;
use App\Apps\Payment\Models\PayOrder;
use App\Apps\Payment\Models\PayOrderLog;
use App\Apps\Payment\Models\PayRefund;

class UpdateOrderRefundStatus
{
    public function handle(RefundCompleted $event): void
    {
        $refund = $event->refund;
        $order = PayOrder::find($refund->order_id);
        if (!$order) return;

        $totalRefunded = PayRefund::where('order_id', $order->id)
            ->where('status', 1)
            ->sum('refund_amount');

        $oldStatus = $order->status;
        $newStatus = bccomp((string)$totalRefunded, (string)$order->amount, 2) >= 0 ? 3 : 4;

        $order->update(['status' => $newStatus]);
        PayOrderLog::create([
            'order_id' => $order->id,
            'from_status' => $oldStatus,
            'to_status' => $newStatus,
            'action' => 'refund_update',
            'remark' => "退款完成，已退金额:{$totalRefunded}",
        ]);
    }
}
