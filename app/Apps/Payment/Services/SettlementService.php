<?php

namespace App\Apps\Payment\Services;

use App\Apps\Payment\Models\PayProject;
use App\Apps\Payment\Models\PayWithdrawal;
use Illuminate\Support\Facades\DB;

class SettlementService
{
    public function __construct(
        private EncryptionService $encryptionService,
    ) {}

    public function calculateFee(float $amount, PayProject $project): float
    {
        if ($project->fee_type === 1) {
            return round((float) $project->fixed_fee, 2);
        }

        return round($amount * (float) $project->fee_rate, 2);
    }

    public function calculateSettlement(float $amount, PayProject $project): array
    {
        $feeAmount = $this->calculateFee($amount, $project);
        $settlementAmount = round($amount - $feeAmount, 2);

        if ($settlementAmount < 0) {
            $settlementAmount = 0;
        }

        return [
            'fee_amount' => $feeAmount,
            'settlement_amount' => $settlementAmount,
        ];
    }

    public function addSettlement(PayProject $project, float $settlementAmount): void
    {
        $project->increment('total_settlement', $settlementAmount);
        $project->increment('available_balance', $settlementAmount);
    }

    public function getBalance(int $projectId): array
    {
        $project = PayProject::findOrFail($projectId);

        return [
            'total_settlement' => (float) $project->total_settlement,
            'total_withdrawn' => (float) $project->total_withdrawn,
            'available_balance' => (float) $project->available_balance,
            'fee_rate' => (float) $project->fee_rate,
            'fee_type' => (int) $project->fee_type,
            'fixed_fee' => (float) $project->fixed_fee,
        ];
    }

    public function getBankInfo(int $projectId): array
    {
        $project = PayProject::findOrFail($projectId);

        $bankAccount = '';
        if (!empty($project->bank_account)) {
            try {
                $bankAccount = $this->encryptionService->decryptString($project->bank_account);
            } catch (\Throwable $e) {
                $bankAccount = $project->bank_account;
            }
        }

        return [
            'bank_name' => $project->bank_name ?? '',
            'bank_branch' => $project->bank_branch ?? '',
            'bank_account' => $bankAccount,
            'bank_holder' => $project->bank_holder ?? '',
        ];
    }

    public function saveBankInfo(int $projectId, array $data): array
    {
        $project = PayProject::findOrFail($projectId);

        $updateData = [];
        if (isset($data['bank_name'])) {
            $updateData['bank_name'] = $data['bank_name'];
        }
        if (isset($data['bank_branch'])) {
            $updateData['bank_branch'] = $data['bank_branch'];
        }
        if (isset($data['bank_account'])) {
            $updateData['bank_account'] = $this->encryptionService->encryptString($data['bank_account']);
        }
        if (isset($data['bank_holder'])) {
            $updateData['bank_holder'] = $data['bank_holder'];
        }

        if (!empty($updateData)) {
            $project->update($updateData);
        }

        return $this->getBankInfo($projectId);
    }

    public function createWithdrawal(int $projectId, float $amount): PayWithdrawal
    {
        $project = PayProject::findOrFail($projectId);

        if ($amount <= 0) {
            throw new \RuntimeException('提现金额必须大于0');
        }

        if ($amount > (float) $project->available_balance) {
            throw new \RuntimeException('可提现余额不足');
        }

        $bankInfo = $this->getBankInfo($projectId);
        if (empty($bankInfo['bank_name']) || empty($bankInfo['bank_account']) || empty($bankInfo['bank_holder'])) {
            throw new \RuntimeException('请先配置收款银行信息');
        }

        return DB::transaction(function () use ($project, $amount, $bankInfo) {
            $project->decrement('available_balance', $amount);

            $withdrawalNo = 'WD' . date('YmdHis') . str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

            $feeAmount = 0;
            $realAmount = round($amount - $feeAmount, 2);

            return PayWithdrawal::create([
                'withdrawal_no' => $withdrawalNo,
                'project_id' => $project->id,
                'amount' => $amount,
                'fee_amount' => $feeAmount,
                'real_amount' => $realAmount,
                'bank_name' => $bankInfo['bank_name'],
                'bank_branch' => $bankInfo['bank_branch'],
                'bank_account' => $this->encryptionService->encryptString($bankInfo['bank_account']),
                'bank_holder' => $bankInfo['bank_holder'],
                'status' => PayWithdrawal::STATUS_PENDING,
            ]);
        });
    }

    public function approve(int $id, string $remark = ''): PayWithdrawal
    {
        $withdrawal = PayWithdrawal::findOrFail($id);

        if ($withdrawal->status !== PayWithdrawal::STATUS_PENDING) {
            throw new \RuntimeException('该提现申请已处理，无法重复审核');
        }

        $withdrawal->update([
            'status' => PayWithdrawal::STATUS_APPROVED,
            'review_remark' => $remark,
            'reviewed_at' => now(),
        ]);

        return $withdrawal->fresh();
    }

    public function reject(int $id, string $remark = ''): PayWithdrawal
    {
        $withdrawal = PayWithdrawal::findOrFail($id);

        if ($withdrawal->status !== PayWithdrawal::STATUS_PENDING) {
            throw new \RuntimeException('该提现申请已处理，无法重复审核');
        }

        return DB::transaction(function () use ($withdrawal, $remark) {
            $withdrawal->update([
                'status' => PayWithdrawal::STATUS_REJECTED,
                'review_remark' => $remark,
                'reviewed_at' => now(),
            ]);

            $project = $withdrawal->project;
            $project->increment('available_balance', $withdrawal->amount);

            return $withdrawal->fresh();
        });
    }

    public function markTransferred(int $id): PayWithdrawal
    {
        $withdrawal = PayWithdrawal::findOrFail($id);

        if ($withdrawal->status !== PayWithdrawal::STATUS_APPROVED) {
            throw new \RuntimeException('只有审核通过的提现申请才能标记打款');
        }

        return DB::transaction(function () use ($withdrawal) {
            $withdrawal->update([
                'status' => PayWithdrawal::STATUS_TRANSFERRED,
                'transferred_at' => now(),
            ]);

            $project = $withdrawal->project;
            $project->increment('total_withdrawn', $withdrawal->amount);

            return $withdrawal->fresh();
        });
    }

    public function listWithdrawals(array $filters = []): array
    {
        $query = PayWithdrawal::with('project:id,name,code');

        if (isset($filters['project_id']) && $filters['project_id'] > 0) {
            $query->where('project_id', $filters['project_id']);
        }

        if (isset($filters['status']) && $filters['status'] !== '') {
            $query->where('status', $filters['status']);
        }

        $query->orderBy('id', 'desc');

        $perPage = $filters['per_page'] ?? 15;

        return $query->paginate($perPage)->toArray();
    }
}
