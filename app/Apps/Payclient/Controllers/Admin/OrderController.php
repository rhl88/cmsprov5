<?php

namespace App\Apps\Payclient\Controllers\Admin;

use App\Apps\Payclient\Models\PayClientOrder;
use App\Apps\Payclient\Services\OrderService;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function __construct(
        private OrderService $orderService,
    ) {}

    public function index()
    {
        return view('payclient::Admin.orders');
    }

    public function detail($id)
    {
        return view('payclient::Admin.order-detail', compact('id'));
    }

    public function list(Request $request)
    {
        try {
            $filters = [];

            if ($request->filled('status')) {
                $filters['status'] = $request->input('status');
            }

            if ($request->filled('keyword')) {
                $filters['keyword'] = $request->input('keyword');
            }

            $page = $request->input('page', 1);
            $pageSize = $request->input('limit', 15);
            $filters['per_page'] = $pageSize;

            $result = $this->orderService->listOrders($filters);

            return response()->json([
                'code' => 0,
                'message' => 'success',
                'data' => [
                    'items' => $result['data'] ?? [],
                    'pagination' => [
                        'total' => $result['total'] ?? 0,
                        'page' => $result['current_page'] ?? 1,
                        'page_size' => $result['per_page'] ?? $pageSize,
                    ],
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json(['code' => 400, 'message' => $e->getMessage()], 400);
        }
    }

    public function show($id)
    {
        try {
            $order = PayClientOrder::findOrFail($id);
            $data = $order->toArray();

            $data['amount'] = !empty($data['amount']) ? number_format($data['amount'], 2) : '-';
            $data['real_amount'] = !empty($data['real_amount']) ? number_format($data['real_amount'], 2) : '-';
            $data['create_time'] = $data['create_time'] ?? '-';
            $data['paid_at'] = $data['paid_at'] ? $data['paid_at'] : '-';

            return response()->json(['code' => 0, 'message' => 'success', 'data' => $data]);
        } catch (\Exception $e) {
            return response()->json(['code' => 400, 'message' => $e->getMessage()], 400);
        }
    }

    public function syncStatus($id)
    {
        try {
            $order = PayClientOrder::findOrFail($id);
            $result = $this->orderService->syncOrderStatus($order->out_trade_no);

            if (!$result['success']) {
                return response()->json(['code' => 400, 'message' => $result['message'] ?? '同步失败'], 400);
            }

            $order->refresh();
            return response()->json(['code' => 0, 'message' => '状态已同步', 'data' => $order]);
        } catch (\Exception $e) {
            return response()->json(['code' => 400, 'message' => $e->getMessage()], 400);
        }
    }

    public function close($id)
    {
        try {
            $order = PayClientOrder::where('id', $id)
                ->where('status', PayClientOrder::STATUS_PENDING)
                ->firstOrFail();

            $result = $this->orderService->closeOrder($order->out_trade_no);

            if (!$result['success']) {
                return response()->json(['code' => 400, 'message' => $result['message'] ?? '关闭失败'], 400);
            }

            return response()->json(['code' => 0, 'message' => '订单已关闭']);
        } catch (\Exception $e) {
            return response()->json(['code' => 400, 'message' => $e->getMessage()], 400);
        }
    }
}
