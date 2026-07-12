<?php

namespace App\Apps\CmsproAppointment\Services;

use App\Apps\CmsproAppointment\Models\Appointment;
use App\Apps\CmsproAppointment\Models\Doctor;
use App\Apps\CmsproAppointment\Models\DoctorDepartment;
use App\Apps\CmsproAppointment\Models\Schedule;
use App\Apps\CmsproAppointment\Models\ScheduleTemplate;
use App\Apps\CmsproAppointment\Models\SpecialSchedule;
use App\Http\Responses\ApiResponse;
use App\Models\ConfigItem;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class ScheduleService
{
    public function getList(array $params): array
    {
        $query = Schedule::with(['doctor.institution', 'department']);

        if (isset($params['doctor_id']) && $params['doctor_id'] !== '') {
            $query->where('doctor_id', $params['doctor_id']);
        }

        if (isset($params['department_id']) && $params['department_id'] !== '') {
            $query->where('department_id', $params['department_id']);
        }

        if (isset($params['schedule_date_start']) && $params['schedule_date_start'] !== '') {
            $query->where('schedule_date', '>=', $params['schedule_date_start']);
        }

        if (isset($params['schedule_date_end']) && $params['schedule_date_end'] !== '') {
            $query->where('schedule_date', '<=', $params['schedule_date_end']);
        }

        if (isset($params['status']) && $params['status'] !== '') {
            $query->where('status', $params['status']);
        }

        $query->orderBy('schedule_date', 'desc')->orderBy('id', 'desc');

        $perPage = $params['per_page'] ?? 20;
        $paginator = $query->paginate($perPage);

        return ApiResponse::paginate($paginator);
    }

    /**
     * 获取排班日历数据
     */
    public function getCalendarData(array $data): array
    {
        $month = $data['month'];
        $carbonMonth = Carbon::createFromFormat('Y-m', $month);
        $startDate = $carbonMonth->copy()->startOfMonth();
        $endDate = $carbonMonth->copy()->endOfMonth();

        // 获取班次配置
        $workShifts = $this->getWorkShifts();

        // 查询该月排班记录
        $schedules = Schedule::with(['doctor.institution', 'department'])
            ->whereBetween('schedule_date', [$startDate->format('Y-m-d'), $endDate->format('Y-m-d')])
            ->get();

        // 构建 schedule_map: doctor_id_department_id_date => schedule
        $scheduleMap = [];
        foreach ($schedules as $schedule) {
            $key = $schedule->doctor_id . '_' . $schedule->department_id . '_' . $schedule->schedule_date;
            $scheduleMap[$key] = [
                'id' => $schedule->id,
                'doctor_id' => $schedule->doctor_id,
                'department_id' => $schedule->department_id,
                'schedule_date' => $schedule->schedule_date,
                'rest_shifts' => $schedule->rest_shifts ?? [],
                'remark' => $schedule->remark,
                'status' => $schedule->status,
            ];
        }

        // 查询该月特殊排班
        $specialSchedules = SpecialSchedule::with(['doctor', 'department'])
            ->whereBetween('schedule_date', [$startDate->format('Y-m-d'), $endDate->format('Y-m-d')])
            ->get();

        // 构建 special_map: doctor_id_department_id_date => special_schedule
        $specialMap = [];
        foreach ($specialSchedules as $special) {
            $key = $special->doctor_id . '_' . $special->department_id . '_' . $special->schedule_date;
            $specialMap[$key] = [
                'id' => $special->id,
                'type' => $special->type,
                'time_slots' => $special->time_slots,
                'remark' => $special->remark,
            ];
        }

        // 查询医生列表（含科室关联）
        $doctorQuery = Doctor::with(['institution', 'doctorDepartments.department'])
            ->where('status', 1);

        if (!empty($data['institution_id'])) {
            $doctorQuery->where('institution_id', $data['institution_id']);
        }
        if (!empty($data['doctor_id'])) {
            $doctorQuery->where('id', $data['doctor_id']);
        }

        $doctors = $doctorQuery->get();

        // 构建医生数据（含科室和出诊日配置）
        $doctorsData = [];
        foreach ($doctors as $doctor) {
            $departments = [];
            foreach ($doctor->doctorDepartments as $dd) {
                // 支持科室筛选
                if (!empty($data['department_id']) && $dd->department_id != $data['department_id']) {
                    continue;
                }
                $departments[] = [
                    'department_id' => $dd->department_id,
                    'department_name' => $dd->department ? $dd->department->name : '',
                    'consultation_days' => $dd->consultation_days ?? [],
                    'consultation_hours' => $dd->consultation_hours ?? [],
                ];
            }
            if (empty($departments)) {
                continue;
            }
            $doctorsData[] = [
                'id' => $doctor->id,
                'name' => $doctor->name,
                'institution_id' => $doctor->institution_id,
                'institution_name' => $doctor->institution ? $doctor->institution->name : '',
                'departments' => $departments,
            ];
        }

        // 构建该月日期列表
        $monthDays = [];
        $current = $startDate->copy();
        while ($current->lte($endDate)) {
            $monthDays[] = [
                'date' => $current->format('Y-m-d'),
                'weekday' => $current->dayOfWeekIso,
                'label' => $current->month . '月' . $current->day . '日',
            ];
            $current->addDay();
        }

        return ApiResponse::success([
            'doctors' => $doctorsData,
            'schedule_map' => $scheduleMap,
            'special_map' => $specialMap,
            'work_shifts' => $workShifts,
            'month_days' => $monthDays,
        ]);
    }

    /**
     * 批量设置出诊
     */
    public function batchWork(array $data): array
    {
        $workShifts = $this->getWorkShifts();
        $allShiftKeys = array_column($workShifts, 'key');
        // rest_shifts = 所有班次 - 出诊班次
        $restShifts = array_values(array_diff($allShiftKeys, $data['work_shifts']));

        $created = 0;
        $updated = 0;

        DB::beginTransaction();
        try {
            foreach ($data['dates'] as $date) {
                $schedule = Schedule::where('doctor_id', $data['doctor_id'])
                    ->where('department_id', $data['department_id'])
                    ->where('schedule_date', $date)
                    ->first();

                if ($schedule) {
                    $schedule->update(['rest_shifts' => $restShifts]);
                    $updated++;
                } else {
                    Schedule::create([
                        'doctor_id' => $data['doctor_id'],
                        'department_id' => $data['department_id'],
                        'schedule_date' => $date,
                        'rest_shifts' => $restShifts,
                        'status' => 1,
                    ]);
                    $created++;
                }
            }
            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            return ApiResponse::error(50001, '批量设置出诊失败：' . $e->getMessage());
        }

        return ApiResponse::success([
            'created' => $created,
            'updated' => $updated,
        ], '批量设置出诊成功');
    }

    /**
     * 批量设置休息
     */
    public function batchRest(array $data): array
    {
        $created = 0;
        $updated = 0;

        DB::beginTransaction();
        try {
            foreach ($data['dates'] as $date) {
                $schedule = Schedule::where('doctor_id', $data['doctor_id'])
                    ->where('department_id', $data['department_id'])
                    ->where('schedule_date', $date)
                    ->first();

                if ($schedule) {
                    // 合并已有休息班次
                    $existingRest = $schedule->rest_shifts ?? [];
                    $mergedRest = array_values(array_unique(array_merge($existingRest, $data['rest_shifts'])));
                    $schedule->update(['rest_shifts' => $mergedRest]);
                    $updated++;
                } else {
                    Schedule::create([
                        'doctor_id' => $data['doctor_id'],
                        'department_id' => $data['department_id'],
                        'schedule_date' => $date,
                        'rest_shifts' => $data['rest_shifts'],
                        'status' => 1,
                    ]);
                    $created++;
                }
            }
            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            return ApiResponse::error(50001, '批量设置休息失败：' . $e->getMessage());
        }

        return ApiResponse::success([
            'created' => $created,
            'updated' => $updated,
        ], '批量设置休息成功');
    }

    /**
     * 反向保存排班（日历格子点击保存）
     * 前端传入休息班次，创建或更新单条排班记录
     */
    public function reverseStore(array $data): array
    {
        $restShifts = $data['rest_shifts'] ?? [];

        $schedule = Schedule::where('doctor_id', $data['doctor_id'])
            ->where('department_id', $data['department_id'])
            ->where('schedule_date', $data['schedule_date'])
            ->first();

        try {
            if ($schedule) {
                $schedule->update([
                    'rest_shifts' => $restShifts,
                    'remark' => $data['remark'] ?? $schedule->remark,
                ]);
            } else {
                Schedule::create([
                    'doctor_id' => $data['doctor_id'],
                    'department_id' => $data['department_id'],
                    'schedule_date' => $data['schedule_date'],
                    'rest_shifts' => $restShifts,
                    'remark' => $data['remark'] ?? '',
                    'status' => 1,
                ]);
            }
        } catch (\Throwable $e) {
            return ApiResponse::error(50001, '保存排班失败：' . $e->getMessage());
        }

        return ApiResponse::success(null, '保存成功');
    }

    /**
     * 获取班次配置
     */
    protected function getWorkShifts(): array
    {
        $configItem = ConfigItem::where('code', 'app_cmspro_appointment_work_shifts')->first();
        if ($configItem && $configItem->value) {
            $decoded = json_decode($configItem->value, true);
            if (is_array($decoded) && !empty($decoded)) {
                return $decoded;
            }
        }

        // 默认班次配置
        return [
            ['name' => '上午', 'key' => 'morning', 'start' => '08:00', 'end' => '12:00'],
            ['name' => '下午', 'key' => 'afternoon', 'start' => '14:00', 'end' => '18:00'],
            ['name' => '晚间', 'key' => 'evening', 'start' => '18:00', 'end' => '21:00'],
        ];
    }
}
