<?php

namespace App\Apps\Onlinepay\Controllers\User;

use App\Apps\Onlinepay\Models\PayOrder;
use App\Apps\Onlinepay\Services\RefundService;
use App\Models\ConfigItem;
use Illuminate\Http\Request;

class OrderController
{
    public function index()
    {
        $refundItem = ConfigItem::where('code', 'app_onlinepay_user_refund_enabled')->first();
        $userRefundEnabled = $refundItem && $refundItem->value === '1';

        return view('onlinepay::User.orders.index', compact('userRefundEnabled'));
    }

    public function list(Request $request)
    {
        $user = auth()->user();

        $query = PayOrder::where('user_id', $user->id)->where('user_type', 'user');

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $orders = $query->orderBy('id', 'desc')->paginate($request->input('limit', 15));

        return response()->json(['code' => 0, 'count' => $orders->total(), 'data' => $orders->items()]);
    }

    public function show($id)
    {
        $user = auth()->user();
        $order = PayOrder::where('id', $id)
            ->where('user_id', $user->id)
            ->where('user_type', 'user')
            ->first();

        if (! $order) {
            return response()->json(['code' => 1, 'message' => '订单不存在']);
        }

        $channelMap = ['wechat' => '微信支付', 'alipay' => '支付宝', 'qqpay' => 'QQ钱包', 'unionpay' => '银联支付'];
        $statusMap = [0 => '待支付', 1 => '已支付', 2 => '已关闭', 3 => '已退款', 4 => '部分退款', 5 => '退款中'];

        return response()->json([
            'code' => 0,
            'data' => [
                'order_no' => $order->order_no,
                'out_trade_no' => $order->out_trade_no,
                'channel' => $channelMap[$order->channel] ?? $order->channel,
                'pay_method' => $order->pay_method,
                'subject' => $order->subject,
                'amount' => $order->amount,
                'real_amount' => $order->real_amount,
                'status' => $statusMap[$order->status] ?? '未知',
                'status_code' => $order->status,
                'paid_at' => $order->paid_at,
                'create_time' => $order->create_time,
            ],
        ]);
    }

    public function refund(Request $request, $id)
    {
        $refundItem = ConfigItem::where('code', 'app_onlinepay_user_refund_enabled')->first();
        if (! $refundItem || $refundItem->value !== '1') {
            return response()->json(['code' => 1, 'message' => '用户退款功能未开启']);
        }

        $user = auth()->user();
        $order = PayOrder::where('id', $id)
            ->where('user_id', $user->id)
            ->where('user_type', 'user')
            ->first();

        if (! $order) {
            return response()->json(['code' => 1, 'message' => '订单不存在']);
        }

        if (! in_array($order->status, [1, 4, 5])) {
            return response()->json(['code' => 1, 'message' => '该订单状态不允许退款']);
        }

        $request->validate([
            'refund_amount' => 'required|numeric|min:0.01',
            'reason' => 'nullable|string|max:500',
        ]);

        $refundAmount = $request->input('refund_amount');
        $refundableAmount = $order->refundable_amount;
        if (bccomp((string) $refundAmount, (string) $refundableAmount, 2) > 0) {
            return response()->json(['code' => 1, 'message' => '退款金额不能大于可退余额']);
        }

        $result = app(RefundService::class)->createRefund([
            'order_id' => $order->id,
            'refund_amount' => $refundAmount,
            'reason' => $request->input('reason', '用户申请退款'),
        ]);

        return response()->json([
            'code' => $result['success'] ? 0 : 1,
            'message' => $result['message'],
        ]);
    }
}
