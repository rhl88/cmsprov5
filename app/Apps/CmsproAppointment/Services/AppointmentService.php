<?php

namespace App\Apps\CmsproAppointment\Services;

use App\Apps\CmsproAppointment\Models\Appointment;
use App\Apps\CmsproAppointment\Models\AppointmentLog;
use App\Apps\CmsproAppointment\Models\Doctor;
use App\Apps\CmsproAppointment\Models\DoctorDepartment;
use App\Apps\CmsproAppointment\Models\Hold;
use App\Apps\CmsproAppointment\Models\Patient;
use App\Models\ConfigItem;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class AppointmentService
{
    // 单号前缀
    private const ORDER_PREFIX = 'APT';

    // 每日每患者预约限制
    private const MAX_DAILY_APPOINTMENTS = 3;

    // 同一医生重复预约限制
    private const MAX_SAME_DOCTOR_APPOINTMENTS = 1;

    public function __construct(
        private SlotService $slotService,
        private FeeService $feeService,
        private PaymentService $paymentService,
    ) {}

    /**
     * 创建预约
     *
     * 流程：患者处理 → 预约限制检查 → 号源检查 → 诊金计算 → 支付处理 → 写入记录 → 释放预占 → 记录日志 → 清除缓存
     *
     * @param array $data 预约数据
     * @return array 创建结果
     */
    public function createAppointment(array $data): array
    {
        try {
            DB::beginTransaction();

            // 1. 患者处理
            $patientId = $this->resolvePatient($data);
            if (!$patientId) {
                DB::rollBack();
                return ['success' => false, 'message' => '患者信息处理失败'];
            }

            $doctorId = $data['doctor_id'];
            $departmentId = $data['department_id'];
            $appointmentDate = $data['appointment_date'];
            $timeSlotStart = $data['time_slot_start'];
            $timeSlotEnd = $data['time_slot_end'];
            $userId = $data['user_id'];
            $institutionId = $data['institution_id'];

            // 2. 预约限制检查
            $restriction = $this->checkAppointmentRestrictions([
                'patient_id' => $patientId,
                'doctor_id' => $doctorId,
                'department_id' => $departmentId,
                'appointment_date' => $appointmentDate,
            ]);
            if (!$restriction['pass']) {
                DB::rollBack();
                return ['success' => false, 'message' => $restriction['message']];
            }

            // 3. 号源检查
            $remaining = $this->slotService->calculateRemaining(
                $doctorId, $departmentId, $appointmentDate, $timeSlotStart, $timeSlotEnd
            );
            if ($remaining <= 0) {
                DB::rollBack();
                return ['success' => false, 'message' => '号源已满，请选择其他时段'];
            }

            // 4. 诊金计算
            $feeResult = $this->feeService->calculateFee($doctorId, $departmentId, $timeSlotStart);

            // 5. 生成预约单号
            $orderNo = $this->generateOrderNo();

            // 6. 确定支付状态
            $payStatus = Appointment::PAY_STATUS_NONE;
            $needPayment = false;
            if ($feeResult['fee'] > 0 && $this->paymentService->isPaymentEnabled()) {
                $payStatus = Appointment::PAY_STATUS_PENDING;
                $needPayment = true;
            }

            // 7. 写入预约记录
            $appointment = Appointment::create([
                'order_no' => $orderNo,
                'patient_id' => $patientId,
                'user_id' => $userId,
                'institution_id' => $institutionId,
                'doctor_id' => $doctorId,
                'department_id' => $departmentId,
                'appointment_date' => $appointmentDate,
                'time_slot_start' => $timeSlotStart,
                'time_slot_end' => $timeSlotEnd,
                'consultation_fee' => $feeResult['fee'],
                'fee_source' => $feeResult['source'],
                'channel' => $data['channel'] ?? 'h5',
                'source' => $data['source'] ?? 1,
                'consult_content' => $data['consult_content'] ?? null,
                'remark' => $data['remark'] ?? null,
                'status' => Appointment::STATUS_PENDING,
                'pay_status' => $payStatus,
            ]);

            // 8. 支付处理
            $paymentInfo = null;
            if ($needPayment) {
                $paymentResult = $this->paymentService->createPaymentOrder($appointment);
                if (!$paymentResult['success']) {
                    DB::rollBack();
                    return ['success' => false, 'message' => $paymentResult['message']];
                }
                $paymentInfo = $paymentResult;
                // 刷新预约数据（createPaymentOrder 会更新 pay_order_no）
                $appointment->refresh();
            } else {
                // 无需支付时，如果诊金为0则直接确认
                if ($feeResult['fee'] <= 0) {
                    $appointment->update([
                        'status' => Appointment::STATUS_CONFIRMED,
                        'confirmed_at' => now()->format('Y-m-d H:i:s'),
                    ]);
                }
            }

            // 9. 释放号源预占
            if (!empty($data['hold_token'])) {
                $this->slotService->releaseSlot($data['hold_token']);
            }

            // 10. 记录预约日志
            $this->logAction(
                $appointment->id,
                'create',
                null,
                $appointment->status,
                $userId,
                'user',
                '创建预约'
            );

            // 11. 清除号源缓存
            $this->slotService->clearSlotCache($doctorId, $departmentId, $appointmentDate);

            DB::commit();

            return [
                'success' => true,
                'appointment' => $appointment->fresh(),
                'payment' => $paymentInfo,
            ];
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('创建预约失败', [
                'data' => $data,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            return ['success' => false, 'message' => '创建预约失败，请重试'];
        }
    }

    /**
     * 确认预约
     *
     * @param int $id 预约ID
     * @return array 操作结果
     */
    public function confirmAppointment(int $id): array
    {
        $appointment = Appointment::find($id);
        if (!$appointment) {
            return ['success' => false, 'message' => '预约记录不存在'];
        }

        if ($appointment->status !== Appointment::STATUS_PENDING) {
            return ['success' => false, 'message' => '当前状态不允许确认'];
        }

        try {
            $oldStatus = $appointment->status;
            $appointment->update([
                'status' => Appointment::STATUS_CONFIRMED,
                'confirmed_at' => now()->format('Y-m-d H:i:s'),
            ]);

            $this->logAction($appointment->id, 'confirm', $oldStatus, Appointment::STATUS_CONFIRMED, 0, 'admin', '确认预约');
            $this->slotService->clearSlotCache($appointment->doctor_id, $appointment->department_id, $appointment->appointment_date->format('Y-m-d'));

            return ['success' => true, 'message' => '预约已确认'];
        } catch (\Throwable $e) {
            Log::error('确认预约失败', ['id' => $id, 'error' => $e->getMessage()]);
            return ['success' => false, 'message' => '确认预约失败'];
        }
    }

    /**
     * 取消预约（含退款处理）
     *
     * @param int $id 预约ID
     * @param string $reason 取消原因
     * @return array 操作结果
     */
    public function cancelAppointment(int $id, string $reason = ''): array
    {
        $appointment = Appointment::find($id);
        if (!$appointment) {
            return ['success' => false, 'message' => '预约记录不存在'];
        }

        // 只有待确认、已确认状态可以取消
        if (!in_array($appointment->status, [Appointment::STATUS_PENDING, Appointment::STATUS_CONFIRMED])) {
            return ['success' => false, 'message' => '当前状态不允许取消'];
        }

        try {
            DB::beginTransaction();

            $oldStatus = $appointment->status;
            $appointment->update([
                'status' => Appointment::STATUS_CANCELLED,
                'cancelled_at' => now()->format('Y-m-d H:i:s'),
                'cancel_reason' => $reason,
            ]);

            // 退款处理
            $refundResult = null;
            if ($appointment->pay_status === Appointment::PAY_STATUS_PAID) {
                $refundResult = $this->paymentService->refundAppointment($appointment);
            }

            $this->logAction($appointment->id, 'cancel', $oldStatus, Appointment::STATUS_CANCELLED, 0, 'admin', $reason ?: '取消预约');
            $this->slotService->clearSlotCache($appointment->doctor_id, $appointment->department_id, $appointment->appointment_date->format('Y-m-d'));

            DB::commit();

            return [
                'success' => true,
                'message' => '预约已取消',
                'refund' => $refundResult,
            ];
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('取消预约失败', ['id' => $id, 'error' => $e->getMessage()]);
            return ['success' => false, 'message' => '取消预约失败'];
        }
    }

    /**
     * 到诊确认
     *
     * @param int $id 预约ID
     * @return array 操作结果
     */
    public function arriveAppointment(int $id): array
    {
        $appointment = Appointment::find($id);
        if (!$appointment) {
            return ['success' => false, 'message' => '预约记录不存在'];
        }

        if ($appointment->status !== Appointment::STATUS_CONFIRMED) {
            return ['success' => false, 'message' => '当前状态不允许到诊确认'];
        }

        try {
            $oldStatus = $appointment->status;
            $appointment->update(['status' => Appointment::STATUS_ARRIVED]);

            $this->logAction($appointment->id, 'arrive', $oldStatus, Appointment::STATUS_ARRIVED, 0, 'admin', '到诊确认');

            return ['success' => true, 'message' => '已确认到诊'];
        } catch (\Throwable $e) {
            Log::error('到诊确认失败', ['id' => $id, 'error' => $e->getMessage()]);
            return ['success' => false, 'message' => '到诊确认失败'];
        }
    }

    /**
     * 更新预约状态
     *
     * @param int $id 预约ID
     * @param int $status 新状态
     * @return array 操作结果
     */
    public function updateAppointmentStatus(int $id, int $status): array
    {
        $appointment = Appointment::find($id);
        if (!$appointment) {
            return ['success' => false, 'message' => '预约记录不存在'];
        }

        $validTransitions = $this->getValidTransitions($appointment->status);
        if (!in_array($status, $validTransitions)) {
            return ['success' => false, 'message' => '状态转换不合法'];
        }

        try {
            $oldStatus = $appointment->status;
            $updateData = ['status' => $status];

            // 状态对应的额外字段更新
            switch ($status) {
                case Appointment::STATUS_CONFIRMED:
                    $updateData['confirmed_at'] = now()->format('Y-m-d H:i:s');
                    break;
                case Appointment::STATUS_CANCELLED:
                    $updateData['cancelled_at'] = now()->format('Y-m-d H:i:s');
                    break;
            }

            $appointment->update($updateData);

            $action = $this->getActionByStatus($status);
            $this->logAction($appointment->id, $action, $oldStatus, $status, 0, 'admin', '状态变更');

            // 取消或完成时清除号源缓存
            if (in_array($status, [Appointment::STATUS_CANCELLED, Appointment::STATUS_COMPLETED])) {
                $this->slotService->clearSlotCache(
                    $appointment->doctor_id,
                    $appointment->department_id,
                    $appointment->appointment_date->format('Y-m-d')
                );
            }

            return ['success' => true, 'message' => '状态更新成功'];
        } catch (\Throwable $e) {
            Log::error('更新预约状态失败', ['id' => $id, 'status' => $status, 'error' => $e->getMessage()]);
            return ['success' => false, 'message' => '状态更新失败'];
        }
    }

    /**
     * 预约列表查询
     *
     * @param array $filters 筛选条件
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator
     */
    public function getAppointmentList(array $filters = [])
    {
        $query = Appointment::with(['patient', 'doctor', 'department', 'institution']);

        if (!empty($filters['institution_id'])) {
            $query->where('institution_id', $filters['institution_id']);
        }
        if (!empty($filters['department_id'])) {
            $query->where('department_id', $filters['department_id']);
        }
        if (!empty($filters['doctor_id'])) {
            $query->where('doctor_id', $filters['doctor_id']);
        }
        if (!empty($filters['patient_id'])) {
            $query->where('patient_id', $filters['patient_id']);
        }
        if (!empty($filters['user_id'])) {
            $query->where('user_id', $filters['user_id']);
        }
        if (isset($filters['status']) && $filters['status'] !== '') {
            $query->where('status', $filters['status']);
        }
        if (isset($filters['pay_status']) && $filters['pay_status'] !== '') {
            $query->where('pay_status', $filters['pay_status']);
        }
        if (!empty($filters['appointment_date_start'])) {
            $query->where('appointment_date', '>=', $filters['appointment_date_start']);
        }
        if (!empty($filters['appointment_date_end'])) {
            $query->where('appointment_date', '<=', $filters['appointment_date_end']);
        }
        if (!empty($filters['order_no'])) {
            $query->where('order_no', $filters['order_no']);
        }
        if (!empty($filters['keyword'])) {
            $keyword = $filters['keyword'];
            $query->where(function ($q) use ($keyword) {
                $q->where('order_no', 'like', "%{$keyword}%")
                    ->orWhereHas('patient', function ($q) use ($keyword) {
                        $q->where('name', 'like', "%{$keyword}%")
                            ->orWhere('phone', 'like', "%{$keyword}%");
                    });
            });
        }

        $query->orderBy('id', 'desc');

        $perPage = intval($filters['per_page'] ?? 15);

        return $query->paginate($perPage);
    }

    /**
     * 预约详情
     *
     * @param int $id 预约ID
     * @return Appointment|null
     */
    public function getAppointmentDetail(int $id): ?Appointment
    {
        return Appointment::with(['patient', 'doctor', 'department', 'institution', 'logs', 'visits'])
            ->find($id);
    }

    /**
     * 预约限制检查
     *
     * @param array $data 检查数据
     * @return array ['pass' => bool, 'message' => string]
     */
    public function checkAppointmentRestrictions(array $data): array
    {
        $patientId = $data['patient_id'];
        $doctorId = $data['doctor_id'];
        $appointmentDate = $data['appointment_date'];

        // 检查预约日期是否合法（不能预约过去的日期）
        if (Carbon::parse($appointmentDate)->lt(Carbon::today())) {
            return ['pass' => false, 'message' => '不能预约过去的日期'];
        }

        // 检查每日预约限制
        $dailyCount = Appointment::where('patient_id', $patientId)
            ->where('appointment_date', $appointmentDate)
            ->whereIn('status', Appointment::VALID_STATUSES)
            ->count();

        $maxDaily = intval(ConfigItem::where('code', 'app_cmspro_appointment_max_daily_appointments')->value('value') ?: self::MAX_DAILY_APPOINTMENTS);
        if ($dailyCount >= $maxDaily) {
            return ['pass' => false, 'message' => "每日最多预约{$maxDaily}次"];
        }

        // 检查同一医生重复预约
        $sameDoctorCount = Appointment::where('patient_id', $patientId)
            ->where('doctor_id', $doctorId)
            ->where('appointment_date', $appointmentDate)
            ->whereIn('status', Appointment::VALID_STATUSES)
            ->count();

        $maxSameDoctor = intval(ConfigItem::where('code', 'app_cmspro_appointment_max_same_doctor_appointments')->value('value') ?: self::MAX_SAME_DOCTOR_APPOINTMENTS);
        if ($sameDoctorCount >= $maxSameDoctor) {
            return ['pass' => false, 'message' => '同一医生每日最多预约1次'];
        }

        // 检查医生是否出诊
        $available = $this->slotService->isDoctorAvailable($doctorId, $data['department_id'], $appointmentDate);
        if (!$available) {
            return ['pass' => false, 'message' => '该医生当日不出诊'];
        }

        return ['pass' => true, 'message' => ''];
    }

    /**
     * 生成预约单号
     *
     * 格式：APT + 日期(Ymd) + 6位序号
     *
     * @return string
     */
    public function generateOrderNo(): string
    {
        $date = date('Ymd');
        $prefix = self::ORDER_PREFIX . $date;

        // 查找今天已有的最大序号
        $lastOrder = Appointment::where('order_no', 'like', $prefix . '%')
            ->orderBy('id', 'desc')
            ->first();

        $sequence = 1;
        if ($lastOrder) {
            $lastSequence = intval(substr($lastOrder->order_no, -6));
            $sequence = $lastSequence + 1;
        }

        return $prefix . str_pad((string) $sequence, 6, '0', STR_PAD_LEFT);
    }

    /**
     * 记录预约日志
     *
     * @param int $appointmentId 预约ID
     * @param string $action 操作类型
     * @param int|null $oldStatus 原状态
     * @param int|null $newStatus 新状态
     * @param int $operatorId 操作者ID
     * @param string $operatorType 操作者类型
     * @param string $remark 备注
     */
    public function logAction(
        int $appointmentId,
        string $action,
        ?int $oldStatus,
        ?int $newStatus,
        int $operatorId,
        string $operatorType,
        string $remark = ''
    ): void {
        try {
            AppointmentLog::create([
                'appointment_id' => $appointmentId,
                'action' => $action,
                'old_status' => $oldStatus,
                'new_status' => $newStatus,
                'operator_id' => $operatorId,
                'operator_type' => $operatorType,
                'remark' => $remark,
            ]);
        } catch (\Throwable $e) {
            Log::error('记录预约日志失败', [
                'appointment_id' => $appointmentId,
                'action' => $action,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * 清除号源缓存
     *
     * @param int $doctorId 医生ID
     * @param int $departmentId 科室ID
     * @param string $date 日期 Y-m-d
     */
    public function clearSlotCache(int $doctorId, int $departmentId, string $date): void
    {
        $this->slotService->clearSlotCache($doctorId, $departmentId, $date);
    }

    /**
     * 处理患者信息
     *
     * 有patient_id时直接使用，无则根据手机号查找或创建
     */
    private function resolvePatient(array $data): ?int
    {
        if (!empty($data['patient_id'])) {
            $patient = Patient::find($data['patient_id']);
            if ($patient) {
                return $patient->id;
            }
        }

        // 无patient_id时根据手机号查找或创建
        $phone = $data['phone'] ?? '';
        $userId = $data['user_id'] ?? 0;

        if (empty($phone) && empty($userId)) {
            return null;
        }

        // 优先根据手机号查找
        if (!empty($phone)) {
            $patient = Patient::where('phone', $phone)
                ->where('user_id', $userId)
                ->first();

            if ($patient) {
                return $patient->id;
            }
        }

        // 创建新患者
        if (empty($data['name']) || empty($phone)) {
            return null;
        }

        $patient = Patient::create([
            'user_id' => $userId,
            'name' => $data['name'],
            'gender' => $data['gender'] ?? 0,
            'age' => $data['age'] ?? null,
            'birthday' => $data['birthday'] ?? null,
            'phone' => $phone,
            'id_card' => $data['id_card'] ?? null,
            'address' => $data['address'] ?? null,
            'medical_card_no' => $data['medical_card_no'] ?? null,
            'is_default' => 0,
            'status' => 1,
        ]);

        return $patient->id;
    }

    /**
     * 获取合法的状态转换
     */
    private function getValidTransitions(int $currentStatus): array
    {
        return match ($currentStatus) {
            Appointment::STATUS_PENDING => [Appointment::STATUS_CONFIRMED, Appointment::STATUS_CANCELLED, Appointment::STATUS_EXPIRED],
            Appointment::STATUS_CONFIRMED => [Appointment::STATUS_ARRIVED, Appointment::STATUS_CANCELLED, Appointment::STATUS_EXPIRED],
            Appointment::STATUS_ARRIVED => [Appointment::STATUS_CONSULTING, Appointment::STATUS_NO_SHOW],
            Appointment::STATUS_CONSULTING => [Appointment::STATUS_COMPLETED],
            Appointment::STATUS_COMPLETED => [],
            Appointment::STATUS_EXPIRED => [],
            Appointment::STATUS_NO_SHOW => [],
            Appointment::STATUS_CANCELLED => [],
            default => [],
        };
    }

    /**
     * 根据状态获取操作名称
     */
    private function getActionByStatus(int $status): string
    {
        return match ($status) {
            Appointment::STATUS_CONFIRMED => 'confirm',
            Appointment::STATUS_ARRIVED => 'arrive',
            Appointment::STATUS_CONSULTING => 'start_consult',
            Appointment::STATUS_COMPLETED => 'complete',
            Appointment::STATUS_EXPIRED => 'expire',
            Appointment::STATUS_NO_SHOW => 'no_show',
            Appointment::STATUS_CANCELLED => 'cancel',
            default => 'update',
        };
    }
}
