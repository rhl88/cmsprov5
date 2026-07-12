<?php

namespace App\Apps\CmsproAppointment\Controllers\Api;

use App\Apps\CmsproAppointment\Models\Appointment;
use App\Apps\CmsproAppointment\Models\Schedule;
use App\Apps\CmsproAppointment\Models\SpecialSchedule;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class CalendarApiController extends Controller
{
    /**
     * 获取号源日历数据
     */
    public function getCalendar(Request $request)
    {
        $validated = $request->validate([
            'doctor_id' => 'required|integer',
            'department_id' => 'nullable|integer',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date',
        ]);

        $doctorId = $validated['doctor_id'];
        $departmentId = $validated['department_id'] ?? null;
        $startDate = $validated['start_date'] ?? now()->format('Y-m-d');
        $endDate = $validated['end_date'] ?? now()->addDays(13)->format('Y-m-d');

        // 常规排班
        $scheduleQuery = Schedule::where('doctor_id', $doctorId)
            ->whereBetween('schedule_date', [$startDate, $endDate])
            ->where('status', 1);

        if ($departmentId) {
            $scheduleQuery->where('department_id', $departmentId);
        }

        $schedules = $scheduleQuery->get();

        // 特殊排班
        $specialQuery = SpecialSchedule::where('doctor_id', $doctorId)
            ->whereBetween('schedule_date', [$startDate, $endDate])
            ->where('status', 1);

        if ($departmentId) {
            $specialQuery->where('department_id', $departmentId);
        }

        $specialSchedules = $specialQuery->get();

        // 统计每个日期的已预约数量
        $appointmentCounts = Appointment::where('doctor_id', $doctorId)
            ->whereBetween('appointment_date', [$startDate, $endDate])
            ->whereIn('status', Appointment::VALID_STATUSES)
            ->when($departmentId, function ($q) use ($departmentId) {
                $q->where('department_id', $departmentId);
            })
            ->selectRaw('appointment_date, time_slot_start, time_slot_end, count(*) as count')
            ->groupBy('appointment_date', 'time_slot_start', 'time_slot_end')
            ->get()
            ->keyBy(function ($item) {
                return $item->appointment_date . '_' . $item->time_slot_start;
            });

        return response()->json(ApiResponse::success([
            'schedules' => $schedules,
            'special_schedules' => $specialSchedules,
            'appointment_counts' => $appointmentCounts,
        ]));
    }
}
