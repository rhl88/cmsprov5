<?php

namespace App\Apps\CmsproAppointment\Services;

use App\Apps\CmsproAppointment\Models\Appointment;
use App\Apps\CmsproAppointment\Models\Doctor;
use App\Apps\CmsproAppointment\Models\DoctorDepartment;
use App\Apps\CmsproAppointment\Models\Hold;
use App\Apps\CmsproAppointment\Models\Schedule;
use App\Apps\CmsproAppointment\Models\SpecialSchedule;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class SlotService
{
    // 预占过期时间（分钟）
    private const HOLD_EXPIRE_MINUTES = 15;

    // 缓存键前缀
    private const CACHE_PREFIX = 'apt_slots';

    // 缓存时间（秒）
    private const CACHE_TTL = 180;

    // 时段状态
    private const SLOT_AVAILABLE = 'available';
    private const SLOT_FULL = 'full';
    private const SLOT_EXPIRED = 'expired';
    private const SLOT_IN_PROGRESS = 'in_progress';
    private const SLOT_REST = 'rest';

    // 班次定义
    private const SHIFT_MORNING = 'morning';
    private const SHIFT_AFTERNOON = 'afternoon';
    private const SHIFT_EVENING = 'evening';

    // 班次时段映射
    private const SHIFT_TIME_RANGES = [
        self::SHIFT_MORNING => ['08:00', '12:00'],
        self::SHIFT_AFTERNOON => ['12:00', '17:00'],
        self::SHIFT_EVENING => ['17:00', '21:00'],
    ];

    /**
     * 获取日历号源统计
     *
     * @param int $institutionId 机构ID
     * @param int $departmentId 科室ID
     * @param int|null $doctorId 医生ID（可选）
     * @param string $startDate 开始日期 Y-m-d
     * @param string $endDate 结束日期 Y-m-d
     * @return array 日历统计数组
     */
    public function getCalendarStats(int $institutionId, int $departmentId, ?int $doctorId, string $startDate, string $endDate): array
    {
        $start = Carbon::parse($startDate);
        $end = Carbon::parse($endDate);
        $today = Carbon::today();
        $stats = [];

        // 查询医生列表
        $doctorQuery = DoctorDepartment::where('department_id', $departmentId)
            ->where('status', 1);

        if ($doctorId) {
            $doctorQuery->where('doctor_id', $doctorId);
        }

        $doctorDepartments = $doctorQuery->get();

        for ($date = $start->copy(); $date->lte($end); $date->addDay()) {
            $dateStr = $date->format('Y-m-d');
            $dayStats = [
                'date' => $dateStr,
                'weekday' => $date->dayOfWeekIso,
                'is_today' => $dateStr === $today->format('Y-m-d'),
                'is_past' => $date->lt($today),
                'total_available' => 0,
                'total_capacity' => 0,
                'doctors' => [],
            ];

            foreach ($doctorDepartments as $dd) {
                $available = $this->isDoctorAvailable($dd->doctor_id, $departmentId, $dateStr);
                if (!$available) {
                    continue;
                }

                $timeSlots = $this->getDoctorTimeSlots($dd->doctor_id, $departmentId, $dateStr);
                $capacity = 0;
                $remaining = 0;

                foreach ($timeSlots as $slot) {
                    if ($slot['status'] !== self::SLOT_REST) {
                        $capacity += $slot['max_appointments'];
                        $remaining += $slot['remaining'];
                    }
                }

                $dayStats['total_available'] += $remaining;
                $dayStats['total_capacity'] += $capacity;
                $dayStats['doctors'][] = [
                    'doctor_id' => $dd->doctor_id,
                    'available' => $remaining,
                    'capacity' => $capacity,
                ];
            }

            $dayStats['status'] = $this->determineDayStatus($dayStats);
            $stats[] = $dayStats;
        }

        return $stats;
    }

    /**
     * 获取医生某日时段号源
     *
     * @param int $doctorId 医生ID
     * @param int $departmentId 科室ID
     * @param string $date 日期 Y-m-d
     * @return array 时段号源数组
     */
    public function getDoctorTimeSlots(int $doctorId, int $departmentId, string $date): array
    {
        $cacheKey = $this->getCacheKey($doctorId, $departmentId, $date);
        $isToday = Carbon::parse($date)->isToday();

        if (!$isToday) {
            $cached = Cache::get($cacheKey);
            if ($cached !== null) {
                return $cached;
            }
        }

        $doctorDepartment = DoctorDepartment::where('doctor_id', $doctorId)
            ->where('department_id', $departmentId)
            ->where('status', 1)
            ->first();

        if (!$doctorDepartment) {
            return [];
        }

        $consultationHours = $doctorDepartment->consultation_hours ?? [];
        if (empty($consultationHours)) {
            return [];
        }

        // 检查特殊排班
        $specialSchedule = SpecialSchedule::where('doctor_id', $doctorId)
            ->where('department_id', $departmentId)
            ->where('schedule_date', $date)
            ->where('status', 1)
            ->first();

        if ($specialSchedule && !empty($specialSchedule->time_slots)) {
            $consultationHours = $specialSchedule->time_slots;
        }

        // 检查排班休息班次
        $schedule = Schedule::where('doctor_id', $doctorId)
            ->where('department_id', $departmentId)
            ->where('schedule_date', $date)
            ->where('status', 1)
            ->first();

        $restShifts = $schedule ? ($schedule->rest_shifts ?? []) : [];

        $now = Carbon::now();
        $dateCarbon = Carbon::parse($date);
        $slots = [];

        foreach ($consultationHours as $hour) {
            $start = $hour['start'] ?? '';
            $end = $hour['end'] ?? '';
            $maxAppointments = intval($hour['max_appointments'] ?? 0);

            if (empty($start) || empty($end) || $maxAppointments <= 0) {
                continue;
            }

            // 判断该时段是否属于休息班次
            $shift = $this->determineShift($start);
            $isRest = in_array($shift, $restShifts);

            if ($isRest) {
                $slots[] = [
                    'start' => $start,
                    'end' => $end,
                    'max_appointments' => $maxAppointments,
                    'remaining' => 0,
                    'status' => self::SLOT_REST,
                    'shift' => $shift,
                ];
                continue;
            }

            // 计算余号
            $remaining = $this->calculateRemaining($doctorId, $departmentId, $date, $start, $end);

            // 判断时段状态
            $status = $this->determineSlotStatus($dateCarbon, $start, $end, $remaining, $now);

            $slots[] = [
                'start' => $start,
                'end' => $end,
                'max_appointments' => $maxAppointments,
                'remaining' => $remaining,
                'status' => $status,
                'shift' => $shift,
            ];
        }

        if (!$isToday) {
            Cache::put($cacheKey, $slots, self::CACHE_TTL);
        }

        return $slots;
    }

    /**
     * 号源预占
     *
     * @param array $data 预占数据（doctor_id, department_id, appointment_date, time_slot_start, time_slot_end, user_id）
     * @return array 预占结果
     */
    public function holdSlot(array $data): array
    {
        $doctorId = $data['doctor_id'];
        $departmentId = $data['department_id'];
        $date = $data['appointment_date'];
        $start = $data['time_slot_start'];
        $end = $data['time_slot_end'];
        $userId = $data['user_id'];

        // 检查余号
        $remaining = $this->calculateRemaining($doctorId, $departmentId, $date, $start, $end);
        if ($remaining <= 0) {
            return ['success' => false, 'message' => '号源已满，无法预占'];
        }

        // 检查是否已有该用户的有效预占
        $existingHold = Hold::where('doctor_id', $doctorId)
            ->where('department_id', $departmentId)
            ->where('appointment_date', $date)
            ->where('time_slot_start', $start)
            ->where('time_slot_end', $end)
            ->where('user_id', $userId)
            ->where('status', Hold::STATUS_HOLDING)
            ->where('expire_time', '>', now())
            ->first();

        if ($existingHold) {
            // 刷新过期时间
            $existingHold->update([
                'expire_time' => now()->addMinutes(self::HOLD_EXPIRE_MINUTES),
            ]);

            $this->clearSlotCache($doctorId, $departmentId, $date);

            return [
                'success' => true,
                'hold_token' => $existingHold->hold_token,
                'expire_time' => $existingHold->expire_time->format('Y-m-d H:i:s'),
            ];
        }

        $token = (string) Str::uuid();
        $expireTime = now()->addMinutes(self::HOLD_EXPIRE_MINUTES);

        try {
            DB::beginTransaction();

            // 再次检查余号（加锁防并发）
            $remaining = $this->calculateRemainingForHold($doctorId, $departmentId, $date, $start, $end);
            if ($remaining <= 0) {
                DB::rollBack();
                return ['success' => false, 'message' => '号源已满，无法预占'];
            }

            $hold = Hold::create([
                'doctor_id' => $doctorId,
                'department_id' => $departmentId,
                'appointment_date' => $date,
                'time_slot_start' => $start,
                'time_slot_end' => $end,
                'hold_token' => $token,
                'user_id' => $userId,
                'expire_time' => $expireTime,
                'status' => Hold::STATUS_HOLDING,
            ]);

            DB::commit();

            $this->clearSlotCache($doctorId, $departmentId, $date);

            return [
                'success' => true,
                'hold_token' => $hold->hold_token,
                'expire_time' => $hold->expire_time->format('Y-m-d H:i:s'),
            ];
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('号源预占失败', [
                'doctor_id' => $doctorId,
                'date' => $date,
                'error' => $e->getMessage(),
            ]);
            return ['success' => false, 'message' => '号源预占失败，请重试'];
        }
    }

    /**
     * 释放预占
     *
     * @param string $token 预占令牌
     * @return bool 是否成功
     */
    public function releaseSlot(string $token): bool
    {
        $hold = Hold::where('hold_token', $token)
            ->where('status', Hold::STATUS_HOLDING)
            ->first();

        if (!$hold) {
            return false;
        }

        $hold->update(['status' => Hold::STATUS_RELEASED]);
        $this->clearSlotCache($hold->doctor_id, $hold->department_id, $hold->appointment_date->format('Y-m-d'));

        return true;
    }

    /**
     * 清理过期预占
     *
     * @return int 清理数量
     */
    public function cleanExpiredHolds(): int
    {
        $expiredHolds = Hold::where('status', Hold::STATUS_HOLDING)
            ->where('expire_time', '<', now())
            ->get();

        $count = 0;
        foreach ($expiredHolds as $hold) {
            $hold->update(['status' => Hold::STATUS_RELEASED]);
            $this->clearSlotCache($hold->doctor_id, $hold->department_id, $hold->appointment_date->format('Y-m-d'));
            $count++;
        }

        return $count;
    }

    /**
     * 判断医生某日是否出诊
     *
     * @param int $doctorId 医生ID
     * @param int $departmentId 科室ID
     * @param string $date 日期 Y-m-d
     * @return bool 是否出诊
     */
    public function isDoctorAvailable(int $doctorId, int $departmentId, string $date): bool
    {
        $doctor = Doctor::find($doctorId);
        if (!$doctor || $doctor->status !== 1) {
            return false;
        }

        // 停诊判断
        if ($doctor->is_suspended) {
            $suspendStart = $doctor->suspend_start_date;
            $suspendEnd = $doctor->suspend_end_date;
            $dateCarbon = Carbon::parse($date);

            if ($suspendStart && $suspendEnd && $dateCarbon->gte($suspendStart) && $dateCarbon->lte($suspendEnd)) {
                return false;
            }
            if ($suspendStart && !$suspendEnd && $dateCarbon->gte($suspendStart)) {
                return false;
            }
        }

        // 医生科室关联判断
        $doctorDepartment = DoctorDepartment::where('doctor_id', $doctorId)
            ->where('department_id', $departmentId)
            ->where('status', 1)
            ->first();

        if (!$doctorDepartment) {
            return false;
        }

        // 出诊日判断
        $consultationDays = $doctorDepartment->consultation_days ?? [];
        $dayOfWeek = Carbon::parse($date)->dayOfWeekIso; // 1-7
        if (!empty($consultationDays) && !in_array($dayOfWeek, $consultationDays)) {
            // 检查是否有特殊排班覆盖
            $specialSchedule = SpecialSchedule::where('doctor_id', $doctorId)
                ->where('department_id', $departmentId)
                ->where('schedule_date', $date)
                ->where('status', 1)
                ->first();

            if (!$specialSchedule) {
                return false;
            }
        }

        // 排班判断：如果排班存在且所有班次都休息，则不出诊
        $schedule = Schedule::where('doctor_id', $doctorId)
            ->where('department_id', $departmentId)
            ->where('schedule_date', $date)
            ->where('status', 1)
            ->first();

        if ($schedule) {
            $restShifts = $schedule->rest_shifts ?? [];
            $allShifts = [self::SHIFT_MORNING, self::SHIFT_AFTERNOON, self::SHIFT_EVENING];
            if (empty(array_diff($allShifts, $restShifts))) {
                return false;
            }
        }

        return true;
    }

    /**
     * 计算某时段余号
     *
     * @param int $doctorId 医生ID
     * @param int $departmentId 科室ID
     * @param string $date 日期 Y-m-d
     * @param string $start 时段开始
     * @param string $end 时段结束
     * @return int 余号数量
     */
    public function calculateRemaining(int $doctorId, int $departmentId, string $date, string $start, string $end): int
    {
        // 获取该时段最大号源数
        $maxAppointments = $this->getMaxAppointments($doctorId, $departmentId, $date, $start, $end);
        if ($maxAppointments <= 0) {
            return 0;
        }

        // 有效预约数（状态 0-4）
        $appointmentCount = Appointment::where('doctor_id', $doctorId)
            ->where('department_id', $departmentId)
            ->where('appointment_date', $date)
            ->where('time_slot_start', $start)
            ->where('time_slot_end', $end)
            ->whereIn('status', Appointment::VALID_STATUSES)
            ->count();

        // 有效预占数（status=1且未过期）
        $holdCount = Hold::where('doctor_id', $doctorId)
            ->where('department_id', $departmentId)
            ->where('appointment_date', $date)
            ->where('time_slot_start', $start)
            ->where('time_slot_end', $end)
            ->where('status', Hold::STATUS_HOLDING)
            ->where('expire_time', '>', now())
            ->count();

        return max(0, $maxAppointments - $appointmentCount - $holdCount);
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
        $cacheKey = $this->getCacheKey($doctorId, $departmentId, $date);
        Cache::forget($cacheKey);
    }

    /**
     * 获取时段最大号源数
     */
    private function getMaxAppointments(int $doctorId, int $departmentId, string $date, string $start, string $end): int
    {
        // 优先从特殊排班获取
        $specialSchedule = SpecialSchedule::where('doctor_id', $doctorId)
            ->where('department_id', $departmentId)
            ->where('schedule_date', $date)
            ->where('status', 1)
            ->first();

        if ($specialSchedule && !empty($specialSchedule->time_slots)) {
            foreach ($specialSchedule->time_slots as $slot) {
                if (($slot['start'] ?? '') === $start && ($slot['end'] ?? '') === $end) {
                    return intval($slot['max_appointments'] ?? 0);
                }
            }
        }

        // 从医生科室关联获取
        $doctorDepartment = DoctorDepartment::where('doctor_id', $doctorId)
            ->where('department_id', $departmentId)
            ->where('status', 1)
            ->first();

        if ($doctorDepartment && !empty($doctorDepartment->consultation_hours)) {
            foreach ($doctorDepartment->consultation_hours as $slot) {
                if (($slot['start'] ?? '') === $start && ($slot['end'] ?? '') === $end) {
                    return intval($slot['max_appointments'] ?? 0);
                }
            }
        }

        return 0;
    }

    /**
     * 加锁计算余号（预占时使用，防止并发超卖）
     */
    private function calculateRemainingForHold(int $doctorId, int $departmentId, string $date, string $start, string $end): int
    {
        $maxAppointments = $this->getMaxAppointments($doctorId, $departmentId, $date, $start, $end);
        if ($maxAppointments <= 0) {
            return 0;
        }

        $appointmentCount = Appointment::where('doctor_id', $doctorId)
            ->where('department_id', $departmentId)
            ->where('appointment_date', $date)
            ->where('time_slot_start', $start)
            ->where('time_slot_end', $end)
            ->whereIn('status', Appointment::VALID_STATUSES)
            ->lockForUpdate()
            ->count();

        $holdCount = Hold::where('doctor_id', $doctorId)
            ->where('department_id', $departmentId)
            ->where('appointment_date', $date)
            ->where('time_slot_start', $start)
            ->where('time_slot_end', $end)
            ->where('status', Hold::STATUS_HOLDING)
            ->lockForUpdate()
            ->count();

        return max(0, $maxAppointments - $appointmentCount - $holdCount);
    }

    /**
     * 判断时段所属班次
     */
    private function determineShift(string $startTime): string
    {
        $hour = intval(substr($startTime, 0, 2));
        if ($hour < 12) {
            return self::SHIFT_MORNING;
        }
        if ($hour < 17) {
            return self::SHIFT_AFTERNOON;
        }
        return self::SHIFT_EVENING;
    }

    /**
     * 判断时段状态
     */
    private function determineSlotStatus(Carbon $dateCarbon, string $start, string $end, int $remaining, Carbon $now): string
    {
        // 已过去的日期
        if ($dateCarbon->lt(Carbon::today())) {
            return self::SLOT_EXPIRED;
        }

        // 今天的时段判断
        if ($dateCarbon->isToday()) {
            $slotEnd = Carbon::parse($dateCarbon->format('Y-m-d') . ' ' . $end);
            if ($now->gt($slotEnd)) {
                return self::SLOT_EXPIRED;
            }

            $slotStart = Carbon::parse($dateCarbon->format('Y-m-d') . ' ' . $start);
            if ($now->gte($slotStart) && $now->lte($slotEnd)) {
                return $remaining > 0 ? self::SLOT_IN_PROGRESS : self::SLOT_FULL;
            }
        }

        // 号源已满
        if ($remaining <= 0) {
            return self::SLOT_FULL;
        }

        return self::SLOT_AVAILABLE;
    }

    /**
     * 判断日历日状态
     */
    private function determineDayStatus(array $dayStats): string
    {
        if ($dayStats['is_past']) {
            return 'past';
        }
        if ($dayStats['total_capacity'] <= 0) {
            return 'unavailable';
        }
        if ($dayStats['total_available'] <= 0) {
            return 'full';
        }
        return 'available';
    }

    /**
     * 生成缓存键
     */
    private function getCacheKey(int $doctorId, int $departmentId, string $date): string
    {
        return self::CACHE_PREFIX . ':' . $doctorId . ':' . $departmentId . ':' . $date;
    }
}
