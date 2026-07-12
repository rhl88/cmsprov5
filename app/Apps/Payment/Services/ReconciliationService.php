<?php

namespace App\Apps\Payment\Services;

use App\Apps\Payment\Gateways\GatewayFactory;
use App\Apps\Payment\Models\PayChannelConfig;
use App\Apps\Payment\Models\PayOrder;
use App\Apps\Payment\Models\PayReconciliation;
use App\Apps\Payment\Models\PayReconciliationDetail;
use App\Apps\Payment\Models\PayReconciliationDiff;

class ReconciliationService
{
    public function createBatch(int $projectId, int $channelId, string $date): PayReconciliation
    {
        $batchNo = 'REC' . date('YmdHis') . mt_rand(1000, 9999);

        $reconciliation = PayReconciliation::create([
            'batch_no' => $batchNo,
            'project_id' => $projectId,
            'channel_id' => $channelId,
            'reconcile_date' => $date,
            'total_count' => 0,
            'match_count' => 0,
            'diff_count' => 0,
            'total_amount' => 0,
            'match_amount' => 0,
            'status' => 0,
        ]);

        $localOrders = PayOrder::where('project_id', $projectId)
            ->where('channel_id', $channelId)
            ->whereIn('status', [1, 3, 4])
            ->whereDate('paid_at', $date)
            ->get();

        $channelBills = $this->fetchChannelBills($channelId, $date);

        $channelBillMap = collect($channelBills)->keyBy('order_no');

        $matchCount = 0;
        $diffCount = 0;
        $totalAmount = 0;
        $matchAmount = 0;

        foreach ($localOrders as $order) {
            $totalAmount += $order->real_amount ?? $order->amount;

            $channelBill = $channelBillMap->get($order->order_no);

            $detail = PayReconciliationDetail::create([
                'reconciliation_id' => $reconciliation->id,
                'order_no' => $order->order_no,
                'local_amount' => $order->real_amount ?? $order->amount,
                'channel_amount' => $channelBill['amount'] ?? null,
                'status' => 0,
            ]);

            if ($channelBill) {
                $localAmt = (float) ($order->real_amount ?? $order->amount);
                $channelAmt = (float) $channelBill['amount'];

                if (abs($localAmt - $channelAmt) < 0.01) {
                    $detail->update(['status' => 1]);
                    $matchCount++;
                    $matchAmount += $localAmt;
                } else {
                    $detail->update(['status' => 2]);

                    PayReconciliationDiff::create([
                        'reconciliation_id' => $reconciliation->id,
                        'detail_id' => $detail->id,
                        'type' => 1,
                        'local_amount' => $localAmt,
                        'channel_amount' => $channelAmt,
                    ]);

                    $diffCount++;
                }
            } else {
                $detail->update(['status' => 2]);

                PayReconciliationDiff::create([
                    'reconciliation_id' => $reconciliation->id,
                    'detail_id' => $detail->id,
                    'type' => 2,
                    'local_amount' => $order->real_amount ?? $order->amount,
                    'channel_amount' => null,
                ]);

                $diffCount++;
            }
        }

        foreach ($channelBills as $bill) {
            $exists = $localOrders->first(fn($o) => $o->order_no === ($bill['order_no'] ?? ''));

            if (!$exists) {
                $detail = PayReconciliationDetail::create([
                    'reconciliation_id' => $reconciliation->id,
                    'order_no' => $bill['order_no'] ?? '',
                    'local_amount' => 0,
                    'channel_amount' => $bill['amount'] ?? 0,
                    'status' => 2,
                ]);

                PayReconciliationDiff::create([
                    'reconciliation_id' => $reconciliation->id,
                    'detail_id' => $detail->id,
                    'type' => 3,
                    'local_amount' => 0,
                    'channel_amount' => $bill['amount'] ?? 0,
                ]);

                $diffCount++;
            }
        }

        $finalStatus = $diffCount > 0 ? 2 : 1;

        $reconciliation->update([
            'total_count' => $localOrders->count(),
            'match_count' => $matchCount,
            'diff_count' => $diffCount,
            'total_amount' => $totalAmount,
            'match_amount' => $matchAmount,
            'status' => $finalStatus,
        ]);

        return $reconciliation->fresh();
    }

    public function handleDiff(int $diffId, array $data): PayReconciliationDiff
    {
        $diff = PayReconciliationDiff::findOrFail($diffId);

        $diff->update([
            'handle_result' => $data['handle_result'],
            'handler_id' => $data['handler_id'] ?? null,
            'handled_at' => now(),
        ]);

        return $diff->fresh();
    }

    private function fetchChannelBills(int $channelId, string $date): array
    {
        $channelConfig = PayChannelConfig::where('channel_id', $channelId)
            ->first();

        if (!$channelConfig) {
            return [];
        }

        try {
            $decryptedConfig = app(EncryptionService::class)->decrypt($channelConfig->config);
            $channel = $channelConfig->channel;

            if (!$channel) {
                return [];
            }

            $gateway = GatewayFactory::make($channel->code);

            if (method_exists($gateway, 'queryBill')) {
                $result = $gateway->queryBill($date, $decryptedConfig);
                return $result['bills'] ?? [];
            }
        } catch (\Throwable $e) {
        }

        return [];
    }
}
