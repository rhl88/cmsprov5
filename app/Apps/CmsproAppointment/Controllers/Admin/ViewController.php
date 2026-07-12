<?php

namespace App\Apps\CmsproAppointment\Controllers\Admin;

use Illuminate\Routing\Controller;

class ViewController extends Controller
{
    public function institutionIndex()
    {
        return view('cmspro.appointment::Admin.institutions.index');
    }

    public function institutionForm()
    {
        return view('cmspro.appointment::Admin.institutions.form');
    }

    public function departmentIndex()
    {
        return view('cmspro.appointment::Admin.departments.index');
    }

    public function departmentForm()
    {
        return view('cmspro.appointment::Admin.departments.form');
    }

    public function doctorIndex()
    {
        return view('cmspro.appointment::Admin.doctors.index');
    }

    public function doctorForm()
    {
        return view('cmspro.appointment::Admin.doctors.form');
    }

    public function scheduleIndex()
    {
        return view('cmspro.appointment::Admin.schedules.index');
    }

    public function scheduleForm()
    {
        return view('cmspro.appointment::Admin.schedules.form');
    }

    public function scheduleCalendar()
    {
        return view('cmspro.appointment::Admin.schedules.calendar');
    }

    public function specialScheduleIndex()
    {
        return view('cmspro.appointment::Admin.special_schedules.index');
    }

    public function specialScheduleForm()
    {
        return view('cmspro.appointment::Admin.special_schedules.form');
    }

    public function scheduleTemplateIndex()
    {
        return view('cmspro.appointment::Admin.schedule_templates.index');
    }

    public function scheduleTemplateForm()
    {
        return view('cmspro.appointment::Admin.schedule_templates.form');
    }

    public function appointmentIndex()
    {
        return view('cmspro.appointment::Admin.appointments.index');
    }

    public function appointmentDetail()
    {
        return view('cmspro.appointment::Admin.appointments.detail');
    }

    public function patientIndex()
    {
        return view('cmspro.appointment::Admin.patients.index');
    }

    public function diseaseIndex()
    {
        return view('cmspro.appointment::Admin.diseases.index');
    }

    public function diseaseForm()
    {
        return view('cmspro.appointment::Admin.diseases.form');
    }

    public function statisticsIndex()
    {
        return view('cmspro.appointment::Admin.statistics.index');
    }

    public function settingsIndex()
    {
        return view('cmspro.appointment::Admin.settings.index');
    }
}
