<?php

namespace App\Apps\Payclient\Controllers\Admin;

use App\Apps\Payclient\Services\SettlementService;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class SettlementController extends Controller
{
    public function __construct(
        private SettlementService $settlementService,
    ) {}

    public function index()
    {
        return view('payclient::Admin.settlement');
    }

    public function balance()
    {
        try {
            $result = $this->settlementService->getBalance();

            if (!$result['success']) {
                return response()->json(['code' => 400, 'message' => $result['message'] ?? '获取失败'], 400);
            }

            return response()->json([
                'code' => 0,
                'message' => 'success',
                'data' => $result['data'],
            ]);
        } catch (\Exception $e) {
            return response()->json(['code' => 400, 'message' => $e->getMessage()], 400);
        }
    }

    public function withdraw(Request $request)
    {
        $request->validate([
            'amount' => 'required|numeric|min:0.01',
        ]);

        try {
            $result = $this->settlementService->createWithdrawal((float) $request->input('amount'));

            if (!$result['success']) {
                return response()->json(['code' => 400, 'message' => $result['message'] ?? '申请失败'], 400);
            }

            return response()->json([
                'code' => 0,
                'message' => '提现申请已提交',
                'data' => $result['data'],
            ]);
        } catch (\Exception $e) {
            return response()->json(['code' => 400, 'message' => $e->getMessage()], 400);
        }
    }

    public function withdrawals(Request $request)
    {
        try {
            $filters = $request->only(['status', 'per_page']);
            $result = $this->settlementService->listWithdrawals($filters);

            return response()->json([
                'code' => 0,
                'message' => 'success',
                'data' => $result,
            ]);
        } catch (\Exception $e) {
            return response()->json(['code' => 400, 'message' => $e->getMessage()], 400);
        }
    }

    public function getBankInfo()
    {
        try {
            $result = $this->settlementService->getBankInfo();

            if (!$result['success']) {
                return response()->json(['code' => 400, 'message' => $result['message'] ?? '获取失败'], 400);
            }

            return response()->json([
                'code' => 0,
                'message' => 'success',
                'data' => $result['data'],
            ]);
        } catch (\Exception $e) {
            return response()->json(['code' => 400, 'message' => $e->getMessage()], 400);
        }
    }

    public function saveBankInfo(Request $request)
    {
        $request->validate([
            'bank_name' => 'required|string|max:100',
            'bank_branch' => 'nullable|string|max:200',
            'bank_account' => 'required|string|max:200',
            'bank_holder' => 'required|string|max:50',
        ]);

        try {
            $result = $this->settlementService->saveBankInfo($request->only([
                'bank_name', 'bank_branch', 'bank_account', 'bank_holder',
            ]));

            if (!$result['success']) {
                return response()->json(['code' => 400, 'message' => $result['message'] ?? '保存失败'], 400);
            }

            return response()->json([
                'code' => 0,
                'message' => '银行信息已保存',
                'data' => $result['data'],
            ]);
        } catch (\Exception $e) {
            return response()->json(['code' => 400, 'message' => $e->getMessage()], 400);
        }
    }
}
