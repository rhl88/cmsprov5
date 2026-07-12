<?php

namespace App\Apps\Payment\Controllers\Admin;

use App\Apps\Payment\Models\PayOrder;
use App\Apps\Payment\Models\PayRefund;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index()
    {
        return view('payment::dashboard');
    }

    public function stats()
    {
        $todayStart = now()->startOfDay();

        $todayAmount = PayOrder::where('status', 1)
            ->where('paid_at', '>=', $todayStart)
            ->sum('real_amount');

        $todayOrderCount = PayOrder::where('paid_at', '>=', $todayStart)
            ->whereIn('status', [1, 3, 4])
            ->count();

        $todayTotalOrders = PayOrder::where('create_time', '>=', $todayStart)->count();
        $successRate = $todayTotalOrders > 0
            ? round(($todayOrderCount / $todayTotalOrders) * 100, 2)
            : 0;

        $pendingRefundCount = PayRefund::where('status', 0)->count();

        return response()->json([
            'code' => 0,
            'message' => 'success',
            'data' => [
                'today_amount' => $todayAmount,
                'today_order_count' => $todayOrderCount,
                'success_rate' => $successRate,
                'pending_refund_count' => $pendingRefundCount,
            ],
        ]);
    }
}
