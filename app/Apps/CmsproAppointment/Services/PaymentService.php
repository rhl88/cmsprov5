<?php

namespace App\Apps\CmsproAppointment\Services;

use App\Apps\CmsproAppointment\Models\Appointment;
use App\Models\ConfigItem;
use Illuminate\Support\Facades\Log;

class PaymentService
{
    /**
     * 是否开启在线支付
     */
    public function isPaymentEnabled(): bool
    {
        if (!class_exists(\App\Apps\Onlinepay\Services\PayService::class)) {
            return false;
        }

        $enabled = ConfigItem::where('code', 'app_cmspro_appointment_payment_enabled')->value('value');

        return $enabled === '1';
    }

    /**
     * 是否开启余额支付
     */
    public function isBalancePaymentEnabled(): bool
    {
        if (!class_exists(\App\Apps\Finance\Services\AccountService::class)) {
            return false;
        }

        $enabled = ConfigItem::where('code', 'app_cmspro_appointment_balance_payment_enabled')->value('value');

        return $enabled === '1';
    }

    /**
     * 创建支付订单
     */
    public function createPaymentOrder(Appointment $appointment): array
    {
        if (!$this->isPaymentEnabled()) {
            return ['success' => false, 'message' => '在线支付未开启'];
        }

        if (!class_exists(\App\Apps\Onlinepay\Services\PayService::class)) {
            return ['success' => false, 'message' => '支付服务不可用'];
        }

        try {
            $payService = app(\App\Apps\Onlinepay\Services\PayService::class);

            $channel = $this->getPaymentChannel();
            $result = $payService->createOrder([
                'out_trade_no' => $appointment->order_no,
                'channel' => $channel,
                'amount' => $appointment->consultation_fee,
                'subject' => '预约挂号 - ' . $appointment->order_no,
                'body' => '预约挂号诊金支付',
                'pay_method' => 'native',
                'user_id' => $appointment->user_id,
                'user_type' => 'user',
                'type' => 'appointment',
            ]);

            if ($result['success']) {
                // 更新预约支付订单号
                $appointment->update([
                    'pay_status' => Appointment::PAY_STATUS_PENDING,
                    'pay_order_no' => $result['order_no'],
                ]);

                return [
                    'success' => true,
                    'order_no' => $result['order_no'],
                    'pay_url' => $result['pay_url'] ?? null,
                    'qr_code' => $result['qr_code'] ?? null,
                ];
            }

            return ['success' => false, 'message' => $result['message'] ?? '创建支付订单失败'];
        } catch (\Throwable $e) {
            Log::error('创建预约支付订单失败', [
                'appointment_id' => $appointment->id,
                'order_no' => $appointment->order_no,
                'error' => $e->getMessage(),
            ]);
            return ['success' => false, 'message' => '创建支付订单异常'];
        }
    }

    /**
     * 使用余额支付诊金
     *
     * @param Appointment $appointment 预约记录
     * @return array 支付结果
     */
    public function payWithBalance(Appointment $appointment): array
    {
        if (!$this->isBalancePaymentEnabled()) {
            return ['success' => false, 'message' => '余额支付未开启'];
        }

        if (!class_exists(\App\Apps\Finance\Services\AccountService::class)) {
            return ['success' => false, 'message' => '财务服务不可用'];
        }

        if ($appointment->consultation_fee <= 0) {
            return ['success' => false, 'message' => '无需支付'];
        }

        if ($appointment->pay_status === Appointment::PAY_STATUS_PAID) {
            return ['success' => false, 'message' => '已支付'];
        }

        try {
            $accountService = app(\App\Apps\Finance\Services\AccountService::class);

            // 获取人民币资金类型ID
            $currencyTypeId = $this->getCurrencyTypeId();
            if (!$currencyTypeId) {
                return ['success' => false, 'message' => '资金类型配置异常'];
            }

            // 扣减余额
            $accountService->deduct(
                $appointment->user_id,
                $currencyTypeId,
                (float) $appointment->consultation_fee,
                'cmspro.appointment.payment',
                (string) $appointment->id,
                "预约挂号诊金支付，订单号：{$appointment->order_no}"
            );

            // 更新支付状态
            $appointment->update([
                'pay_status' => Appointment::PAY_STATUS_PAID,
                'paid_at' => now()->format('Y-m-d H:i:s'),
            ]);

            return ['success' => true, 'message' => '余额支付成功'];
        } catch (\RuntimeException $e) {
            if (str_contains($e->getMessage(), '余额不足')) {
                return ['success' => false, 'message' => '余额不足'];
            }
            Log::error('预约余额支付失败', [
                'appointment_id' => $appointment->id,
                'error' => $e->getMessage(),
            ]);
            return ['success' => false, 'message' => $e->getMessage()];
        } catch (\Throwable $e) {
            Log::error('预约余额支付异常', [
                'appointment_id' => $appointment->id,
                'error' => $e->getMessage(),
            ]);
            return ['success' => false, 'message' => '余额支付异常'];
        }
    }

    /**
     * 处理支付成功
     */
    public function handlePaymentSuccess(string $orderNo): bool
    {
        $appointment = Appointment::where('order_no', $orderNo)
            ->orWhere('pay_order_no', $orderNo)
            ->first();

        if (!$appointment) {
            Log::warning('支付成功回调：预约记录不存在', ['order_no' => $orderNo]);
            return false;
        }

        if ($appointment->pay_status === Appointment::PAY_STATUS_PAID) {
            return true; // 已处理，幂等返回
        }

        try {
            $appointment->update([
                'pay_status' => Appointment::PAY_STATUS_PAID,
                'paid_at' => now()->format('Y-m-d H:i:s'),
            ]);

            // 支付成功后自动确认预约
            if ($appointment->status === Appointment::STATUS_PENDING) {
                $appointment->update([
                    'status' => Appointment::STATUS_CONFIRMED,
                    'confirmed_at' => now()->format('Y-m-d H:i:s'),
                ]);

                app(AppointmentService::class)->logAction(
                    $appointment->id,
                    'auto_confirm',
                    Appointment::STATUS_PENDING,
                    Appointment::STATUS_CONFIRMED,
                    0,
                    'system',
                    '支付成功自动确认'
                );
            }

            return true;
        } catch (\Throwable $e) {
            Log::error('处理预约支付成功失败', [
                'appointment_id' => $appointment->id,
                'order_no' => $orderNo,
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }

    /**
     * 预约退款
     */
    public function refundAppointment(Appointment $appointment): array
    {
        if ($appointment->pay_status !== Appointment::PAY_STATUS_PAID) {
            return ['success' => false, 'message' => '预约未支付，无需退款'];
        }

        if ($appointment->consultation_fee <= 0) {
            return ['success' => false, 'message' => '退款金额为零'];
        }

        // 优先尝试余额退款（如果支付方式是余额）
        $balanceRefund = $this->refundToBalance($appointment);
        if ($balanceRefund !== null) {
            return $balanceRefund;
        }

        // 在线支付退款
        if (!class_exists(\App\Apps\Onlinepay\Services\RefundService::class)) {
            return ['success' => false, 'message' => '退款服务不可用'];
        }

        try {
            $refundService = app(\App\Apps\Onlinepay\Services\RefundService::class);

            $result = $refundService->createRefund([
                'order_id' => $this->getPayOrderId($appointment),
                'refund_amount' => $appointment->consultation_fee,
                'reason' => '预约取消退款',
                'out_refund_no' => 'RFD_' . $appointment->order_no,
            ]);

            if ($result['success']) {
                $appointment->update([
                    'pay_status' => Appointment::PAY_STATUS_REFUNDED,
                ]);

                return ['success' => true, 'message' => $result['message'] ?? '退款已提交'];
            }

            return ['success' => false, 'message' => $result['message'] ?? '退款失败'];
        } catch (\Throwable $e) {
            Log::error('预约退款异常', [
                'appointment_id' => $appointment->id,
                'order_no' => $appointment->order_no,
                'error' => $e->getMessage(),
            ]);
            return ['success' => false, 'message' => '退款处理异常'];
        }
    }

    /**
     * 余额退款（将诊金退回用户余额）
     *
     * @param Appointment $appointment
     * @return array|null 返回null表示非余额支付，需走在线退款
     */
    private function refundToBalance(Appointment $appointment): ?array
    {
        if (!$this->isBalancePaymentEnabled()) {
            return null;
        }

        if (!class_exists(\App\Apps\Finance\Services\AccountService::class)) {
            return null;
        }

        // 判断是否为余额支付（无在线支付订单号）
        if (!empty($appointment->pay_order_no)) {
            return null; // 有在线支付订单号，走在线退款
        }

        try {
            $accountService = app(\App\Apps\Finance\Services\AccountService::class);
            $currencyTypeId = $this->getCurrencyTypeId();
            if (!$currencyTypeId) {
                return null;
            }

            $accountService->recharge(
                $appointment->user_id,
                $currencyTypeId,
                (float) $appointment->consultation_fee,
                'cmspro.appointment.refund',
                (string) $appointment->id,
                "预约取消退款，订单号：{$appointment->order_no}"
            );

            $appointment->update([
                'pay_status' => Appointment::PAY_STATUS_REFUNDED,
            ]);

            return ['success' => true, 'message' => '退款已退回余额'];
        } catch (\Throwable $e) {
            Log::error('预约余额退款异常', [
                'appointment_id' => $appointment->id,
                'error' => $e->getMessage(),
            ]);
            return ['success' => false, 'message' => '余额退款异常'];
        }
    }

    /**
     * 获取支付渠道
     */
    private function getPaymentChannel(): string
    {
        $channel = ConfigItem::where('code', 'app_cmspro_appointment_payment_channel')->value('value');

        return $channel ?: 'wechat';
    }

    /**
     * 获取支付订单ID
     */
    private function getPayOrderId(Appointment $appointment): ?int
    {
        if (!class_exists(\App\Apps\Onlinepay\Models\PayOrder::class)) {
            return null;
        }

        $payOrder = \App\Apps\Onlinepay\Models\PayOrder::where('out_trade_no', $appointment->order_no)
            ->orWhere('order_no', $appointment->pay_order_no)
            ->first();

        return $payOrder ? $payOrder->id : null;
    }

    /**
     * 获取人民币资金类型ID
     */
    private function getCurrencyTypeId(): ?int
    {
        if (!class_exists(\App\Apps\Finance\Models\CurrencyType::class)) {
            return null;
        }

        $cnyType = \App\Apps\Finance\Models\CurrencyType::where('code', 'cny')->where('status', 1)->first();

        return $cnyType ? $cnyType->id : null;
    }
}
