<?php

namespace App\Apps\Payment\Services;

use App\Apps\Payment\Gateways\GatewayFactory;
use App\Apps\Payment\Models\PayChannelConfig;
use App\Apps\Payment\Models\PayOrder;
use App\Apps\Payment\Models\PayOrderLog;
use App\Apps\Payment\Models\PayProject;
use App\Apps\Payment\Models\PayProjectRefundRule;
use App\Apps\Payment\Models\PayRefund;
use App\Apps\Payment\Models\PayRefundLog;

class RefundService
{
    public function createRefund(array $data, PayProject $project): array
    {
        $order = PayOrder::where('out_trade_no', $data['out_trade_no'])
            ->where('project_id', $project->id)
            ->whereIn('status', [1, 4])
            ->first();

        if (!$order) {
            return ['success' => false, 'message' => '订单不存在或状态不允许退款'];
        }

        $totalRefunded = PayRefund::where('order_id', $order->id)
            ->where('status', 1)
            ->sum('refund_amount');

        if ($totalRefunded + $data['refund_amount'] > $order->amount) {
            return ['success' => false, 'message' => '退款金额超出可退余额'];
        }

        $refundRule = PayProjectRefundRule::where('project_id', $project->id)->first();

        if ($refundRule) {
            if (!$refundRule->partial_refund && $data['refund_amount'] < $order->amount) {
                return ['success' => false, 'message' => '该项目不支持部分退款'];
            }

            if ($refundRule->max_refund_days > 0) {
                $paidAt = $order->paid_at;
                if ($paidAt && $paidAt->diffInDays(now()) > $refundRule->max_refund_days) {
                    return ['success' => false, 'message' => '已超过最大退款天数'];
                }
            }

            if ($refundRule->require_review) {
                return ['success' => false, 'message' => '该退款需人工审核', 'need_review' => true];
            }
        }

        $existingRefund = PayRefund::where('out_refund_no', $data['out_refund_no'])
            ->where('project_id', $project->id)
            ->first();

        if ($existingRefund) {
            return ['success' => false, 'message' => '商户退款号已存在'];
        }

        $refundNo = config('apps.payment.order_prefix', 'PAY')
            . 'R'
            . date('YmdHis')
            . mt_rand(1000, 9999);

        $channel = $order->channel;
        $gatewayResult = [];

        if ($channel) {
            $channelConfig = PayChannelConfig::where('channel_id', $channel->id)
                ->first();

            if ($channelConfig) {
                $decryptedConfig = app(EncryptionService::class)->decrypt($channelConfig->config);
                $gateway = GatewayFactory::make($channel->code);

                $gatewayResult = $gateway->refund([
                    'order_no' => $order->out_trade_no,
                    'refund_no' => $refundNo,
                    'total_amount' => $order->amount,
                    'refund_amount' => $data['refund_amount'],
                    'reason' => $data['reason'] ?? '',
                ], $decryptedConfig);
            }
        }

        $refund = PayRefund::create([
            'refund_no' => $refundNo,
            'out_refund_no' => $data['out_refund_no'] ?? null,
            'order_id' => $order->id,
            'project_id' => $project->id,
            'channel_id' => $order->channel_id,
            'refund_amount' => $data['refund_amount'],
            'total_amount' => $order->amount,
            'reason' => $data['reason'] ?? null,
            'channel_refund_no' => $gatewayResult['channel_refund_no'] ?? null,
            'status' => 0,
        ]);

        PayRefundLog::create([
            'refund_id' => $refund->id,
            'from_status' => 0,
            'to_status' => 0,
            'action' => 'create',
            'remark' => '创建退款申请',
        ]);

        $isFullRefund = ($totalRefunded + $data['refund_amount']) >= $order->amount;
        $newOrderStatus = $isFullRefund ? 3 : 4;

        $order->update(['status' => $newOrderStatus]);

        PayOrderLog::create([
            'order_id' => $order->id,
            'from_status' => $order->getOriginal('status'),
            'to_status' => $newOrderStatus,
            'action' => 'refund_create',
            'remark' => $isFullRefund ? '全额退款' : '部分退款',
        ]);

        return [
            'success' => true,
            'refund_no' => $refund->refund_no,
            'status' => $refund->status,
        ];
    }

    public function queryRefund(string $outRefundNo, PayProject $project): array
    {
        $refund = PayRefund::where('out_refund_no', $outRefundNo)
            ->where('project_id', $project->id)
            ->first();

        if (!$refund) {
            return ['success' => false, 'message' => '退款记录不存在'];
        }

        return [
            'success' => true,
            'refund' => [
                'refund_no' => $refund->refund_no,
                'out_refund_no' => $refund->out_refund_no,
                'refund_amount' => $refund->refund_amount,
                'total_amount' => $refund->total_amount,
                'reason' => $refund->reason,
                'status' => $refund->status,
                'refunded_at' => $refund->refunded_at?->toDateTimeString(),
                'create_time' => $refund->create_time?->toDateTimeString(),
            ],
        ];
    }
}
