<?php

namespace App\Apps\Payment\Controllers\Admin;

use App\Apps\Payment\Services\SettlementService;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class SettlementController extends Controller
{
    public function __construct(
        private SettlementService $settlementService,
    ) {}

    public function index()
    {
        return view('payment::settlement.index');
    }

    public function listWithdrawals(Request $request)
    {
        try {
            $filters = $request->only(['project_id', 'status', 'per_page']);
            $result = $this->settlementService->listWithdrawals($filters);

            return response()->json([
                'code' => 0,
                'message' => 'success',
                'data' => $result,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'code' => 400,
                'message' => $e->getMessage(),
            ], 400);
        }
    }

    public function approve(Request $request, int $id)
    {
        $request->validate([
            'review_remark' => 'nullable|string|max:500',
        ]);

        try {
            $withdrawal = $this->settlementService->approve($id, $request->input('review_remark', ''));

            return response()->json([
                'code' => 0,
                'message' => '审核通过',
                'data' => $withdrawal,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'code' => 400,
                'message' => $e->getMessage(),
            ], 400);
        }
    }

    public function reject(Request $request, int $id)
    {
        $request->validate([
            'review_remark' => 'nullable|string|max:500',
        ]);

        try {
            $withdrawal = $this->settlementService->reject($id, $request->input('review_remark', ''));

            return response()->json([
                'code' => 0,
                'message' => '已拒绝',
                'data' => $withdrawal,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'code' => 400,
                'message' => $e->getMessage(),
            ], 400);
        }
    }

    public function markTransferred(int $id)
    {
        try {
            $withdrawal = $this->settlementService->markTransferred($id);

            return response()->json([
                'code' => 0,
                'message' => '已标记打款完成',
                'data' => $withdrawal,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'code' => 400,
                'message' => $e->getMessage(),
            ], 400);
        }
    }
}
