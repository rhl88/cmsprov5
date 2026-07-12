<?php

namespace App\Apps\Payclient\Services;

use App\Apps\Payclient\Models\PayClientRefund;

class RefundService
{
    public function __construct(
        private PaymentClientService $clientService,
        private ConfigService $configService,
    ) {}

    public function createRefund(array $data): array
    {
        $result = $this->clientService->createRefund($data);

        $refund = PayClientRefund::create([
            'out_refund_no' => $data['out_refund_no'],
            'refund_no' => $result['data']['refund_no'] ?? '',
            'out_trade_no' => $data['out_trade_no'],
            'refund_amount' => $data['refund_amount'],
            'total_amount' => $data['total_amount'] ?? null,
            'reason' => $data['reason'] ?? '',
            'status' => PayClientRefund::STATUS_PROCESSING,
        ]);

        return [
            'success' => $result['success'],
            'data' => array_merge($result['data'], ['local_refund' => $refund]),
            'message' => $result['message'],
        ];
    }

    public function queryRefund(string $outRefundNo): array
    {
        $result = $this->clientService->queryRefund($outRefundNo);

        if ($result['success']) {
            $localRefund = PayClientRefund::where('out_refund_no', $outRefundNo)->first();
            if ($localRefund) {
                $this->updateLocalRefund($localRefund, $result['data']);
            }
        }

        return $result;
    }

    public function listRefunds(array $filters = []): array
    {
        $query = PayClientRefund::query();

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (!empty($filters['out_trade_no'])) {
            $query->where('out_trade_no', $filters['out_trade_no']);
        }

        $query->orderBy('id', 'desc');

        $perPage = $filters['per_page'] ?? 15;

        $result = $query->paginate($perPage)->toArray();

        $items = $result['data'] ?? [];
        $this->syncPendingRefundStatuses($items);

        return $result;
    }

    public function updateLocalRefund(PayClientRefund $refund, array $serverData): void
    {
        $updateData = [];

        $fieldMap = [
            'refund_no' => 'refund_no',
            'out_trade_no' => 'out_trade_no',
            'refund_amount' => 'refund_amount',
            'total_amount' => 'total_amount',
            'reason' => 'reason',
        ];

        foreach ($fieldMap as $serverKey => $localKey) {
            if (array_key_exists($serverKey, $serverData) && $serverData[$serverKey] !== null) {
                $updateData[$localKey] = $serverData[$serverKey];
            }
        }

        if (isset($serverData['status'])) {
            $updateData['status'] = (int) $serverData['status'];
        }

        if (isset($serverData['refunded_at'])) {
            $updateData['refunded_at'] = $serverData['refunded_at'];
        }

        if (!empty($updateData)) {
            $refund->update($updateData);
        }
    }

    private function syncPendingRefundStatuses(array &$items): void
    {
        $pendingItems = array_filter($items, fn($item) => ($item['status'] ?? 0) === PayClientRefund::STATUS_PROCESSING);

        if (empty($pendingItems)) {
            return;
        }

        foreach ($pendingItems as &$item) {
            try {
                $result = $this->clientService->queryRefund($item['out_refund_no']);

                if ($result['success'] && !empty($result['data'])) {
                    $localRefund = PayClientRefund::where('out_refund_no', $item['out_refund_no'])->first();
                    if ($localRefund) {
                        $this->updateLocalRefund($localRefund, $result['data']);
                        $item['status'] = $localRefund->fresh()->status;
                        $item['refunded_at'] = $localRefund->fresh()->refunded_at?->format('Y-m-d H:i:s');
                    }
                }
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Payclient RefundService: 同步退款状态失败', [
                    'out_refund_no' => $item['out_refund_no'],
                    'error' => $e->getMessage(),
                ]);
            }
        }
    }
}
