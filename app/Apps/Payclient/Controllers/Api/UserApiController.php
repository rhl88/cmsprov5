<?php

namespace App\Apps\Payclient\Controllers\Api;

use App\Apps\Payclient\Models\PayClientOrder;
use App\Apps\Payclient\Models\PayClientRefund;
use App\Apps\Payclient\Services\ConfigService;
use App\Apps\Payclient\Services\OrderService;
use App\Apps\Payclient\Services\RefundService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class UserApiController extends Controller
{
    public function __construct(
        private OrderService $orderService,
        private ConfigService $configService,
        private RefundService $refundService,
    ) {}

    public function orderList(Request $request)
    {
        if (!$this->configService->isConfigured()) {
            return response()->json(['code' => 1001, 'message' => '支付服务未配置，请联系管理员完成对接'], 403);
        }

        try {
            $filters = [
                'user_id' => auth()->id(),
            ];

            if ($request->filled('status')) {
                $filters['status'] = $request->input('status');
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
        if (!$this->configService->isConfigured()) {
            return response()->json(['code' => 1001, 'message' => '支付服务未配置，请联系管理员完成对接'], 403);
        }

        try {
            $validated = $request->validate([
                'amount' => 'required|numeric|min:0.01',
                'pay_method' => 'required|string',
                'subject' => 'nullable|string',
                'body' => 'nullable|string',
            ]);

            $validated['user_id'] = auth()->id();

            $application = \App\Apps\Payclient\Models\PayClientApplication::first();
            $validated['notify_url'] = $application ? $application->notify_url : url('/api/payclient/notify');
            $validated['callback_url'] = $application ? $application->callback_url : url('/user/payclient/orders');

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

    public function orderDetail($id)
    {
        if (!$this->configService->isConfigured()) {
            return response()->json(['code' => 1001, 'message' => '支付服务未配置'], 403);
        }

        $order = PayClientOrder::where('id', $id)
            ->where('user_id', auth()->id())
            ->first();

        if (!$order) {
            return response()->json(['code' => 404, 'message' => '订单不存在'], 404);
        }

        return response()->json([
            'code' => 0,
            'message' => 'success',
            'data' => $order->toArray(),
        ]);
    }

    public function refundList(Request $request)
    {
        if (!$this->configService->isConfigured()) {
            return response()->json(['code' => 1001, 'message' => '支付服务未配置，请联系管理员完成对接'], 403);
        }

        try {
            $userOrderNos = PayClientOrder::where('user_id', auth()->id())
                ->pluck('out_trade_no')
                ->toArray();

            $query = PayClientRefund::whereIn('out_trade_no', $userOrderNos);

            if ($request->filled('status')) {
                $query->where('status', $request->input('status'));
            }

            $query->orderBy('id', 'desc');

            $perPage = $request->input('limit', 15);
            $result = $query->paginate($perPage)->toArray();

            return response()->json([
                'code' => 0,
                'message' => 'success',
                'data' => [
                    'items' => $result['data'] ?? [],
                    'pagination' => [
                        'total' => $result['total'] ?? 0,
                        'page' => $result['current_page'] ?? 1,
                        'page_size' => $result['per_page'] ?? $perPage,
                    ],
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json(['code' => 400, 'message' => $e->getMessage()], 400);
        }
    }

    public function applyRefund($id)
    {
        if (!$this->configService->isConfigured()) {
            return response()->json(['code' => 1001, 'message' => '支付服务未配置，请联系管理员完成对接'], 403);
        }

        try {
            $order = PayClientOrder::where('id', $id)
                ->where('user_id', auth()->id())
                ->first();

            if (!$order) {
                return response()->json(['code' => 404, 'message' => '订单不存在'], 404);
            }

            if ($order->status !== PayClientOrder::STATUS_PAID) {
                return response()->json(['code' => 400, 'message' => '只有已支付的订单才能申请退款'], 400);
            }

            if ($order->real_amount <= 0) {
                return response()->json(['code' => 400, 'message' => '订单金额无效，无法退款'], 400);
            }

            $outRefundNo = 'REF' . date('YmdHis') . mt_rand(1000, 9999);

            $result = $this->refundService->createRefund([
                'out_refund_no' => $outRefundNo,
                'out_trade_no' => $order->out_trade_no,
                'refund_amount' => (float) $order->real_amount,
                'total_amount' => (float) $order->amount,
                'reason' => '用户申请退款',
            ]);

            if (!$result['success']) {
                return response()->json(['code' => 400, 'message' => $result['message'] ?? '退款申请失败'], 400);
            }

            $isFullRefund = ((float) $order->real_amount) >= ((float) $order->amount);
            $order->update([
                'status' => $isFullRefund ? PayClientOrder::STATUS_FULL_REFUND : PayClientOrder::STATUS_PARTIAL_REFUND,
            ]);

            return response()->json([
                'code' => 0,
                'message' => '退款申请已提交',
                'data' => [
                    'refund_no' => $result['data']['refund_no'] ?? '',
                    'out_refund_no' => $outRefundNo,
                    'status' => 'processing',
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json(['code' => 400, 'message' => $e->getMessage()], 400);
        }
    }
}
