<?php

namespace App\Apps\CmsproAppointment\Controllers\Api;

use App\Apps\CmsproAppointment\Models\Appointment;
use App\Apps\CmsproAppointment\Models\AppointmentLog;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PaymentApiController extends Controller
{
    /**
     * 支付回调处理
     * 由 Onlinepay 应用的事件监听器调用，此处提供备用接口
     */
    public function paymentCallback(Request $request)
    {
        $validated = $request->validate([
            'order_no' => 'required|string',
            'pay_order_no' => 'required|string',
            'paid_at' => 'nullable|string',
        ]);

        $appointment = Appointment::where('order_no', $validated['order_no'])
            ->where('pay_status', Appointment::PAY_STATUS_PENDING)
            ->first();

        if (!$appointment) {
            return response()->json(ApiResponse::error(404, '预约订单不存在或已支付'));
        }

        try {
            DB::beginTransaction();

            $paidAt = $validated['paid_at'] ?? now()->format('Y-m-d H:i:s');
            if (is_string($paidAt)) {
                try {
                    $paidAt = \Carbon\Carbon::parse($paidAt)->format('Y-m-d H:i:s');
                } catch (\Throwable $e) {
                    $paidAt = now()->format('Y-m-d H:i:s');
                }
            }

            $appointment->update([
                'pay_status' => Appointment::PAY_STATUS_PAID,
                'pay_order_no' => $validated['pay_order_no'],
                'paid_at' => $paidAt,
                'status' => Appointment::STATUS_CONFIRMED,
                'confirmed_at' => now()->format('Y-m-d H:i:s'),
            ]);

            AppointmentLog::create([
                'appointment_id' => $appointment->id,
                'action' => 'pay',
                'old_status' => Appointment::STATUS_PENDING,
                'new_status' => Appointment::STATUS_CONFIRMED,
                'operator_id' => 0,
                'operator_type' => 'system',
                'remark' => '支付成功，自动确认',
            ]);

            DB::commit();

            Log::info('预约支付回调处理成功', ['order_no' => $validated['order_no']]);

            return response()->json(ApiResponse::success(null, '支付回调处理成功'));
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('预约支付回调处理失败', ['order_no' => $validated['order_no'], 'error' => $e->getMessage()]);
            return response()->json(ApiResponse::error(500, '支付回调处理失败'));
        }
    }

    /**
     * 退款回调处理
     */
    public function refundCallback(Request $request)
    {
        $validated = $request->validate([
            'order_no' => 'required|string',
        ]);

        $appointment = Appointment::where('order_no', $validated['order_no'])
            ->where('pay_status', Appointment::PAY_STATUS_PAID)
            ->first();

        if (!$appointment) {
            return response()->json(ApiResponse::error(404, '预约订单不存在或未支付'));
        }

        try {
            DB::beginTransaction();

            $appointment->update([
                'pay_status' => Appointment::PAY_STATUS_REFUNDED,
            ]);

            AppointmentLog::create([
                'appointment_id' => $appointment->id,
                'action' => 'refund',
                'old_status' => $appointment->status,
                'new_status' => $appointment->status,
                'operator_id' => 0,
                'operator_type' => 'system',
                'remark' => '退款成功',
            ]);

            DB::commit();

            return response()->json(ApiResponse::success(null, '退款回调处理成功'));
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json(ApiResponse::error(500, '退款回调处理失败'));
        }
    }
}
