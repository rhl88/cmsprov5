<?php

namespace App\Apps\Payclient\Services;

use App\Apps\Payclient\Models\PayClientWithdrawal;
use Illuminate\Support\Facades\Log;

class SettlementService
{
    public function __construct(
        private PaymentClientService $clientService,
        private ConfigService $configService,
    ) {}

    public function getBalance(): array
    {
        $result = $this->clientService->getSettlementBalance();

        if ($result['success']) {
            $data = $result['data'];
            if (isset($data['fee_rate'])) {
                $this->configService->set('fee_rate', (string) $data['fee_rate']);
            }
            if (isset($data['fee_type'])) {
                $this->configService->set('fee_type', (string) $data['fee_type']);
            }
            if (isset($data['fixed_fee'])) {
                $this->configService->set('fixed_fee', (string) $data['fixed_fee']);
            }
        }

        return $result;
    }

    public function createWithdrawal(float $amount): array
    {
        if ($amount <= 0) {
            return [
                'success' => false,
                'data' => [],
                'message' => '提现金额必须大于0',
            ];
        }

        $result = $this->clientService->createWithdrawal($amount);

        if ($result['success']) {
            $data = $result['data'];
            PayClientWithdrawal::create([
                'withdrawal_no' => $data['withdrawal_no'] ?? '',
                'amount' => $amount,
                'fee_amount' => $data['fee_amount'] ?? 0,
                'real_amount' => $data['real_amount'] ?? $amount,
                'status' => PayClientWithdrawal::STATUS_PENDING,
            ]);

            Log::info('Payclient SettlementService: 提现申请已创建', [
                'withdrawal_no' => $data['withdrawal_no'] ?? '',
                'amount' => $amount,
            ]);
        }

        return $result;
    }

    public function listWithdrawals(array $filters = []): array
    {
        $query = PayClientWithdrawal::query();

        if (!empty($filters['status']) || $filters['status'] === '0' || $filters['status'] === 0) {
            $query->where('status', (int) $filters['status']);
        }

        $query->orderBy('id', 'desc');

        $perPage = $filters['per_page'] ?? 15;

        return $query->paginate($perPage)->toArray();
    }

    public function getBankInfo(): array
    {
        return $this->clientService->getBankInfo();
    }

    public function saveBankInfo(array $data): array
    {
        $result = $this->clientService->saveBankInfo($data);

        if ($result['success']) {
            Log::info('Payclient SettlementService: 银行信息已保存到服务端');
        }

        return $result;
    }
}
