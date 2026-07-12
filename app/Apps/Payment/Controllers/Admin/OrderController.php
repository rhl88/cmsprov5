<?php

namespace App\Apps\Payment\Controllers\Admin;

use App\Apps\Payment\Models\PayOrder;
use App\Apps\Payment\Models\PayOrderLog;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function index()
    {
        return view('payment::orders.index');
    }

    public function show($id)
    {
        $order = PayOrder::with(['project', 'channel', 'logs', 'refunds'])->find($id);

        return view('payment::orders.detail', compact('order'));
    }

    public function close($id)
    {
        try {
            $order = PayOrder::where('id', $id)
                ->where('status', 0)
                ->firstOrFail();

            $order->update(['status' => 2]);

            PayOrderLog::create([
                'order_id' => $order->id,
                'from_status' => 0,
                'to_status' => 2,
                'action' => 'close',
                'remark' => '后台手动关闭订单',
            ]);

            return response()->json(['code' => 0, 'message' => 'success', 'data' => null]);
        } catch (\Exception $e) {
            return response()->json(['code' => 400, 'message' => $e->getMessage(), 'data' => null], 400);
        }
    }

    public function sync($id)
    {
        try {
            $order = PayOrder::with(['project', 'channel'])->findOrFail($id);

            if (!$order->project || !$order->channel) {
                return response()->json(['code' => 400, 'message' => '订单项目或渠道信息不完整', 'data' => null], 400);
            }

            $payService = app(\App\Apps\Payment\Services\PayService::class);
            $result = $payService->syncOrderStatus($order);

            if (!$result['success']) {
                return response()->json(['code' => 400, 'message' => $result['message'] ?? '同步失败', 'data' => null], 400);
            }

            $order->refresh();

            if (isset($result['status_changed']) && $result['status_changed']) {
                PayOrderLog::create([
                    'order_id' => $order->id,
                    'from_status' => $result['old_status'] ?? $order->status,
                    'to_status' => $order->status,
                    'action' => 'sync',
                    'remark' => '后台手动同步，状态变更为：' . ($result['status_text'] ?? ''),
                ]);
            } else {
                PayOrderLog::create([
                    'order_id' => $order->id,
                    'from_status' => $order->status,
                    'to_status' => $order->status,
                    'action' => 'sync',
                    'remark' => '后台手动同步，状态未变化',
                ]);
            }

            return response()->json([
                'code' => 0,
                'message' => '同步成功',
                'data' => [
                    'order_no' => $order->order_no,
                    'status' => $order->status,
                    'paid_at' => $order->paid_at?->format('Y-m-d H:i:s'),
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json(['code' => 400, 'message' => $e->getMessage(), 'data' => null], 400);
        }
    }

    public function logs($id)
    {
        try {
            $order = PayOrder::findOrFail($id);
            $logs = $order->logs()->orderBy('create_time', 'desc')->get();

            return response()->json(['code' => 0, 'message' => 'success', 'data' => $logs]);
        } catch (\Exception $e) {
            return response()->json(['code' => 400, 'message' => $e->getMessage(), 'data' => null], 400);
        }
    }

    public function list(Request $request)
    {
        try {
            $query = PayOrder::with(['project', 'channel']);

            if ($request->filled('status')) {
                $query->where('status', $request->input('status'));
            }
            if ($request->filled('project_id')) {
                $query->where('project_id', $request->input('project_id'));
            }
            if ($request->filled('channel_id')) {
                $query->where('channel_id', $request->input('channel_id'));
            }
            if ($request->filled('order_no')) {
                $query->where('order_no', 'like', '%' . $request->input('order_no') . '%');
            }
            if ($request->filled('out_trade_no')) {
                $query->where('out_trade_no', 'like', '%' . $request->input('out_trade_no') . '%');
            }

            $page = $request->input('page', 1);
            $pageSize = $request->input('limit', 15);

            $paginator = $query->orderBy('id', 'desc')
                ->paginate($pageSize, ['*'], 'page', $page);

            $items = collect($paginator->items())->map(function ($order) {
                $item = $order->toArray();
                $item['project_name'] = $order->project ? $order->project->name : '-';
                $item['channel_name'] = $order->channel ? $order->channel->name : '-';
                $item['amount'] = !empty($item['amount']) ? number_format($item['amount'], 2) : '-';
                $item['real_amount'] = !empty($item['real_amount']) ? number_format($item['real_amount'], 2) : '-';
                return $item;
            })->values()->toArray();

            return response()->json([
                'code' => 0,
                'message' => 'success',
                'data' => [
                    'items' => $items,
                    'pagination' => [
                        'total' => $paginator->total(),
                        'page' => $paginator->currentPage(),
                        'page_size' => $paginator->perPage(),
                    ],
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json(['code' => 400, 'message' => $e->getMessage(), 'data' => null], 400);
        }
    }

    public function detail($id)
    {
        try {
            $order = PayOrder::with(['project', 'channel', 'logs', 'refunds'])->findOrFail($id);

            return response()->json(['code' => 0, 'message' => 'success', 'data' => $order]);
        } catch (\Exception $e) {
            return response()->json(['code' => 400, 'message' => $e->getMessage(), 'data' => null], 400);
        }
    }
}
