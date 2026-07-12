<?php

namespace App\Apps\Onlinepay\Services;

use App\Apps\Onlinepay\Events\RefundCompleted;
use App\Apps\Onlinepay\Gateways\GatewayFactory;
use App\Apps\Onlinepay\Models\PayOrder;
use App\Apps\Onlinepay\Models\PayRefund;
use App\Models\ConfigItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;

class RefundService
{
    public function createRefund(array $data): array
    {
        $reviewEnabled = $this->isReviewEnabled();

        return DB::transaction(function () use ($data, $reviewEnabled) {
            $order = PayOrder::lockForUpdate()->find($data['order_id']);

            if (! $order) {
                return ['success' => false, 'message' => '订单不存在'];
            }

            if (! in_array($order->status, [1, 4, 5])) {
                return ['success' => false, 'message' => '订单状态不允许退款'];
            }

            $totalRefunded = PayRefund::where('order_id', $order->id)
                ->whereIn('status', [0, 1, 2])
                ->sum('refund_amount');

            $remainingAmount = bcsub((string) $order->real_amount, (string) $totalRefunded, 2);

            if (bccomp((string) $data['refund_amount'], $remainingAmount, 2) > 0) {
                return ['success' => false, 'message' => '退款金额超出可退余额'];
            }

            $refundNo = 'RFD'.date('YmdHis').mt_rand(1000, 9999);

            if ($reviewEnabled) {
                $refund = PayRefund::create([
                    'refund_no' => $refundNo,
                    'out_refund_no' => $data['out_refund_no'] ?? null,
                    'order_id' => $order->id,
                    'channel' => $order->channel,
                    'refund_amount' => $data['refund_amount'],
                    'total_amount' => $order->real_amount ?? $order->amount,
                    'reason' => $data['reason'] ?? null,
                    'status' => 0,
                ]);

                $this->updateOrderRefundStatus($order, $data['refund_amount']);

                return [
                    'success' => true,
                    'refund_no' => $refund->refund_no,
                    'message' => '退款申请已提交，等待审核',
                ];
            }

            return $this->executeRefund($order, $refundNo, $data);
        });
    }

    public function approveRefund(int $refundId, string $reviewRemark = ''): array
    {
        return DB::transaction(function () use ($refundId, $reviewRemark) {
            $refund = PayRefund::lockForUpdate()->find($refundId);

            if (! $refund) {
                return ['success' => false, 'message' => '退款单不存在'];
            }

            if ($refund->status !== 0) {
                return ['success' => false, 'message' => '当前状态不允许审核'];
            }

            $order = PayOrder::lockForUpdate()->find($refund->order_id);

            if (! $order || ! in_array($order->status, [1, 4, 5])) {
                $refund->update(['status' => 3, 'channel_error_msg' => '订单状态已变更，无法退款']);
                return ['success' => false, 'message' => '订单状态已变更，无法退款'];
            }

            $result = $this->executeRefund($order, $refund->refund_no, [
                'refund_amount' => $refund->refund_amount,
                'reason' => $refund->reason ?? '退款',
                'out_refund_no' => $refund->out_refund_no,
            ]);

            if ($result['success']) {
                $refund->update([
                    'status' => PayRefund::where('refund_no', $refund->refund_no)->value('status'),
                    'channel_refund_no' => PayRefund::where('refund_no', $refund->refund_no)->value('channel_refund_no'),
                    'review_remark' => $reviewRemark,
                ]);
            } else {
                $refund->update([
                    'status' => 3,
                    'channel_error_msg' => $result['message'] ?? '退款失败',
                    'review_remark' => $reviewRemark,
                ]);
            }

            return $result;
        });
    }

    public function rejectRefund(int $refundId, string $reviewRemark = ''): array
    {
        $refund = PayRefund::find($refundId);

        if (! $refund) {
            return ['success' => false, 'message' => '退款单不存在'];
        }

        if ($refund->status !== 0) {
            return ['success' => false, 'message' => '当前状态不允许操作'];
        }

        $refund->update([
            'status' => 4,
            'review_remark' => $reviewRemark,
        ]);

        $order = $refund->order;
        if ($order && in_array($order->status, [5, 4])) {
            $this->updateOrderRefundStatus($order);
        }

        return ['success' => true, 'message' => '退款申请已拒绝'];
    }

    public function syncRefundStatus(int $refundId): array
    {
        $refund = PayRefund::find($refundId);

        if (! $refund) {
            return ['success' => false, 'message' => '退款单不存在'];
        }

        if (! in_array($refund->status, [1])) {
            return ['success' => false, 'message' => '当前状态不需要同步'];
        }

        $channelConfig = app(PayService::class)->getChannelConfig($refund->channel);

        if (! $channelConfig) {
            return ['success' => false, 'message' => '渠道配置不存在'];
        }

        try {
            $gateway = GatewayFactory::make($refund->channel);
            $result = $gateway->queryRefund($refund->refund_no, $channelConfig);

            if (! $result['success']) {
                return ['success' => false, 'message' => '查询退款状态失败：'.($result['message'] ?? '')];
            }

            $gatewayStatus = $result['status'] ?? 'processing';

            if ($gatewayStatus === 'success') {
                $this->markRefundSuccess($refund);

                return ['success' => true, 'message' => '退款已完成'];
            }

            if ($gatewayStatus === 'failed' || $gatewayStatus === 'closed') {
                $refund->update([
                    'status' => 3,
                    'channel_error_msg' => $result['message'] ?? '退款失败',
                ]);

                return ['success' => true, 'message' => '退款已失败'];
            }

            return ['success' => true, 'message' => '退款处理中'];
        } catch (\Throwable $e) {
            Log::error('同步退款状态异常', ['refund_no' => $refund->refund_no, 'error' => $e->getMessage()]);

            return ['success' => false, 'message' => '同步状态异常'];
        }
    }

    public function handleRefundCallback(string $refundNo, string $status, ?string $channelRefundNo = null): void
    {
        $refund = PayRefund::where('refund_no', $refundNo)->first();

        if (! $refund || $refund->status !== 1) {
            return;
        }

        DB::transaction(function () use ($refund, $status, $channelRefundNo) {
            $refund->refresh();

            if ($refund->status !== 1) {
                return;
            }

            if ($status === 'success') {
                $this->markRefundSuccess($refund, $channelRefundNo);
            } elseif ($status === 'failed' || $status === 'closed') {
                $refund->update(['status' => 3]);

                $order = $refund->order;
                if ($order && in_array($order->status, [5, 4])) {
                    $this->updateOrderRefundStatus($order);
                }
            }
        });
    }

    public function queryRefund(string $refundNo): array
    {
        $refund = PayRefund::where('refund_no', $refundNo)->first();

        if (! $refund) {
            return ['success' => false, 'message' => '退款单不存在'];
        }

        return [
            'success' => true,
            'refund' => [
                'refund_no' => $refund->refund_no,
                'order_id' => $refund->order_id,
                'channel' => $refund->channel,
                'refund_amount' => $refund->refund_amount,
                'total_amount' => $refund->total_amount,
                'reason' => $refund->reason,
                'status' => $refund->status,
                'review_remark' => $refund->review_remark,
                'refunded_at' => $refund->refunded_at,
                'create_time' => $refund->create_time,
            ],
        ];
    }

    private function executeRefund(PayOrder $order, string $refundNo, array $data): array
    {
        $channelConfig = app(PayService::class)->getChannelConfig($order->channel);

        if (! $channelConfig) {
            return ['success' => false, 'message' => '渠道配置不存在'];
        }

        $gateway = GatewayFactory::make($order->channel);

        $gatewayResult = $gateway->refund([
            'order_no' => $order->out_trade_no,
            'refund_no' => $refundNo,
            'refund_amount' => $data['refund_amount'],
            'total_amount' => $order->real_amount ?? $order->amount,
            'reason' => $data['reason'] ?? '退款',
            'notify_url' => $channelConfig['notify_url'] ?? '',
        ], $channelConfig);

        $refundStatus = $gatewayResult['refund_status'] ?? 'processing';
        $initialStatus = $gatewayResult['success']
            ? ($refundStatus === 'success' ? 2 : 1)
            : 3;

        $refund = PayRefund::updateOrCreate(
            ['refund_no' => $refundNo],
            [
                'out_refund_no' => $data['out_refund_no'] ?? null,
                'order_id' => $order->id,
                'channel' => $order->channel,
                'refund_amount' => $data['refund_amount'],
                'total_amount' => $order->real_amount ?? $order->amount,
                'reason' => $data['reason'] ?? null,
                'channel_refund_no' => $gatewayResult['channel_refund_no'] ?? null,
                'channel_error_code' => ! $gatewayResult['success'] ? ($gatewayResult['error_code'] ?? null) : null,
                'channel_error_msg' => ! $gatewayResult['success'] ? ($gatewayResult['error'] ?? null) : null,
                'status' => $initialStatus,
                'refunded_at' => $initialStatus === 2 ? now() : null,
            ]
        );

        if ($initialStatus === 2) {
            $this->updateOrderRefundStatus($order, $data['refund_amount']);
            Event::dispatch(new RefundCompleted($refund));
        } elseif ($initialStatus === 1) {
            $this->updateOrderRefundStatus($order, $data['refund_amount']);
        }

        return [
            'success' => $gatewayResult['success'],
            'refund_no' => $refund->refund_no,
            'message' => $gatewayResult['success']
                ? ($initialStatus === 2 ? '退款成功' : '退款申请已提交，等待渠道处理')
                : ($gatewayResult['error'] ?? '退款失败'),
        ];
    }

    private function markRefundSuccess(PayRefund $refund, ?string $channelRefundNo = null): void
    {
        $updateData = [
            'status' => 2,
            'refunded_at' => now(),
        ];

        if ($channelRefundNo) {
            $updateData['channel_refund_no'] = $channelRefundNo;
        }

        $refund->update($updateData);

        $order = $refund->order;
        if ($order) {
            $this->updateOrderRefundStatus($order, 0);
        }

        Event::dispatch(new RefundCompleted($refund));
    }

    private function updateOrderRefundStatus(PayOrder $order, float $additionalRefund = 0): void
    {
        $refundedTotal = PayRefund::where('order_id', $order->id)
            ->whereIn('status', [1, 2])
            ->sum('refund_amount');

        if ($additionalRefund > 0) {
            $refundedTotal = bcadd((string) $refundedTotal, (string) $additionalRefund, 2);
        }

        $hasProcessing = PayRefund::where('order_id', $order->id)
            ->whereIn('status', [0, 1])
            ->exists();

        if (bccomp((string) $refundedTotal, (string) $order->real_amount, 2) >= 0) {
            $newStatus = $hasProcessing ? 5 : 3;
        } else {
            $newStatus = $hasProcessing ? 5 : 4;
        }

        $order->update(['status' => $newStatus]);
    }

    private function isReviewEnabled(): bool
    {
        $item = ConfigItem::where('code', 'app_onlinepay_refund_review_enabled')->first();

        return $item && $item->value === '1';
    }
}
