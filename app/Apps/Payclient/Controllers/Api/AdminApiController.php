<?php

namespace App\Apps\Payclient\Controllers\Api;

use App\Apps\Payclient\Models\PayClientNotifyLog;
use App\Apps\Payclient\Models\PayClientOrder;
use App\Apps\Payclient\Models\PayClientRefund;
use App\Apps\Payclient\Services\OrderService;
use App\Apps\Payclient\Services\RefundService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class AdminApiController extends Controller
{
    public function __construct(
        private OrderService $orderService,
        private RefundService $refundService,
    ) {}

    public function orderList(Request $request)
    {
        try {
            $filters = [];

            if ($request->filled('status')) {
                $filters['status'] = $request->input('status');
            }

            if ($request->filled('user_id')) {
                $filters['user_id'] = $request->input('user_id');
            }

            if ($request->filled('keyword')) {
                $filters['keyword'] = $request->input('keyword');
            }

            $filters['per_page'] = $request->input('limit', 15);

            $result = $this->orderService->listOrders($filters);

            return response()->json([
                'code' => 0,
                'message' => 'success',
                'data' => [
                    'items' => $result['data'] ?? [],
                    'pagination' => [
                        'total' => $result['total'] ?? 0,
                        'page' => $result['current_page'] ?? 1,
                        'page_size' => $result['per_page'] ?? $filters['per_page'],
                    ],
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json(['code' => 400, 'message' => $e->getMessage()], 400);
        }
    }

    public function orderCreate(Request $request)
    {
        try {
            $validated = $request->validate([
                'amount' => 'required|numeric|min:0.01',
                'pay_method' => 'required|string',
                'subject' => 'nullable|string',
                'body' => 'nullable|string',
                'out_trade_no' => 'nullable|string',
                'notify_url' => 'nullable|url',
                'callback_url' => 'nullable|url',
            ]);

            $result = $this->orderService->createOrder($validated);

            if (!$result['success']) {
                return response()->json(['code' => 400, 'message' => $result['message']], 400);
            }

            return response()->json([
                'code' => 0,
                'message' => '订单创建成功',
                'data' => $result['data'],
            ]);
        } catch (\Exception $e) {
            return response()->json(['code' => 400, 'message' => $e->getMessage()], 400);
        }
    }

    public function orderClose(Request $request)
    {
        try {
            $validated = $request->validate([
                'out_trade_no' => 'required|string',
            ]);

            $result = $this->orderService->closeOrder($validated['out_trade_no']);

            if (!$result['success']) {
                return response()->json(['code' => 400, 'message' => $result['message']], 400);
            }

            return response()->json([
                'code' => 0,
                'message' => '订单已关闭',
                'data' => $result['data'],
            ]);
        } catch (\Exception $e) {
            return response()->json(['code' => 400, 'message' => $e->getMessage()], 400);
        }
    }

    public function orderSync(Request $request)
    {
        try {
            $validated = $request->validate([
                'out_trade_no' => 'required|string',
            ]);

            $result = $this->orderService->syncOrderStatus($validated['out_trade_no']);

            if (!$result['success']) {
                return response()->json(['code' => 400, 'message' => $result['message']], 400);
            }

            return response()->json([
                'code' => 0,
                'message' => '状态已同步',
                'data' => $result['data'],
            ]);
        } catch (\Exception $e) {
            return response()->json(['code' => 400, 'message' => $e->getMessage()], 400);
        }
    }

    public function orderSyncById(Request $request, int $id)
    {
        try {
            $order = PayClientOrder::find($id);

            if (!$order) {
                return response()->json(['code' => 404, 'message' => '订单不存在'], 404);
            }

            if (empty($order->out_trade_no)) {
                return response()->json(['code' => 400, 'message' => '订单缺少 out_trade_no，无法同步'], 400);
            }

            $result = $this->orderService->syncOrderStatus($order->out_trade_no);

            if (!$result['success']) {
                return response()->json(['code' => 400, 'message' => $result['message']], 400);
            }

            return response()->json([
                'code' => 0,
                'message' => '状态已同步',
                'data' => $result['data'],
            ]);
        } catch (\Exception $e) {
            return response()->json(['code' => 400, 'message' => $e->getMessage()], 400);
        }
    }

    public function refundList(Request $request)
    {
        try {
            $filters = [];

            if ($request->filled('status')) {
                $filters['status'] = $request->input('status');
            }

            if ($request->filled('out_trade_no')) {
                $filters['out_trade_no'] = $request->input('out_trade_no');
            }

            $filters['per_page'] = $request->input('limit', 15);

            $result = $this->refundService->listRefunds($filters);

            return response()->json([
                'code' => 0,
                'message' => 'success',
                'data' => [
                    'items' => $result['data'] ?? [],
                    'pagination' => [
                        'total' => $result['total'] ?? 0,
                        'page' => $result['current_page'] ?? 1,
                        'page_size' => $result['per_page'] ?? $filters['per_page'],
                    ],
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json(['code' => 400, 'message' => $e->getMessage()], 400);
        }
    }

    public function refundCreate(Request $request)
    {
        try {
            $validated = $request->validate([
                'out_trade_no' => 'required|string',
                'refund_amount' => 'required|numeric|min:0.01',
                'reason' => 'nullable|string',
                'out_refund_no' => 'nullable|string',
            ]);

            $result = $this->refundService->createRefund($validated);

            if (!$result['success']) {
                return response()->json(['code' => 400, 'message' => $result['message']], 400);
            }

            return response()->json([
                'code' => 0,
                'message' => '退款申请已提交',
                'data' => $result['data'],
            ]);
        } catch (\Exception $e) {
            return response()->json(['code' => 400, 'message' => $e->getMessage()], 400);
        }
    }

    public function notifyList(Request $request)
    {
        try {
            $query = PayClientNotifyLog::orderBy('id', 'desc');

            if ($request->filled('type')) {
                $query->where('type', $request->input('type'));
            }

            if ($request->filled('status') && $request->input('status') !== '') {
                $query->where('status', (int) $request->input('status'));
            }

            if ($request->filled('order_no')) {
                $query->where(function ($q) use ($request) {
                    $q->where('order_no', 'like', '%' . $request->input('order_no') . '%')
                      ->orWhere('out_trade_no', 'like', '%' . $request->input('order_no') . '%');
                });
            }

            $result = $query->paginate($request->input('limit', 15));

            return response()->json([
                'code' => 0,
                'message' => 'success',
                'data' => $result->items(),
                'pagination' => [
                    'total' => $result->total(),
                    'page' => $result->currentPage(),
                    'page_size' => $result->perPage(),
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json(['code' => 400, 'message' => $e->getMessage()], 400);
        }
    }
}
