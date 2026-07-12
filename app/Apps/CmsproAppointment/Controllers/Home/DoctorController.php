<?php

namespace App\Apps\CmsproAppointment\Controllers\Home;

use App\Apps\CmsproAppointment\Models\Doctor;
use App\Apps\CmsproAppointment\Models\Schedule;
use App\Apps\CmsproAppointment\Models\SpecialSchedule;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class DoctorController extends Controller
{
    /**
     * 名医列表
     */
    public function index(Request $request)
    {
        $query = Doctor::with(['institution', 'doctorDepartments.department'])
            ->where('status', 1);

        if ($keyword = $request->input('keyword')) {
            $query->where(function ($q) use ($keyword) {
                $q->where('name', 'like', "%{$keyword}%")
                  ->orWhere('specialty', 'like', "%{$keyword}%");
            });
        }

        if ($institutionId = $request->input('institution_id')) {
            $query->where('institution_id', $institutionId);
        }

        if ($departmentId = $request->input('department_id')) {
            $query->whereHas('doctorDepartments', function ($q) use ($departmentId) {
                $q->where('department_id', $departmentId)->where('status', 1);
            });
        }

        if ($request->input('is_expert')) {
            $query->where('is_expert', 1);
        }

        $query->orderBy('is_featured', 'desc')->orderBy('sort', 'asc');

        $doctors = $query->paginate(12);

        return view('cmspro.appointment::Home.doctors.index', compact('doctors'));
    }

    /**
     * 医生详情
     */
    public function show($id)
    {
        $doctor = Doctor::with(['institution', 'doctorDepartments.department'])
            ->where('status', 1)
            ->findOrFail($id);

        return view('cmspro.appointment::Home.doctors.detail', compact('doctor'));
    }

    /**
     * 出诊日历
     */
    public function calendar($id)
    {
        $doctor = Doctor::with('institution')
            ->where('status', 1)
            ->findOrFail($id);

        $startDate = now()->format('Y-m-d');
        $endDate = now()->addDays(13)->format('Y-m-d');

        $schedules = Schedule::where('doctor_id', $id)
            ->whereBetween('schedule_date', [$startDate, $endDate])
            ->where('status', 1)
            ->get();

        $specialSchedules = SpecialSchedule::where('doctor_id', $id)
            ->whereBetween('schedule_date', [$startDate, $endDate])
            ->where('status', 1)
            ->get();

        return view('cmspro.appointment::Home.doctors.calendar', compact('doctor', 'schedules', 'specialSchedules'));
    }
}
