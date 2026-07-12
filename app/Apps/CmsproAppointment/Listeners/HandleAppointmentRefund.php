<?php

namespace App\Apps\CmsproAppointment\Listeners;

use App\Apps\CmsproAppointment\Models\Appointment;
use App\Apps\Onlinepay\Events\RefundCompleted;
use Illuminate\Support\Facades\Log;

class HandleAppointmentRefund
{
    /**
     * 处理退款完成事件
     *
     * 更新预约的pay_status为已退款
     */
    public function handle(RefundCompleted $event): void
    {
        $refund = $event->refund;

        // 通过退款单关联的支付订单查找预约
        $payOrder = $refund->order ?? null;
        if (!$payOrder) {
            Log::warning('退款完成事件：退款单无关联支付订单', [
                'refund_no' => $refund->refund_no,
            ]);
            return;
        }

        $appointment = Appointment::where('order_no', $payOrder->out_trade_no)
            ->orWhere('pay_order_no', $payOrder->order_no)
            ->first();

        if (!$appointment) {
            Log::info('退款完成事件：未找到关联预约', [
                'out_trade_no' => $payOrder->out_trade_no,
                'order_no' => $payOrder->order_no,
            ]);
            return;
        }

        // 已退款则跳过（幂等）
        if ($appointment->pay_status === Appointment::PAY_STATUS_REFUNDED) {
            return;
        }

        try {
            $appointment->update([
                'pay_status' => Appointment::PAY_STATUS_REFUNDED,
            ]);

            Log::info('预约退款处理完成', [
                'appointment_id' => $appointment->id,
                'order_no' => $appointment->order_no,
                'refund_no' => $refund->refund_no,
            ]);
        } catch (\Throwable $e) {
            Log::error('处理预约退款事件异常', [
                'appointment_id' => $appointment->id,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
