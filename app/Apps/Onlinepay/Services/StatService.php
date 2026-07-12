<?php

namespace App\Apps\Onlinepay\Services;

use App\Apps\Onlinepay\Models\DailyStat;
use App\Apps\Onlinepay\Models\PayOrder;
use App\Apps\Onlinepay\Models\PayRefund;

class StatService
{
    public function generateDailyStats(?string $date = null): void
    {
        $statDate = $date ?? now()->subDay()->toDateString();

        $channels = ['wechat', 'alipay', 'qqpay', 'unionpay'];

        foreach ($channels as $channel) {
            $totalOrders = PayOrder::where('channel', $channel)
                ->whereDate('create_time', $statDate)
                ->count();

            $paidOrders = PayOrder::where('channel', $channel)
                ->whereDate('paid_at', $statDate)
                ->where('status', 1)
                ->count();

            $totalAmount = PayOrder::where('channel', $channel)
                ->whereDate('create_time', $statDate)
                ->sum('amount');

            $paidAmount = PayOrder::where('channel', $channel)
                ->whereDate('paid_at', $statDate)
                ->where('status', 1)
                ->sum('real_amount');

            $refundAmount = PayRefund::where('channel', $channel)
                ->whereDate('refunded_at', $statDate)
                ->where('status', 2)
                ->sum('refund_amount');

            DailyStat::updateOrCreate(
                ['stat_date' => $statDate, 'channel' => $channel],
                [
                    'total_orders' => $totalOrders,
                    'paid_orders' => $paidOrders,
                    'total_amount' => $totalAmount,
                    'paid_amount' => $paidAmount,
                    'refund_amount' => $refundAmount,
                ]
            );
        }
    }

    public function getDashboardStats(): array
    {
        $today = now()->toDateString();

        return [
            'today_amount' => PayOrder::whereDate('paid_at', $today)->where('status', 1)->sum('real_amount'),
            'today_orders' => PayOrder::whereDate('paid_at', $today)->where('status', 1)->count(),
            'today_success_rate' => $this->calcSuccessRate($today),
            'pending_refunds' => PayRefund::where('status', 0)->count(),
        ];
    }

    private function calcSuccessRate(string $date): string
    {
        $total = PayOrder::whereDate('create_time', $date)->count();
        $paid = PayOrder::whereDate('paid_at', $date)->where('status', 1)->count();

        return $total > 0 ? bcdiv((string) $paid, (string) $total, 4) : '0';
    }
}
