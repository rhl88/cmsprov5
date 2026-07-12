<?php

namespace App\Apps\CmsproAppointment\Controllers\Api;

use App\Apps\CmsproAppointment\Models\Appointment;
use App\Apps\CmsproAppointment\Models\AppointmentLog;
use App\Apps\CmsproAppointment\Models\Hold;
use App\Apps\CmsproAppointment\Models\Patient;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AppointmentApiController extends Controller
{
    /**
     * 号源预占
     */
    public function holdSlot(Request $request)
    {
        $validated = $request->validate([
            'doctor_id' => 'required|integer',
            'department_id' => 'required|integer',
            'appointment_date' => 'required|date',
            'time_slot_start' => 'required',
            'time_slot_end' => 'required',
        ]);

        $userId = auth('web')->id();
        if (!$userId) {
            return response()->json(ApiResponse::error(401, '请先登录'));
        }

        // 检查是否已有预占
        $existingHold = Hold::where('user_id', $userId)
            ->where('doctor_id', $validated['doctor_id'])
            ->where('appointment_date', $validated['appointment_date'])
            ->where('time_slot_start', $validated['time_slot_start'])
            ->where('status', Hold::STATUS_HOLDING)
            ->first();

        if ($existingHold) {
            // 刷新过期时间
            $existingHold->update([
                'expire_time' => now()->addMinutes(15)->format('Y-m-d H:i:s'),
            ]);
            return response()->json(ApiResponse::success([
                'hold_token' => $existingHold->hold_token,
                'expire_time' => $existingHold->expire_time,
            ]));
        }

        // 检查号源是否已满
        $holdCount = Hold::where('doctor_id', $validated['doctor_id'])
            ->where('appointment_date', $validated['appointment_date'])
            ->where('time_slot_start', $validated['time_slot_start'])
            ->where('status', Hold::STATUS_HOLDING)
            ->count();

        $appointmentCount = Appointment::where('doctor_id', $validated['doctor_id'])
            ->where('appointment_date', $validated['appointment_date'])
            ->where('time_slot_start', $validated['time_slot_start'])
            ->whereIn('status', Appointment::VALID_STATUSES)
            ->count();

        // 简单限制：每个时段最多20个预约
        if (($holdCount + $appointmentCount) >= 20) {
            return response()->json(ApiResponse::error(400, '该时段号源已满'));
        }

        try {
            $holdToken = Str::uuid()->toString();
            $hold = Hold::create([
                'doctor_id' => $validated['doctor_id'],
                'department_id' => $validated['department_id'],
                'appointment_date' => $validated['appointment_date'],
                'time_slot_start' => $validated['time_slot_start'],
                'time_slot_end' => $validated['time_slot_end'],
                'hold_token' => $holdToken,
                'user_id' => $userId,
                'expire_time' => now()->addMinutes(15)->format('Y-m-d H:i:s'),
                'status' => Hold::STATUS_HOLDING,
            ]);

            return response()->json(ApiResponse::success([
                'hold_token' => $holdToken,
                'expire_time' => $hold->expire_time,
            ], '号源预占成功'));
        } catch (\Throwable $e) {
            return response()->json(ApiResponse::error(500, '预占失败：' . $e->getMessage()));
        }
    }

    /**
     * 创建预约
     */
    public function createAppointment(Request $request)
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
            'consultation_fee' => 'nullable|numeric',
            'consult_content' => 'nullable|string|max:500',
            'remark' => 'nullable|string|max:200',
        ]);

        $userId = auth('web')->id();
        if (!$userId) {
            return response()->json(ApiResponse::error(401, '请先登录'));
        }

        // 验证就诊人归属
        $patient = Patient::where('id', $validated['patient_id'])
            ->where('user_id', $userId)
            ->where('status', 1)
            ->first();
        if (!$patient) {
            return response()->json(ApiResponse::error(400, '就诊人信息无效'));
        }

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

        // 检查重复预约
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
                'consultation_fee' => $validated['consultation_fee'] ?? 0,
                'fee_source' => 'system',
                'channel' => 'home',
                'source' => 1,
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

            AppointmentLog::create([
                'appointment_id' => $appointment->id,
                'action' => 'create',
                'old_status' => null,
                'new_status' => Appointment::STATUS_PENDING,
                'operator_id' => $userId,
                'operator_type' => 'user',
                'remark' => '前台H5创建预约',
            ]);

            DB::commit();

            return response()->json(ApiResponse::success([
                'appointment_id' => $appointment->id,
                'order_no' => $appointment->order_no,
            ], '预约创建成功'));
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json(ApiResponse::error(500, '预约创建失败：' . $e->getMessage()));
        }
    }

    /**
     * 取消预约
     */
    public function cancelAppointment(Request $request, $id)
    {
        $userId = auth('web')->id();
        if (!$userId) {
            return response()->json(ApiResponse::error(401, '请先登录'));
        }

        $appointment = Appointment::where('user_id', $userId)->find($id);
        if (!$appointment) {
            return response()->json(ApiResponse::error(404, '预约不存在'));
        }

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
                'operator_id' => $userId,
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

    /**
     * 就诊人列表
     */
    public function getPatients()
    {
        $userId = auth('web')->id();
        if (!$userId) {
            return response()->json(ApiResponse::error(401, '请先登录'));
        }

        $patients = Patient::where('user_id', $userId)
            ->where('status', 1)
            ->orderBy('is_default', 'desc')
            ->orderBy('create_time', 'desc')
            ->get();

        return response()->json(ApiResponse::success($patients));
    }

    /**
     * 新增就诊人
     */
    public function storePatient(Request $request)
    {
        $userId = auth('web')->id();
        if (!$userId) {
            return response()->json(ApiResponse::error(401, '请先登录'));
        }

        $validated = $request->validate([
            'name' => 'required|string|max:50',
            'gender' => 'required|integer|in:0,1,2',
            'age' => 'nullable|integer|min:0|max:200',
            'birthday' => 'nullable|date',
            'phone' => 'required|string|max:20',
            'id_card' => 'nullable|string|max:18',
            'address' => 'nullable|string|max:200',
            'medical_card_no' => 'nullable|string|max:50',
        ]);

        $count = Patient::where('user_id', $userId)->where('status', 1)->count();
        if ($count >= 10) {
            return response()->json(ApiResponse::error(400, '最多添加10个就诊人'));
        }

        $patient = Patient::create([
            'user_id' => $userId,
            'name' => $validated['name'],
            'gender' => $validated['gender'],
            'age' => $validated['age'] ?? null,
            'birthday' => $validated['birthday'] ?? null,
            'phone' => $validated['phone'],
            'id_card' => $validated['id_card'] ?? '',
            'address' => $validated['address'] ?? '',
            'medical_card_no' => $validated['medical_card_no'] ?? '',
            'is_default' => $count === 0 ? 1 : 0,
            'status' => 1,
        ]);

        return response()->json(ApiResponse::success($patient, '就诊人添加成功'));
    }
}
