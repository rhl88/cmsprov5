<?php

namespace App\Apps\Onlinepay\Controllers\Admin;

use App\Apps\Onlinepay\Models\PayOrder;
use App\Apps\Onlinepay\Services\PayService;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function index()
    {
        return view('onlinepay::Admin.orders.index');
    }

    public function show($id)
    {
        $order = PayOrder::with('refunds')->findOrFail($id);

        return view('onlinepay::Admin.orders.detail', compact('order'));
    }

    public function list(Request $request)
    {
        $query = PayOrder::query();

        if ($request->filled('order_no')) {
            $query->where('order_no', 'like', "%{$request->order_no}%");
        }

        if ($request->filled('out_trade_no')) {
            $query->where('out_trade_no', 'like', "%{$request->out_trade_no}%");
        }

        if ($request->filled('channel')) {
            $query->where('channel', $request->channel);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('start_date') && $request->filled('end_date')) {
            $query->whereBetween('create_time', [$request->start_date.' 00:00:00', $request->end_date.' 23:59:59']);
        }

        $orders = $query->orderBy('id', 'desc')->paginate($request->input('limit', 15));

        return response()->json(['code' => 0, 'count' => $orders->total(), 'data' => $orders->items()]);
    }

    public function detail($id)
    {
        $order = PayOrder::with('refunds')->findOrFail($id);

        return response()->json(['code' => 0, 'data' => $order]);
    }

    public function close($id)
    {
        $order = PayOrder::where('id', $id)->where('status', 0)->first();

        if (! $order) {
            return response()->json(['code' => 1, 'message' => '待支付订单不存在']);
        }

        $result = app(PayService::class)->closeOrder($order->order_no);

        return response()->json(['code' => $result['success'] ? 0 : 1, 'message' => $result['message']]);
    }
}
