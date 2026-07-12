<?php

namespace App\Apps\Onlinepay\Controllers\Admin;

use App\Apps\Onlinepay\Models\PayRefund;
use App\Apps\Onlinepay\Services\RefundService;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class RefundController extends Controller
{
    public function index()
    {
        return view('onlinepay::Admin.refunds.index');
    }

    public function show($id)
    {
        $refund = PayRefund::with('order')->findOrFail($id);

        return view('onlinepay::Admin.refunds.detail', compact('refund'));
    }

    public function list(Request $request)
    {
        $query = PayRefund::with('order');

        if ($request->filled('refund_no')) {
            $query->where('refund_no', 'like', "%{$request->refund_no}%");
        }

        if ($request->filled('channel')) {
            $query->where('channel', $request->channel);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $refunds = $query->orderBy('id', 'desc')->paginate($request->input('limit', 15));

        return response()->json(['code' => 0, 'count' => $refunds->total(), 'data' => $refunds->items()]);
    }

    public function detail($id)
    {
        $refund = PayRefund::with('order')->findOrFail($id);

        return response()->json(['code' => 0, 'data' => $refund]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'order_id' => 'required|integer',
            'refund_amount' => 'required|numeric|min:0.01',
            'reason' => 'nullable|string|max:500',
        ]);

        $result = app(RefundService::class)->createRefund($request->all());

        return response()->json(['code' => $result['success'] ? 0 : 1, 'message' => $result['message']]);
    }

    public function approve(Request $request, $id)
    {
        $request->validate([
            'review_remark' => 'nullable|string|max:500',
        ]);

        $result = app(RefundService::class)->approveRefund((int) $id, $request->input('review_remark') ?? '');

        return response()->json(['code' => $result['success'] ? 0 : 1, 'message' => $result['message']]);
    }

    public function reject(Request $request, $id)
    {
        $request->validate([
            'review_remark' => 'nullable|string|max:500',
        ]);

        $result = app(RefundService::class)->rejectRefund((int) $id, $request->input('review_remark') ?? '');

        return response()->json(['code' => $result['success'] ? 0 : 1, 'message' => $result['message']]);
    }

    public function syncStatus($id)
    {
        $result = app(RefundService::class)->syncRefundStatus((int) $id);

        return response()->json(['code' => $result['success'] ? 0 : 1, 'message' => $result['message']]);
    }
}
