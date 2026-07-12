<?php

namespace App\Apps\CmsproAppointment\Controllers\User;

use Illuminate\Routing\Controller;

class ViewController extends Controller
{
    /**
     * 预约首页
     */
    public function index()
    {
        return view('cmspro.appointment::User.index');
    }

    /**
     * 机构浏览
     */
    public function institutions()
    {
        return view('cmspro.appointment::User.institutions.index');
    }

    /**
     * 名医浏览
     */
    public function doctors()
    {
        return view('cmspro.appointment::User.doctors.index');
    }

    /**
     * 我的预约
     */
    public function appointments()
    {
        return view('cmspro.appointment::User.appointments.index');
    }

    /**
     * 预约详情
     */
    public function appointmentDetail()
    {
        return view('cmspro.appointment::User.appointments.detail');
    }

    /**
     * 就诊人管理
     */
    public function patients()
    {
        return view('cmspro.appointment::User.patients.index');
    }
}
