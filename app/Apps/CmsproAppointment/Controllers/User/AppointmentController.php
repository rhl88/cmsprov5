<?php

namespace App\Apps\CmsproAppointment\Controllers\User;

use App\Apps\CmsproAppointment\Models\Appointment;
use App\Apps\CmsproAppointment\Models\AppointmentLog;
use App\Apps\CmsproAppointment\Models\Hold;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AppointmentController extends Controller
{
    /**
     * 创建预约
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'patient_id' => 'required|integer',
            'doctor_id' => 'required|integer',
            'department_id' => 'required|integer',
            'institution_id' => 'required|integer',
            'appointment_date' => 'required|date',
            'time_slot_start' => 'required',
            'time_slot_end' => 'required',
            'hold_token' => 'nullable|string',
            'consult_content' => 'nullable|string|max:500',
            'remark' => 'nullable|string|max:200',
        ]);

        $userId = auth()->id();

        // 验证号源预占
        if (!empty($validated['hold_token'])) {
            $hold = Hold::where('hold_token', $validated['hold_token'])
                ->where('user_id', $userId)
                ->where('status', Hold::STATUS_HOLDING)
                ->first();
            if (!$hold) {
                return response()->json(ApiResponse::error(400, '号源预占已失效，请重新选择'));
            }
        }

        // 检查同一时段是否已有预约
        $exists = Appointment::where('user_id', $userId)
            ->where('doctor_id', $validated['doctor_id'])
            ->where('appointment_date', $validated['appointment_date'])
            ->where('time_slot_start', $validated['time_slot_start'])
            ->whereIn('status', Appointment::VALID_STATUSES)
            ->exists();
        if ($exists) {
            return response()->json(ApiResponse::error(400, '您已预约该时段，请勿重复预约'));
        }

        try {
            DB::beginTransaction();

            $orderNo = 'AP' . date('YmdHis') . Str::random(6);

            $appointment = Appointment::create([
                'order_no' => $orderNo,
                'patient_id' => $validated['patient_id'],
                'user_id' => $userId,
                'institution_id' => $validated['institution_id'],
                'doctor_id' => $validated['doctor_id'],
                'department_id' => $validated['department_id'],
                'appointment_date' => $validated['appointment_date'],
                'time_slot_start' => $validated['time_slot_start'],
                'time_slot_end' => $validated['time_slot_end'],
                'consultation_fee' => $request->input('consultation_fee', 0),
                'fee_source' => $request->input('fee_source', 'system'),
                'channel' => 'user',
                'source' => 0,
                'consult_content' => $validated['consult_content'] ?? '',
                'remark' => $validated['remark'] ?? '',
                'status' => Appointment::STATUS_PENDING,
                'pay_status' => Appointment::PAY_STATUS_NONE,
            ]);

            // 标记号源预占为已使用
            if (!empty($validated['hold_token'])) {
                Hold::where('hold_token', $validated['hold_token'])
                    ->update(['status' => Hold::STATUS_USED]);
            }

            // 记录日志
            AppointmentLog::create([
                'appointment_id' => $appointment->id,
                'action' => 'create',
                'old_status' => null,
                'new_status' => Appointment::STATUS_PENDING,
                'operator_id' => $userId,
                'operator_type' => 'user',
                'remark' => '用户创建预约',
            ]);

            DB::commit();

            return response()->json(ApiResponse::success($appointment->load(['patient', 'doctor', 'institution', 'department']), '预约创建成功'));
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json(ApiResponse::error(500, '预约创建失败：' . $e->getMessage()));
        }
    }

    /**
     * 我的预约列表
     */
    public function index(Request $request)
    {
        $userId = auth()->id();
        $query = Appointment::with(['patient', 'doctor', 'institution', 'department'])
            ->where('user_id', $userId);

        // 状态筛选
        if ($request->has('status') && $request->input('status') !== '') {
            $query->where('status', $request->input('status'));
        }

        $query->orderBy('create_time', 'desc');

        $perPage = $request->input('per_page', 15);
        $appointments = $query->paginate($perPage);

        return response()->json(ApiResponse::paginate($appointments));
    }

    /**
     * 预约详情
     */
    public function show($id)
    {
        $appointment = Appointment::with(['patient', 'doctor', 'institution', 'department', 'logs'])
            ->where('user_id', auth()->id())
            ->find($id);

        if (!$appointment) {
            return response()->json(ApiResponse::error(404, '预约不存在'));
        }

        return response()->json(ApiResponse::success($appointment));
    }

    /**
     * 取消预约
     */
    public function cancel(Request $request, $id)
    {
        $appointment = Appointment::where('user_id', auth()->id())->find($id);
        if (!$appointment) {
            return response()->json(ApiResponse::error(404, '预约不存在'));
        }

        // 仅待确认和已确认状态可取消
        if (!in_array($appointment->status, [Appointment::STATUS_PENDING, Appointment::STATUS_CONFIRMED])) {
            return response()->json(ApiResponse::error(400, '当前状态不允许取消'));
        }

        try {
            DB::beginTransaction();

            $oldStatus = $appointment->status;
            $appointment->update([
                'status' => Appointment::STATUS_CANCELLED,
                'cancelled_at' => now()->format('Y-m-d H:i:s'),
                'cancel_reason' => $request->input('cancel_reason', '用户主动取消'),
            ]);

            AppointmentLog::create([
                'appointment_id' => $appointment->id,
                'action' => 'cancel',
                'old_status' => $oldStatus,
                'new_status' => Appointment::STATUS_CANCELLED,
                'operator_id' => auth()->id(),
                'operator_type' => 'user',
                'remark' => $request->input('cancel_reason', '用户主动取消'),
            ]);

            DB::commit();

            return response()->json(ApiResponse::success(null, '预约已取消'));
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json(ApiResponse::error(500, '取消失败：' . $e->getMessage()));
        }
    }
}
