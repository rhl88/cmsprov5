<?php

namespace App\Apps\Appstore\Services;

use App\Apps\Appstore\Models\MarketDeveloper;
use App\Apps\Appstore\Models\MarketWithdrawal;
use App\Http\Responses\ApiResponse;
use Illuminate\Support\Facades\DB;

class WithdrawalService
{
    /**
     * 获取最低提现金额
     */
    public function getMinWithdrawAmount(): string
    {
        $item = \App\Models\ConfigItem::where('code', 'app_appstore_min_withdraw_amount')->first();

        return $item ? $item->value : '100';
    }

    /**
     * 申请提现
     */
    public function createWithdrawal(int $developerId, float $amount): array
    {
        $developer = MarketDeveloper::find($developerId);
        if (!$developer) {
            return ApiResponse::error(50006, '开发者不存在');
        }

        if (empty($developer->withdraw_account_type) || empty($developer->withdraw_account_name) || empty($developer->withdraw_account_no)) {
            return ApiResponse::error(50007, '请先完善提现账户信息');
        }

        if ($developer->withdraw_account_type === 'bank' && empty($developer->withdraw_bank_name)) {
            return ApiResponse::error(50007, '银行卡提现需填写开户银行');
        }

        $minAmount = $this->getMinWithdrawAmount();
        if (bccomp((string) $amount, $minAmount, 2) < 0) {
            return ApiResponse::error(50007, "最低提现金额为 ¥{$minAmount}");
        }

        if (bccomp((string) $amount, (string) $developer->balance, 2) > 0) {
            return ApiResponse::error(50007, '提现金额不能超过可用余额');
        }

        return DB::transaction(function () use ($developer, $amount) {
            $developer = MarketDeveloper::lockForUpdate()->find($developer->id);
            $developer->balance = bcsub((string) $developer->balance, (string) $amount, 2);
            $developer->save();

            $withdrawal = MarketWithdrawal::create([
                'developer_id' => $developer->id,
                'amount' => $amount,
                'account_type' => $developer->withdraw_account_type,
                'account_name' => $developer->withdraw_account_name,
                'account_no' => $developer->withdraw_account_no,
                'bank_name' => $developer->withdraw_bank_name,
                'bank_branch' => $developer->withdraw_bank_branch,
                'status' => 0,
            ]);

            return ApiResponse::success($withdrawal, '提现申请已提交，等待审核');
        });
    }

    /**
     * 审核通过
     */
    public function approve(int $id, int $reviewerId): array
    {
        $withdrawal = MarketWithdrawal::find($id);
        if (!$withdrawal) {
            return ApiResponse::error(50006, '提现记录不存在');
        }

        if ($withdrawal->status !== 0) {
            return ApiResponse::error(50007, '当前状态不允许审核');
        }

        $withdrawal->update([
            'status' => 1,
            'reviewer_id' => $reviewerId,
            'review_time' => now(),
        ]);

        return ApiResponse::success($withdrawal, '审核已通过');
    }

    /**
     * 审核拒绝
     */
    public function reject(int $id, int $reviewerId, string $remark): array
    {
        $withdrawal = MarketWithdrawal::find($id);
        if (!$withdrawal) {
            return ApiResponse::error(50006, '提现记录不存在');
        }

        if ($withdrawal->status !== 0) {
            return ApiResponse::error(50007, '当前状态不允许审核');
        }

        return DB::transaction(function () use ($withdrawal, $reviewerId, $remark) {
            $withdrawal->update([
                'status' => 2,
                'reviewer_id' => $reviewerId,
                'review_time' => now(),
                'review_remark' => $remark,
            ]);

            $developer = MarketDeveloper::lockForUpdate()->find($withdrawal->developer_id);
            if ($developer) {
                $developer->balance = bcadd((string) $developer->balance, (string) $withdrawal->amount, 2);
                $developer->save();
            }

            return ApiResponse::success($withdrawal, '已拒绝提现申请');
        });
    }

    /**
     * 标记已转账
     */
    public function markTransferred(int $id, string $transferNo): array
    {
        $withdrawal = MarketWithdrawal::find($id);
        if (!$withdrawal) {
            return ApiResponse::error(50006, '提现记录不存在');
        }

        if ($withdrawal->status !== 1) {
            return ApiResponse::error(50007, '仅已通过的申请可标记转账');
        }

        return DB::transaction(function () use ($withdrawal, $transferNo) {
            $withdrawal->update([
                'status' => 3,
                'transfer_no' => $transferNo,
                'transfer_time' => now(),
            ]);

            $developer = MarketDeveloper::lockForUpdate()->find($withdrawal->developer_id);
            if ($developer) {
                $developer->total_withdrawn = bcadd((string) $developer->total_withdrawn, (string) $withdrawal->amount, 2);
                $developer->save();
            }

            return ApiResponse::success($withdrawal, '已标记转账完成');
        });
    }

    /**
     * 获取提现列表（管理员视角）
     */
    public function getWithdrawalList(array $params = []): array
    {
        $query = MarketWithdrawal::with('developer')->orderBy('id', 'desc');

        if (isset($params['status']) && $params['status'] !== '') {
            $query->where('status', intval($params['status']));
        }

        if (!empty($params['keyword'])) {
            $query->whereHas('developer', function ($q) use ($params) {
                $q->where('username', 'like', "%{$params['keyword']}%")
                    ->orWhere('real_name', 'like', "%{$params['keyword']}%")
                    ->orWhere('company', 'like', "%{$params['keyword']}%");
            });
        }

        $perPage = intval($params['limit'] ?? $params['per_page'] ?? 15);
        $page = intval($params['page'] ?? 1);
        $paginator = $query->paginate($perPage, ['*'], 'page', $page);

        return ApiResponse::paginate($paginator);
    }

    /**
     * 获取开发者提现列表
     */
    public function getDeveloperWithdrawals(int $developerId, array $params = []): array
    {
        $query = MarketWithdrawal::where('developer_id', $developerId)
            ->orderBy('id', 'desc');

        $perPage = intval($params['per_page'] ?? $params['limit'] ?? 15);
        $page = intval($params['page'] ?? 1);
        $paginator = $query->paginate($perPage, ['*'], 'page', $page);

        return ApiResponse::paginate($paginator);
    }

    /**
     * 获取开发者提现账户信息
     */
    public function getWithdrawalAccount(int $developerId): array
    {
        $developer = MarketDeveloper::find($developerId);
        if (!$developer) {
            return ApiResponse::error(50006, '开发者不存在');
        }

        return ApiResponse::success([
            'account_type' => $developer->withdraw_account_type,
            'account_name' => $developer->withdraw_account_name,
            'account_no' => $developer->withdraw_account_no,
            'bank_name' => $developer->withdraw_bank_name,
            'bank_branch' => $developer->withdraw_bank_branch,
        ]);
    }

    /**
     * 更新开发者提现账户信息
     */
    public function updateWithdrawalAccount(int $developerId, array $data): array
    {
        $developer = MarketDeveloper::find($developerId);
        if (!$developer) {
            return ApiResponse::error(50006, '开发者不存在');
        }

        $updateData = [];
        $fields = ['withdraw_account_type', 'withdraw_account_name', 'withdraw_account_no', 'withdraw_bank_name', 'withdraw_bank_branch'];
        foreach ($fields as $field) {
            if (array_key_exists($field, $data)) {
                $updateData[$field] = $data[$field];
            }
        }

        $developer->update($updateData);

        return ApiResponse::success(null, '提现账户信息已更新');
    }
}
