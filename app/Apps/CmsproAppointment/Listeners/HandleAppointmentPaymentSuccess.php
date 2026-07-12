<?php

namespace App\Apps\CmsproAppointment\Listeners;

use App\Apps\CmsproAppointment\Models\Appointment;
use App\Apps\CmsproAppointment\Services\AppointmentService;
use App\Apps\Onlinepay\Events\OrderPaid;
use Illuminate\Support\Facades\Log;

class HandleAppointmentPaymentSuccess
{
    /**
     * 处理支付成功事件
     *
     * 更新预约的pay_status和paid_at，自动确认预约
     */
    public function handle(OrderPaid $event): void
    {
        $order = $event->order;

        // 查找关联的预约记录
        $appointment = Appointment::where('order_no', $order->out_trade_no)
            ->orWhere('pay_order_no', $order->order_no)
            ->first();

        if (!$appointment) {
            Log::info('支付成功事件：未找到关联预约', [
                'out_trade_no' => $order->out_trade_no,
                'order_no' => $order->order_no,
            ]);
            return;
        }

        // 已处理则跳过（幂等）
        if ($appointment->pay_status === Appointment::PAY_STATUS_PAID) {
            return;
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

            Log::info('预约支付成功处理完成', [
                'appointment_id' => $appointment->id,
                'order_no' => $appointment->order_no,
            ]);
        } catch (\Throwable $e) {
            Log::error('处理预约支付成功事件异常', [
                'appointment_id' => $appointment->id,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
