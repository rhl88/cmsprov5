<?php

namespace App\Apps\Payment\Controllers\Api;

use App\Apps\Payment\Services\RefundService;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class RefundController extends Controller
{
    public function create(Request $request)
    {
        $request->validate([
            'out_trade_no' => 'required|string|max:64',
            'out_refund_no' => 'required|string|max:64',
            'refund_amount' => 'required|numeric|min:0.01',
            'reason' => 'nullable|string|max:200',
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

    public function query(Request $request)
    {
        $request->validate([
            'out_refund_no' => 'required|string|max:64',
        ]);

        try {
            $project = $request->attributes->get('project');

            $result = app(RefundService::class)->queryRefund(
                $request->input('out_refund_no'),
                $project
            );

            if (!$result['success']) {
                return response()->json(['code' => 400, 'message' => $result['message'], 'data' => null], 400);
            }

            return response()->json(['code' => 0, 'message' => 'success', 'data' => $result['refund']]);
        } catch (\Exception $e) {
            return response()->json(['code' => 400, 'message' => $e->getMessage(), 'data' => null], 400);
        }
    }
}
