<?php

namespace App\Apps\Onlinepay\Controllers\Api;

use App\Apps\Onlinepay\Requests\CreateRefundRequest;
use App\Apps\Onlinepay\Services\RefundService;
use App\Http\Controllers\Controller;

class RefundController extends Controller
{
    public function create(CreateRefundRequest $request)
    {
        $result = app(RefundService::class)->createRefund($request->validated());

        return response()->json([
            'code' => $result['success'] ? 0 : 1,
            'message' => $result['message'] ?? '',
            'data' => $result['success'] ? ['refund_no' => $result['refund_no']] : null,
        ]);
    }

    public function query()
    {
        $refundNo = request('refund_no');

        if (! $refundNo) {
            return response()->json(['code' => 1, 'message' => '退款单号不能为空']);
        }

        $result = app(RefundService::class)->queryRefund($refundNo);

        return response()->json([
            'code' => $result['success'] ? 0 : 1,
            'message' => $result['message'] ?? '',
            'data' => $result['refund'] ?? null,
        ]);
    }
}
