@extends('cmspro.appointment::Home.layouts.home')

@section('title', $doctor->name . ' - 医生详情')
@section('nav-doctors', 'active')
@section('footer-doctors', 'active')

@section('content')
    {{-- 医生信息 --}}
    <div class="appt-card" style="text-align:center;">
        @if($doctor->avatar)
            <img src="{{ $doctor->avatar }}" alt="{{ $doctor->name }}" style="width:80px;height:80px;border-radius:50%;object-fit:cover;margin-bottom:10px;">
        @else
            <div style="width:80px;height:80px;border-radius:50%;background:#e6f7ff;display:flex;align-items:center;justify-content:center;font-size:32px;margin:0 auto 10px;">👨‍⚕️</div>
        @endif
        <h2 style="font-size:20px;margin-bottom:5px;">{{ $doctor->name }}</h2>
        <div style="margin-bottom:5px;">
            <span class="appt-badge appt-badge-blue">{{ $doctor->title }}</span>
            @if($doctor->is_expert)<span class="appt-badge appt-badge-red">名医</span>@endif
        </div>
        <div style="font-size:13px;color:#999;">{{ $doctor->institution ? $doctor->institution->name : '' }}</div>
    </div>

    {{-- 专长 --}}
    @if($doctor->specialty)
    <div class="appt-card">
        <div class="appt-card-title">擅长领域</div>
        <div style="font-size:14px;color:#666;line-height:1.8;">{{ $doctor->specialty }}</div>
    </div>
    @endif

    {{-- 简介 --}}
    @if($doctor->introduction)
    <div class="appt-card">
        <div class="appt-card-title">医生简介</div>
        <div style="font-size:14px;color:#666;line-height:1.8;">{{ $doctor->introduction }}</div>
    </div>
    @endif

    {{-- 所属科室 --}}
    @if($doctor->doctorDepartments->count() > 0)
    <div class="appt-card">
        <div class="appt-card-title">所属科室</div>
        @foreach($doctor->doctorDepartments as $dd)
            @if($dd->department)
                <span class="appt-badge appt-badge-blue" style="margin-right:5px;margin-bottom:5px;">{{ $dd->department->name }}</span>
            @endif
        @endforeach
    </div>
    @endif

    {{-- 操作按钮 --}}
    <a href="/appointment/doctors/{{ $doctor->id }}/calendar" class="appt-btn appt-btn-primary appt-btn-block" style="margin-bottom:10px;">📅 查看出诊日历</a>
    <a href="/appointment/doctors" class="appt-btn appt-btn-outline appt-btn-block">← 返回医生列表</a>
@endsection
