<?php

namespace App\Apps\Appstore\Controllers;

use App\Apps\Appstore\Services\EarningService;
use App\Apps\Appstore\Services\WithdrawalService;
use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\Request;

class WithdrawalController extends Controller
{
    protected WithdrawalService $withdrawalService;
    protected EarningService $earningService;

    public function __construct(WithdrawalService $withdrawalService, EarningService $earningService)
    {
        $this->withdrawalService = $withdrawalService;
        $this->earningService = $earningService;
    }

    // ===== 开发者端 =====

    /**
     * 开发者收入汇总
     */
    public function developerSummary()
    {
        $developerId = auth('developer')->id();
        $result = $this->earningService->getDeveloperSummary($developerId);

        return response()->json(ApiResponse::success($result));
    }

    /**
     * 开发者收入明细
     */
    public function developerEarnings(Request $request)
    {
        $developerId = auth('developer')->id();
        $result = $this->earningService->getDeveloperEarnings($developerId, $request->all());

        return response()->json($result);
    }

    /**
     * 开发者提现列表
     */
    public function developerWithdrawals(Request $request)
    {
        $developerId = auth('developer')->id();
        $result = $this->withdrawalService->getDeveloperWithdrawals($developerId, $request->all());

        return response()->json($result);
    }

    /**
     * 开发者申请提现
     */
    public function developerApply(Request $request)
    {
        $request->validate([
            'amount' => 'required|numeric|min:0.01',
        ]);

        $developerId = auth('developer')->id();
        $result = $this->withdrawalService->createWithdrawal($developerId, (float) $request->input('amount'));

        return response()->json($result);
    }

    /**
     * 获取提现账户信息
     */
    public function getAccount()
    {
        $developerId = auth('developer')->id();
        $result = $this->withdrawalService->getWithdrawalAccount($developerId);

        return response()->json($result);
    }

    /**
     * 更新提现账户信息
     */
    public function updateAccount(Request $request)
    {
        $request->validate([
            'withdraw_account_type' => 'required|string|in:bank,alipay,wechat',
            'withdraw_account_name' => 'required|string|max:100',
            'withdraw_account_no' => 'required|string|max:100',
            'withdraw_bank_name' => 'nullable|string|max:100',
            'withdraw_bank_branch' => 'nullable|string|max:200',
        ]);

        $developerId = auth('developer')->id();
        $result = $this->withdrawalService->updateWithdrawalAccount($developerId, $request->only([
            'withdraw_account_type', 'withdraw_account_name', 'withdraw_account_no',
            'withdraw_bank_name', 'withdraw_bank_branch',
        ]));

        return response()->json($result);
    }

    // ===== 管理员端 =====

    /**
     * 管理员 - 查看指定开发者资金信息
     */
    public function developerFinance($id)
    {
        $developer = \App\Apps\Appstore\Models\MarketDeveloper::find($id);
        if (!$developer) {
            return response()->json(ApiResponse::error(50006, '开发者不存在'));
        }

        $summary = $this->earningService->getDeveloperSummary($id);

        return response()->json(ApiResponse::success([
            'developer' => [
                'id' => $developer->id,
                'username' => $developer->username,
                'real_name' => $developer->real_name,
                'company' => $developer->company,
                'withdraw_account_type' => $developer->withdraw_account_type,
                'withdraw_account_name' => $developer->withdraw_account_name,
                'withdraw_account_no' => $developer->withdraw_account_no,
                'withdraw_bank_name' => $developer->withdraw_bank_name,
            ],
            'finance' => $summary,
        ]));
    }

    /**
     * 管理员 - 查看指定开发者收入流水
     */
    public function adminDeveloperEarnings(Request $request, $id)
    {
        $developer = \App\Apps\Appstore\Models\MarketDeveloper::find($id);
        if (!$developer) {
            return response()->json(ApiResponse::error(50006, '开发者不存在'));
        }

        $result = $this->earningService->getDeveloperEarnings($id, $request->all());

        return response()->json($result);
    }

    /**
     * 管理员 - 查看指定开发者提现记录
     */
    public function developerWithdrawalList(Request $request, $id)
    {
        $developer = \App\Apps\Appstore\Models\MarketDeveloper::find($id);
        if (!$developer) {
            return response()->json(ApiResponse::error(50006, '开发者不存在'));
        }

        $result = $this->withdrawalService->getDeveloperWithdrawals($id, $request->all());

        return response()->json($result);
    }

    /**
     * 管理员 - 提现申请列表
     */
    public function adminList(Request $request)
    {
        $result = $this->withdrawalService->getWithdrawalList($request->all());

        return response()->json($result);
    }

    /**
     * 管理员 - 审核通过
     */
    public function approve($id)
    {
        $reviewerId = auth('admin')->id();
        $result = $this->withdrawalService->approve((int) $id, $reviewerId);

        return response()->json($result);
    }

    /**
     * 管理员 - 审核拒绝
     */
    public function reject(Request $request, $id)
    {
        $request->validate([
            'review_remark' => 'required|string|max:500',
        ]);

        $reviewerId = auth('admin')->id();
        $result = $this->withdrawalService->reject((int) $id, $reviewerId, $request->input('review_remark'));

        return response()->json($result);
    }

    /**
     * 管理员 - 标记已转账
     */
    public function transfer(Request $request, $id)
    {
        $request->validate([
            'transfer_no' => 'required|string|max:128',
        ]);

        $result = $this->withdrawalService->markTransferred((int) $id, $request->input('transfer_no'));

        return response()->json($result);
    }
}
