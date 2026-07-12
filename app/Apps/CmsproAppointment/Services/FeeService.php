<?php

namespace App\Apps\CmsproAppointment\Services;

use App\Apps\CmsproAppointment\Models\Department;
use App\Apps\CmsproAppointment\Models\DoctorDepartment;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class FeeService
{
    // 诊金来源标识
    public const SOURCE_DEPARTMENT_TIME = 'department_time';         // 科室时段诊金
    public const SOURCE_DEPARTMENT_DEFAULT = 'department_default';   // 科室默认诊金
    public const SOURCE_DOCTOR_DEPARTMENT = 'doctor_department';     // 医生科室关联诊金
    public const SOURCE_NONE = 'none';                               // 无诊金配置

    /**
     * 计算诊金
     *
     * 优先级：科室时段诊金 > 科室默认诊金 > 医生科室关联诊金
     *
     * @param int $doctorId 医生ID
     * @param int $departmentId 科室ID
     * @param string $time 预约时间 H:i
     * @return array ['fee' => float, 'source' => string]
     */
    public function calculateFee(int $doctorId, int $departmentId, string $time): array
    {
        // 1. 尝试获取科室时段诊金
        $departmentFee = $this->getDepartmentFee($departmentId, $time);
        if ($departmentFee['found']) {
            return [
                'fee' => $departmentFee['fee'],
                'source' => self::SOURCE_DEPARTMENT_TIME,
            ];
        }

        // 2. 尝试获取科室默认诊金
        $department = Department::find($departmentId);
        if ($department && $department->consultation_fee_enabled && $department->consultation_fee_default > 0) {
            return [
                'fee' => $department->consultation_fee_default,
                'source' => self::SOURCE_DEPARTMENT_DEFAULT,
            ];
        }

        // 3. 尝试获取医生科室关联诊金
        $doctorDeptFee = $this->getDoctorDepartmentFee($doctorId, $departmentId);
        if ($doctorDeptFee > 0) {
            return [
                'fee' => $doctorDeptFee,
                'source' => self::SOURCE_DOCTOR_DEPARTMENT,
            ];
        }

        return [
            'fee' => 0,
            'source' => self::SOURCE_NONE,
        ];
    }

    /**
     * 获取科室时段诊金
     *
     * @param int $departmentId 科室ID
     * @param string $time 预约时间 H:i
     * @return array ['found' => bool, 'fee' => float]
     */
    public function getDepartmentFee(int $departmentId, string $time): array
    {
        $department = Department::find($departmentId);
        if (!$department || !$department->consultation_fee_enabled) {
            return ['found' => false, 'fee' => 0];
        }

        $config = $department->consultation_fee_config ?? [];
        if (empty($config)) {
            return ['found' => false, 'fee' => 0];
        }

        foreach ($config as $item) {
            $start = $item['start'] ?? '';
            $end = $item['end'] ?? '';
            $fee = floatval($item['fee'] ?? 0);

            if (empty($start) || empty($end)) {
                continue;
            }

            if ($this->isTimeInRange($time, $start, $end)) {
                return ['found' => true, 'fee' => $fee];
            }
        }

        return ['found' => false, 'fee' => 0];
    }

    /**
     * 获取医生科室关联诊金
     *
     * @param int $doctorId 医生ID
     * @param int $departmentId 科室ID
     * @return float 诊金金额
     */
    public function getDoctorDepartmentFee(int $doctorId, int $departmentId): float
    {
        $doctorDepartment = DoctorDepartment::where('doctor_id', $doctorId)
            ->where('department_id', $departmentId)
            ->where('status', 1)
            ->first();

        if (!$doctorDepartment) {
            return 0;
        }

        return floatval($doctorDepartment->consultation_fee);
    }

    /**
     * 验证时段诊金配置
     *
     * @param array $config 时段诊金配置
     * @return array ['valid' => bool, 'errors' => array]
     */
    public function validateFeeConfig(array $config): array
    {
        $errors = [];

        if (empty($config)) {
            return ['valid' => true, 'errors' => []];
        }

        foreach ($config as $index => $item) {
            $start = $item['start'] ?? '';
            $end = $item['end'] ?? '';
            $fee = $item['fee'] ?? null;

            if (empty($start)) {
                $errors[] = "第" . ($index + 1) . "条配置：开始时间不能为空";
            } elseif (!$this->isValidTimeFormat($start)) {
                $errors[] = "第" . ($index + 1) . "条配置：开始时间格式错误，应为 HH:MM";
            }

            if (empty($end)) {
                $errors[] = "第" . ($index + 1) . "条配置：结束时间不能为空";
            } elseif (!$this->isValidTimeFormat($end)) {
                $errors[] = "第" . ($index + 1) . "条配置：结束时间格式错误，应为 HH:MM";
            }

            if ($fee === null) {
                $errors[] = "第" . ($index + 1) . "条配置：诊金不能为空";
            } elseif (!is_numeric($fee) || floatval($fee) < 0) {
                $errors[] = "第" . ($index + 1) . "条配置：诊金必须为非负数字";
            }
        }

        // 检查时段重叠
        if (empty($errors)) {
            $overlapError = $this->checkTimeOverlap($config);
            if ($overlapError) {
                $errors[] = $overlapError;
            }
        }

        return ['valid' => empty($errors), 'errors' => $errors];
    }

    /**
     * 判断时间是否在时段范围内（支持跨天时段如22:00-06:00）
     *
     * @param string $time 待判断时间 H:i
     * @param string $start 时段开始 H:i
     * @param string $end 时段结束 H:i
     * @return bool
     */
    private function isTimeInRange(string $time, string $start, string $end): bool
    {
        $timeMinutes = $this->timeToMinutes($time);
        $startMinutes = $this->timeToMinutes($start);
        $endMinutes = $this->timeToMinutes($end);

        // 跨天时段（如 22:00-06:00）
        if ($startMinutes > $endMinutes) {
            return $timeMinutes >= $startMinutes || $timeMinutes <= $endMinutes;
        }

        // 同天时段
        return $timeMinutes >= $startMinutes && $timeMinutes <= $endMinutes;
    }

    /**
     * 将时间转换为分钟数
     */
    private function timeToMinutes(string $time): int
    {
        $parts = explode(':', $time);
        return intval($parts[0]) * 60 + intval($parts[1] ?? 0);
    }

    /**
     * 验证时间格式
     */
    private function isValidTimeFormat(string $time): bool
    {
        return (bool) preg_match('/^([01]\d|2[0-3]):([0-5]\d)$/', $time);
    }

    /**
     * 检查时段重叠
     */
    private function checkTimeOverlap(array $config): ?string
    {
        $count = count($config);
        for ($i = 0; $i < $count; $i++) {
            for ($j = $i + 1; $j < $count; $j++) {
                $aStart = $this->timeToMinutes($config[$i]['start']);
                $aEnd = $this->timeToMinutes($config[$i]['end']);
                $bStart = $this->timeToMinutes($config[$j]['start']);
                $bEnd = $this->timeToMinutes($config[$j]['end']);

                if ($this->rangesOverlap($aStart, $aEnd, $bStart, $bEnd)) {
                    return "第" . ($i + 1) . "条与第" . ($j + 1) . "条配置时段重叠";
                }
            }
        }

        return null;
    }

    /**
     * 判断两个时段是否重叠（支持跨天）
     */
    private function rangesOverlap(int $aStart, int $aEnd, int $bStart, int $bEnd): bool
    {
        // A跨天
        if ($aStart > $aEnd) {
            // B也跨天
            if ($bStart > $bEnd) {
                return true; // 两个跨天时段必然重叠
            }
            // A跨天，B不跨天
            return $bStart < $aEnd || $bEnd > $aStart;
        }

        // A不跨天，B跨天
        if ($bStart > $bEnd) {
            return $aStart < $bEnd || $aEnd > $bStart;
        }

        // 都不跨天
        return $aStart < $bEnd && $aEnd > $bStart;
    }
}
