<?php

namespace App\Apps\Payment\Controllers\Admin;

use App\Apps\Payment\Models\PayRefund;
use App\Apps\Payment\Services\RefundService;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class RefundController extends Controller
{
    public function index()
    {
        return view('payment::refunds.index');
    }

    public function show($id)
    {
        $refund = PayRefund::with(['order', 'logs'])->find($id);

        return view('payment::refunds.detail', compact('refund'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'out_trade_no' => 'required|string',
            'out_refund_no' => 'required|string',
            'refund_amount' => 'required|numeric|min:0.01',
            'reason' => 'nullable|string',
        ]);

        try {
            $project = $request->attributes->get('project');

            $result = app(RefundService::class)->createRefund($request->all(), $project);

            if (!$result['success']) {
                return response()->json(['code' => 400, 'message' => $result['message'], 'data' => null], 400);
            }

            return response()->json(['code' => 0, 'message' => 'success', 'data' => $result]);
        } catch (\Exception $e) {
            return response()->json(['code' => 400, 'message' => $e->getMessage(), 'data' => null], 400);
        }
    }

    public function list(Request $request)
    {
        try {
            $query = PayRefund::with(['order', 'project', 'channel']);

            if ($request->filled('status')) {
                $query->where('status', $request->input('status'));
            }
            if ($request->filled('order_id')) {
                $query->where('order_id', $request->input('order_id'));
            }
            if ($request->filled('refund_no')) {
                $query->where('refund_no', 'like', '%' . $request->input('refund_no') . '%');
            }

            $page = $request->input('page', 1);
            $pageSize = $request->input('limit', 15);

            $paginator = $query->orderBy('id', 'desc')
                ->paginate($pageSize, ['*'], 'page', $page);

            return response()->json([
                'code' => 0,
                'message' => 'success',
                'data' => [
                    'items' => $paginator->items(),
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
            $refund = PayRefund::with(['order', 'logs'])->findOrFail($id);

            return response()->json(['code' => 0, 'message' => 'success', 'data' => $refund]);
        } catch (\Exception $e) {
            return response()->json(['code' => 400, 'message' => $e->getMessage(), 'data' => null], 400);
        }
    }

    public function logs($id)
    {
        try {
            $refund = PayRefund::findOrFail($id);
            $logs = $refund->logs()->orderBy('create_time', 'desc')->get();

            return response()->json(['code' => 0, 'message' => 'success', 'data' => $logs]);
        } catch (\Exception $e) {
            return response()->json(['code' => 400, 'message' => $e->getMessage(), 'data' => null], 400);
        }
    }
}
