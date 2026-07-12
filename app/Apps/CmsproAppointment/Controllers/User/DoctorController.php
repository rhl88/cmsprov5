<?php

namespace App\Apps\CmsproAppointment\Controllers\User;

use App\Apps\CmsproAppointment\Models\Doctor;
use App\Apps\CmsproAppointment\Models\Schedule;
use App\Apps\CmsproAppointment\Models\SpecialSchedule;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class DoctorController extends Controller
{
    /**
     * 名医列表（含筛选）
     */
    public function index(Request $request)
    {
        $query = Doctor::with(['institution', 'doctorDepartments.department'])
            ->where('status', 1);

        // 关键词搜索
        if ($keyword = $request->input('keyword')) {
            $query->where(function ($q) use ($keyword) {
                $q->where('name', 'like', "%{$keyword}%")
                  ->orWhere('specialty', 'like', "%{$keyword}%");
            });
        }

        // 机构筛选
        if ($institutionId = $request->input('institution_id')) {
            $query->where('institution_id', $institutionId);
        }

        // 科室筛选
        if ($departmentId = $request->input('department_id')) {
            $query->whereHas('doctorDepartments', function ($q) use ($departmentId) {
                $q->where('department_id', $departmentId)->where('status', 1);
            });
        }

        // 职称筛选
        if ($title = $request->input('title')) {
            $query->where('title', $title);
        }

        // 是否名医
        if ($request->input('is_expert')) {
            $query->where('is_expert', 1);
        }

        // 推荐优先
        $query->orderBy('is_featured', 'desc')->orderBy('sort', 'asc');

        $perPage = $request->input('per_page', 15);
        $doctors = $query->paginate($perPage);

        return response()->json(ApiResponse::paginate($doctors));
    }

    /**
     * 医生详情
     */
    public function show($id)
    {
        $doctor = Doctor::with(['institution', 'doctorDepartments.department'])
            ->where('status', 1)
            ->find($id);

        if (!$doctor) {
            return response()->json(ApiResponse::error(404, '医生不存在'));
        }

        return response()->json(ApiResponse::success($doctor));
    }

    /**
     * 出诊日历
     */
    public function calendar(Request $request, $id)
    {
        $doctor = Doctor::where('status', 1)->find($id);
        if (!$doctor) {
            return response()->json(ApiResponse::error(404, '医生不存在'));
        }

        $startDate = $request->input('start_date', now()->format('Y-m-d'));
        $endDate = $request->input('end_date', now()->addDays(13)->format('Y-m-d'));

        // 常规排班
        $schedules = Schedule::where('doctor_id', $id)
            ->whereBetween('schedule_date', [$startDate, $endDate])
            ->where('status', 1)
            ->get();

        // 特殊排班
        $specialSchedules = SpecialSchedule::where('doctor_id', $id)
            ->whereBetween('schedule_date', [$startDate, $endDate])
            ->where('status', 1)
            ->get();

        return response()->json(ApiResponse::success([
            'doctor' => $doctor,
            'schedules' => $schedules,
            'special_schedules' => $specialSchedules,
        ]));
    }
}
