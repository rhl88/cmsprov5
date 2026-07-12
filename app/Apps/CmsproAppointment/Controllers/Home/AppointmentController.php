<?php

namespace App\Apps\CmsproAppointment\Controllers\Home;

use App\Apps\CmsproAppointment\Models\Doctor;
use App\Apps\CmsproAppointment\Models\Institution;
use App\Apps\CmsproAppointment\Models\Patient;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class AppointmentController extends Controller
{
    /**
     * 预约创建页面
     */
    public function create(Request $request)
    {
        $doctorId = $request->input('doctor_id');
        $institutionId = $request->input('institution_id');
        $departmentId = $request->input('department_id');
        $appointmentDate = $request->input('appointment_date');
        $timeSlotStart = $request->input('time_slot_start');
        $timeSlotEnd = $request->input('time_slot_end');

        $doctor = Doctor::with(['institution', 'doctorDepartments.department'])
            ->where('status', 1)
            ->findOrFail($doctorId);

        $institution = Institution::where('status', 1)->find($institutionId ?? $doctor->institution_id);

        // 获取用户就诊人列表
        $patients = [];
        if (auth('web')->check()) {
            $patients = Patient::where('user_id', auth('web')->id())
                ->where('status', 1)
                ->orderBy('is_default', 'desc')
                ->get();
        }

        return view('cmspro.appointment::Home.appointments.create', compact(
            'doctor', 'institution', 'departmentId', 'patients',
            'appointmentDate', 'timeSlotStart', 'timeSlotEnd'
        ));
    }

    /**
     * 预约结果页面
     */
    public function result(Request $request)
    {
        $appointmentId = $request->input('appointment_id');
        $orderNo = $request->input('order_no');

        return view('cmspro.appointment::Home.appointments.result', compact('appointmentId', 'orderNo'));
    }
}
