<?php

namespace App\Apps\CmsproAppointment\Controllers\Admin;

use App\Apps\CmsproAppointment\Models\Appointment;
use App\Apps\CmsproAppointment\Models\AppointmentLog;
use App\Apps\Onlinepay\Models\PayOrder;
use App\Apps\Onlinepay\Services\RefundService;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;

class AppointmentController extends Controller
{
    public function index(Request $request)
    {
        $query = Appointment::with(['patient', 'doctor', 'department', 'institution']);

        if (isset($request->status) && $request->status !== '') {
            $query->where('status', $request->status);
        }

        if (isset($request->pay_status) && $request->pay_status !== '') {
            $query->where('pay_status', $request->pay_status);
        }

        if (isset($request->institution_id) && $request->institution_id !== '') {
            $query->where('institution_id', $request->institution_id);
        }

        if (isset($request->doctor_id) && $request->doctor_id !== '') {
            $query->where('doctor_id', $request->doctor_id);
        }

        if (isset($request->department_id) && $request->department_id !== '') {
            $query->where('department_id', $request->department_id);
        }

        if (isset($request->appointment_date_start) && $request->appointment_date_start !== '') {
            $query->where('appointment_date', '>=', $request->appointment_date_start);
        }

        if (isset($request->appointment_date_end) && $request->appointment_date_end !== '') {
            $query->where('appointment_date', '<=', $request->appointment_date_end);
        }

        if (isset($request->keyword) && $request->keyword !== '') {
            $keyword = $request->keyword;
            $query->where(function ($q) use ($keyword) {
                $q->where('order_no', 'like', "%{$keyword}%")
                  ->orWhereHas('patient', function ($pq) use ($keyword) {
                      $pq->where('name', 'like', "%{$keyword}%")
                        ->orWhere('phone', 'like', "%{$keyword}%");
                  });
            });
        }

        $perPage = $request->per_page ?? 20;
        $items = $query->orderBy('id', 'desc')->paginate($perPage);

        return response()->json(ApiResponse::paginate($items));
    }

    public function show(int $id)
    {
        $appointment = Appointment::with([
            'patient', 'doctor', 'department', 'institution',
            'logs', 'visits',
        ])->find($id);

        if (!$appointment) {
            return response()->json(ApiResponse::error(40401, '预约不存在'));
        }

        return response()->json(ApiResponse::success($appointment));
    }

    public function confirm(int $id)
    {
        $appointment = Appointment::find($id);
        if (!$appointment) {
            return response()->json(ApiResponse::error(40401, '预约不存在'));
        }

        if ($appointment->status !== Appointment::STATUS_PENDING) {
            return response()->json(ApiResponse::error(40001, '当前状态不允许确认'));
        }

        return DB::transaction(function () use ($appointment) {
            $oldStatus = $appointment->status;
            $appointment->update([
                'status' => Appointment::STATUS_CONFIRMED,
                'confirmed_at' => now()->format('Y-m-d H:i:s'),
            ]);

            AppointmentLog::create([
                'appointment_id' => $appointment->id,
                'action' => 'confirm',
                'old_status' => $oldStatus,
                'new_status' => Appointment::STATUS_CONFIRMED,
                'operator_id' => auth()->id(),
                'operator_type' => 'admin',
                'remark' => '后台确认预约',
            ]);

            return response()->json(ApiResponse::success($appointment, '确认成功'));
        });
    }

    public function cancel(Request $request, int $id)
    {
        $appointment = Appointment::find($id);
        if (!$appointment) {
            return response()->json(ApiResponse::error(40401, '预约不存在'));
        }

        if (!in_array($appointment->status, [
            Appointment::STATUS_PENDING,
            Appointment::STATUS_CONFIRMED,
        ])) {
            return response()->json(ApiResponse::error(40001, '当前状态不允许取消'));
        }

        $data = $request->validate([
            'cancel_reason' => 'nullable|string|max:200',
        ]);

        return DB::transaction(function () use ($appointment, $data) {
            $oldStatus = $appointment->status;
            $appointment->update([
                'status' => Appointment::STATUS_CANCELLED,
                'cancelled_at' => now()->format('Y-m-d H:i:s'),
                'cancel_reason' => $data['cancel_reason'] ?? '后台取消',
            ]);

            AppointmentLog::create([
                'appointment_id' => $appointment->id,
                'action' => 'cancel',
                'old_status' => $oldStatus,
                'new_status' => Appointment::STATUS_CANCELLED,
                'operator_id' => auth()->id(),
                'operator_type' => 'admin',
                'remark' => $data['cancel_reason'] ?? '后台取消',
            ]);

            return response()->json(ApiResponse::success($appointment, '取消成功'));
        });
    }

    public function arrive(int $id)
    {
        $appointment = Appointment::find($id);
        if (!$appointment) {
            return response()->json(ApiResponse::error(40401, '预约不存在'));
        }

        if ($appointment->status !== Appointment::STATUS_CONFIRMED) {
            return response()->json(ApiResponse::error(40001, '当前状态不允许到诊'));
        }

        return DB::transaction(function () use ($appointment) {
            $oldStatus = $appointment->status;
            $appointment->update(['status' => Appointment::STATUS_ARRIVED]);

            AppointmentLog::create([
                'appointment_id' => $appointment->id,
                'action' => 'arrive',
                'old_status' => $oldStatus,
                'new_status' => Appointment::STATUS_ARRIVED,
                'operator_id' => auth()->id(),
                'operator_type' => 'admin',
                'remark' => '后台确认到诊',
            ]);

            return response()->json(ApiResponse::success($appointment, '到诊确认成功'));
        });
    }

    public function updateStatus(Request $request, int $id)
    {
        $appointment = Appointment::find($id);
        if (!$appointment) {
            return response()->json(ApiResponse::error(40401, '预约不存在'));
        }

        $data = $request->validate([
            'status' => 'required|integer|in:0,1,2,3,4,5,6,7',
            'remark' => 'nullable|string|max:200',
        ]);

        return DB::transaction(function () use ($appointment, $data) {
            $oldStatus = $appointment->status;
            $appointment->update(['status' => $data['status']]);

            AppointmentLog::create([
                'appointment_id' => $appointment->id,
                'action' => 'update_status',
                'old_status' => $oldStatus,
                'new_status' => $data['status'],
                'operator_id' => auth()->id(),
                'operator_type' => 'admin',
                'remark' => $data['remark'] ?? '后台更新状态',
            ]);

            return response()->json(ApiResponse::success($appointment, '状态更新成功'));
        });
    }

    /**
     * 退款操作（仅限在线支付且已支付的预约）
     */
    public function refund(Request $request, int $id)
    {
        $appointment = Appointment::find($id);
        if (!$appointment) {
            return response()->json(ApiResponse::error(40401, '预约不存在'));
        }

        // 仅已支付的在线支付订单可退款
        if ($appointment->pay_status !== Appointment::PAY_STATUS_PAID) {
            return response()->json(ApiResponse::error(40001, '当前支付状态不允许退款'));
        }

        $data = $request->validate([
            'refund_reason' => 'required|string|max:500',
        ]);

        // 通过 pay_order_no 查找支付订单
        $payOrder = PayOrder::where('out_trade_no', $appointment->pay_order_no)->first();
        if (!$payOrder) {
            return response()->json(ApiResponse::error(40401, '关联支付订单不存在'));
        }

        try {
            $refundService = new RefundService();
            $result = $refundService->createRefund([
                'order_id' => $payOrder->id,
                'refund_amount' => $appointment->consultation_fee,
                'reason' => $data['refund_reason'],
            ]);

            // 记录退款操作日志
            AppointmentLog::create([
                'appointment_id' => $appointment->id,
                'action' => 'refund',
                'old_status' => $appointment->status,
                'new_status' => $appointment->status,
                'operator_id' => auth()->id(),
                'operator_type' => 'admin',
                'remark' => '后台发起退款，原因：' . $data['refund_reason'],
            ]);

            return response()->json(ApiResponse::success($result, '退款申请已提交'));
        } catch (\Throwable $e) {
            return response()->json(ApiResponse::error(50001, '退款操作失败：' . $e->getMessage()));
        }
    }
}
