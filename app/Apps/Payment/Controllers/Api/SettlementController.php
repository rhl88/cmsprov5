<?php

namespace App\Apps\Payment\Controllers\Api;

use App\Apps\Payment\Services\SettlementService;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class SettlementController extends Controller
{
    public function __construct(
        private SettlementService $settlementService,
    ) {}

    public function balance(Request $request)
    {
        try {
            $project = $request->attributes->get('project');
            $data = $this->settlementService->getBalance($project->id);

            return response()->json([
                'code' => 0,
                'message' => 'success',
                'data' => $data,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'code' => 400,
                'message' => $e->getMessage(),
                'data' => null,
            ], 400);
        }
    }

    public function withdraw(Request $request)
    {
        $request->validate([
            'amount' => 'required|numeric|min:0.01',
        ]);

        try {
            $project = $request->attributes->get('project');
            $withdrawal = $this->settlementService->createWithdrawal(
                $project->id,
                (float) $request->input('amount')
            );

            return response()->json([
                'code' => 0,
                'message' => '提现申请已提交',
                'data' => [
                    'withdrawal_no' => $withdrawal->withdrawal_no,
                    'amount' => $withdrawal->amount,
                    'fee_amount' => $withdrawal->fee_amount,
                    'real_amount' => $withdrawal->real_amount,
                    'status' => $withdrawal->status,
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'code' => 400,
                'message' => $e->getMessage(),
                'data' => null,
            ], 400);
        }
    }

    public function withdrawals(Request $request)
    {
        try {
            $project = $request->attributes->get('project');
            $filters = $request->only(['status', 'per_page']);
            $filters['project_id'] = $project->id;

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
                'data' => null,
            ], 400);
        }
    }

    public function getBankInfo(Request $request)
    {
        try {
            $project = $request->attributes->get('project');
            $data = $this->settlementService->getBankInfo($project->id);

            return response()->json([
                'code' => 0,
                'message' => 'success',
                'data' => $data,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'code' => 400,
                'message' => $e->getMessage(),
                'data' => null,
            ], 400);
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
            $project = $request->attributes->get('project');
            $data = $this->settlementService->saveBankInfo($project->id, $request->only([
                'bank_name', 'bank_branch', 'bank_account', 'bank_holder',
            ]));

            return response()->json([
                'code' => 0,
                'message' => '银行信息已保存',
                'data' => $data,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'code' => 400,
                'message' => $e->getMessage(),
                'data' => null,
            ], 400);
        }
    }
}
