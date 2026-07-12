<?php

namespace App\Apps\Payclient\Services;

use App\Apps\Payclient\Models\PayClientNotifyLog;
use App\Apps\Payclient\Models\PayClientOrder;
use App\Apps\Payclient\Models\PayClientRefund;
use App\Apps\Payclient\Models\PayClientWithdrawal;
use Illuminate\Support\Facades\Log;

class NotifyHandlerService
{
    public function __construct(
        private ConfigService $configService,
    ) {}

    public function verifySignature(array $data): bool
    {
        $sign = $data['sign'] ?? '';

        if (empty($sign)) {
            Log::warning('Payclient NotifyHandler: 签名为空', ['data_keys' => array_keys($data)]);
            return false;
        }

        $credentials = $this->configService->getCredentials();

        if (empty($credentials['app_secret'])) {
            Log::error('Payclient NotifyHandler: app_secret 未配置');
            return false;
        }

        $clientService = app(PaymentClientService::class);
        $computedSign = $clientService->generateSignature($data, $credentials['app_secret']);

        $isValid = hash_equals($computedSign, $sign);

        if (!$isValid) {
            Log::warning('Payclient NotifyHandler: 签名验证失败', [
                'received_sign' => substr($sign, 0, 20) . '...',
                'expected_sign' => substr($computedSign, 0, 20) . '...',
            ]);
        }

        return $isValid;
    }

    public function handle(array $data): array
    {
        Log::info('Payclient NotifyHandler: 开始处理通知', [
            'type' => $data['type'] ?? '(空)',
            'order_no' => $data['order_no'] ?? '(空)',
            'out_trade_no' => $data['out_trade_no'] ?? '(空)',
            'all_keys' => array_keys($data),
        ]);

        $notifyLog = PayClientNotifyLog::create([
            'type' => $data['type'] ?? '',
            'order_no' => $data['order_no'] ?? '',
            'out_trade_no' => $data['out_trade_no'] ?? '',
            'content' => $data,
            'status' => 0,
        ]);

        try {
            if (!$this->verifySignature($data)) {
                Log::warning('Payclient NotifyHandler: 签名验证失败，拒绝处理', [
                    'log_id' => $notifyLog->id,
                ]);
                $notifyLog->update(['status' => 2, 'response' => '签名验证失败']);
                return [
                    'success' => false,
                    'message' => '签名验证失败',
                ];
            }

            Log::info('Payclient NotifyHandler: 签名验证通过', ['log_id' => $notifyLog->id]);

            $type = $data['type'] ?? '';

            switch ($type) {
                case 'payment':
                    $this->handlePaymentNotify($data);
                    break;
                case 'refund':
                    $this->handleRefundNotify($data);
                    break;
                case 'order_closed':
                    $this->handleOrderClosedNotify($data);
                    break;
                case 'withdrawal':
                    $this->handleWithdrawalNotify($data);
                    break;
                default:
                    Log::warning('Payclient NotifyHandler: 未知通知类型', ['type' => $type]);
                    $notifyLog->update(['status' => 2, 'response' => "未知通知类型: {$type}"]);
                    return [
                        'success' => false,
                        'message' => "未知通知类型: {$type}",
                    ];
            }

            $notifyLog->update(['status' => 1]);

            Log::info('Payclient NotifyHandler: 通知处理成功', [
                'log_id' => $notifyLog->id,
                'type' => $type,
            ]);

            return [
                'success' => true,
                'message' => '处理成功',
            ];
        } catch (\Throwable $e) {
            Log::error('Payclient NotifyHandler: 通知处理异常', [
                'type' => $data['type'] ?? '',
                'error' => $e->getMessage(),
                'file' => $e->getFile() . ':' . $e->getLine(),
            ]);

            $notifyLog->update([
                'status' => 2,
                'response' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'message' => '处理异常：' . $e->getMessage(),
            ];
        }
    }

    public function handlePaymentNotify(array $data): void
    {
        $outTradeNo = $data['out_trade_no'] ?? '';

        Log::info('Payclient NotifyHandler: 处理支付通知', [
            'out_trade_no' => $outTradeNo,
            'real_amount' => $data['real_amount'] ?? null,
            'paid_at' => $data['paid_at'] ?? null,
        ]);

        $order = PayClientOrder::where('out_trade_no', $outTradeNo)->first();

        if (!$order) {
            Log::error('Payclient NotifyHandler: 支付通知 - 订单不存在', [
                'out_trade_no' => $outTradeNo,
            ]);
            throw new \RuntimeException("订单不存在: {$outTradeNo}");
        }

        Log::info('Payclient NotifyHandler: 订单已找到，准备更新状态', [
            'order_id' => $order->id,
            'current_status' => $order->status,
            'new_status' => PayClientOrder::STATUS_PAID,
        ]);

        $order->update([
            'status' => PayClientOrder::STATUS_PAID,
            'real_amount' => $data['real_amount'] ?? $order->real_amount,
            'fee_amount' => $data['fee_amount'] ?? 0,
            'settlement_amount' => $data['settlement_amount'] ?? $data['real_amount'] ?? $order->real_amount,
            'paid_at' => $data['paid_at'] ?? now(),
        ]);

        Log::info('Payclient NotifyHandler: 订单状态已更新为已支付', [
            'order_id' => $order->id,
            'new_status' => $order->fresh()->status,
        ]);

        $this->rechargeToFinance($order);
    }

    public function handleRefundNotify(array $data): void
    {
        $outRefundNo = $data['out_refund_no'] ?? '';

        Log::info('Payclient NotifyHandler: 处理退款通知', [
            'out_refund_no' => $outRefundNo,
            'refund_status' => $data['refund_status'] ?? '',
        ]);

        $refund = PayClientRefund::where('out_refund_no', $outRefundNo)->first();

        if (!$refund) {
            Log::error('Payclient NotifyHandler: 退款通知 - 记录不存在', ['out_refund_no' => $outRefundNo]);
            throw new \RuntimeException("退款记录不存在: {$outRefundNo}");
        }

        $status = ($data['refund_status'] ?? '') === 'SUCCESS'
            ? PayClientRefund::STATUS_SUCCESS
            : PayClientRefund::STATUS_FAILED;

        $refund->update([
            'status' => $status,
            'refunded_at' => $status === PayClientRefund::STATUS_SUCCESS
                ? ($data['refunded_at'] ?? now())
                : null,
        ]);

        Log::info('Payclient NotifyHandler: 退款状态已更新', [
            'out_refund_no' => $outRefundNo,
            'status' => $status,
        ]);

        if ($status === PayClientRefund::STATUS_SUCCESS) {
            $order = PayClientOrder::where('out_trade_no', $refund->out_trade_no)->first();
            if ($order) {
                $refundAmount = (float) ($data['refund_amount'] ?? $refund->refund_amount);
                $orderAmount = (float) $order->amount;

                if ($refundAmount >= $orderAmount) {
                    $order->update(['status' => PayClientOrder::STATUS_FULL_REFUND]);
                } else {
                    $order->update(['status' => PayClientOrder::STATUS_PARTIAL_REFUND]);
                }
            }
        }
    }

    public function handleOrderClosedNotify(array $data): void
    {
        $outTradeNo = $data['out_trade_no'] ?? '';

        Log::info('Payclient NotifyHandler: 处理订单关闭通知', ['out_trade_no' => $outTradeNo]);

        $order = PayClientOrder::where('out_trade_no', $outTradeNo)->first();

        if (!$order) {
            Log::error('Payclient NotifyHandler: 关闭通知 - 订单不存在', ['out_trade_no' => $outTradeNo]);
            throw new \RuntimeException("订单不存在: {$outTradeNo}");
        }

        $order->update(['status' => PayClientOrder::STATUS_CLOSED]);

        Log::info('Payclient NotifyHandler: 订单已关闭', ['out_trade_no' => $outTradeNo]);
    }

    public function handleWithdrawalNotify(array $data): void
    {
        $withdrawalNo = $data['withdrawal_no'] ?? '';

        Log::info('Payclient NotifyHandler: 处理提现通知', [
            'withdrawal_no' => $withdrawalNo,
            'status' => $data['status'] ?? '',
        ]);

        $withdrawal = PayClientWithdrawal::where('withdrawal_no', $withdrawalNo)->first();

        if (!$withdrawal) {
            Log::info('Payclient NotifyHandler: 提现记录不存在，创建新记录', [
                'withdrawal_no' => $withdrawalNo,
            ]);

            $withdrawal = PayClientWithdrawal::create([
                'withdrawal_no' => $withdrawalNo,
                'amount' => (float) ($data['amount'] ?? 0),
                'fee_amount' => (float) ($data['fee_amount'] ?? 0),
                'real_amount' => (float) ($data['real_amount'] ?? 0),
                'status' => (int) ($data['status'] ?? 0),
                'review_remark' => $data['review_remark'] ?? '',
            ]);
        } else {
            $withdrawal->update([
                'status' => (int) ($data['status'] ?? $withdrawal->status),
                'review_remark' => $data['review_remark'] ?? $withdrawal->review_remark,
            ]);
        }

        Log::info('Payclient NotifyHandler: 提现状态已更新', [
            'withdrawal_no' => $withdrawalNo,
            'status' => $withdrawal->fresh()->status,
        ]);
    }

    private function rechargeToFinance(PayClientOrder $order): void
    {
        if (empty($order->currency_type_id) || empty($order->user_id)) {
            Log::info('Payclient NotifyHandler: 跳过充值到资金账户（缺少 user_id 或 currency_type_id）', [
                'out_trade_no' => $order->out_trade_no,
            ]);
            return;
        }

        try {
            if (!$this->configService->checkDependencies()) {
                $missing = implode('、', $this->configService->getMissingDependencies());
                Log::error('Payclient NotifyHandler: 充值到资金账户失败，依赖应用未启用', [
                    'out_trade_no' => $order->out_trade_no,
                    'missing' => $missing,
                ]);
                return;
            }

            $lockKey = 'payclient:recharge_lock:' . $order->out_trade_no;
            if (!\Illuminate\Support\Facades\Cache::add($lockKey, 1, 60)) {
                Log::warning('Payclient NotifyHandler: 充值到资金账户跳过（并发锁已存在）', [
                    'out_trade_no' => $order->out_trade_no,
                ]);
                return;
            }

            $accountService = app(\App\Apps\Finance\Services\AccountService::class);
            $accountService->recharge(
                $order->user_id,
                $order->currency_type_id,
                (float) ($order->settlement_amount ?? $order->real_amount ?? $order->amount),
                'payclient.recharge',
                $order->out_trade_no,
                '聚合支付充值，订单号：' . $order->out_trade_no
            );

            Log::info('Payclient NotifyHandler: 充值到资金账户成功', [
                'out_trade_no' => $order->out_trade_no,
                'user_id' => $order->user_id,
                'settlement_amount' => $order->settlement_amount ?? $order->real_amount ?? $order->amount,
            ]);
        } catch (\Throwable $e) {
            Log::error('Payclient NotifyHandler: 充值到资金账户异常', [
                'out_trade_no' => $order->out_trade_no,
                'user_id' => $order->user_id,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
