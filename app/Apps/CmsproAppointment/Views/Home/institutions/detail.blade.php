@extends('cmspro.appointment::Home.layouts.home')

@section('title', $institution->name)
@section('nav-institutions', 'active')
@section('footer-institutions', 'active')

@section('content')
    {{-- 机构信息 --}}
    <div class="appt-card">
        <div style="display:flex;gap:15px;margin-bottom:15px;">
            @if($institution->logo)
                <img src="{{ $institution->logo }}" alt="{{ $institution->name }}" style="width:80px;height:80px;border-radius:8px;object-fit:cover;">
            @else
                <div style="width:80px;height:80px;border-radius:8px;background:#e6f7ff;display:flex;align-items:center;justify-content:center;font-size:32px;flex-shrink:0;">🏥</div>
            @endif
            <div>
                <h2 style="font-size:18px;margin-bottom:5px;">{{ $institution->name }}</h2>
                <div style="margin-bottom:3px;">
                    @if($institution->level)<span class="appt-badge appt-badge-blue">{{ $institution->level }}</span>@endif
                    @if($institution->is_featured)<span class="appt-badge appt-badge-red">推荐</span>@endif
                </div>
                <div style="font-size:13px;color:#999;">📍 {{ $institution->province ?? '' }}{{ $institution->city ?? '' }}{{ $institution->district ?? '' }}{{ $institution->address ?? '' }}</div>
                @if($institution->phone)<div style="font-size:13px;color:#999;">📞 {{ $institution->phone }}</div>@endif
            </div>
        </div>
        @if($institution->introduction)
            <div style="font-size:14px;color:#666;line-height:1.8;border-top:1px solid #f0f0f0;padding-top:10px;">{{ $institution->introduction }}</div>
        @endif
    </div>

    {{-- 科室列表 --}}
    @if($institution->departments->count() > 0)
    <div class="appt-card">
        <div class="appt-card-title">科室列表</div>
        <div class="appt-grid appt-grid-3">
            @foreach($institution->departments as $dept)
                <a href="/appointment/doctors?institution_id={{ $institution->id }}&department_id={{ $dept->id }}" class="appt-card" style="text-align:center;text-decoration:none;color:#333;margin-bottom:0;">
                    <div style="font-size:20px;margin-bottom:4px;">📋</div>
                    <div style="font-size:13px;">{{ $dept->name }}</div>
                </a>
            @endforeach
        </div>
    </div>
    @endif

    {{-- 医生列表 --}}
    @if($doctors->count() > 0)
    <div class="appt-card">
        <div class="appt-card-title">医生列表</div>
        @foreach($doctors as $doc)
            <a href="/appointment/doctors/{{ $doc->id }}" style="display:flex;gap:10px;padding:10px 0;border-bottom:1px solid #f0f0f0;text-decoration:none;color:#333;">
                @if($doc->avatar)
                    <img src="{{ $doc->avatar }}" alt="{{ $doc->name }}" style="width:45px;height:45px;border-radius:50%;object-fit:cover;">
                @else
                    <div style="width:45px;height:45px;border-radius:50%;background:#e6f7ff;display:flex;align-items:center;justify-content:center;font-size:18px;flex-shrink:0;">👨‍⚕️</div>
                @endif
                <div style="flex:1;">
                    <div style="font-size:15px;font-weight:bold;">{{ $doc->name }} <span style="font-size:12px;color:#999;font-weight:normal;">{{ $doc->title }}</span></div>
                    <div style="font-size:12px;color:#666;">{{ \Illuminate\Support\Str::limit($doc->specialty ?? '', 40) }}</div>
                </div>
                <span class="appt-btn appt-btn-primary appt-btn-sm" style="align-self:center;">预约</span>
            </a>
        @endforeach
    </div>
    @endif

    <a href="/appointment/institutions" class="appt-btn appt-btn-outline appt-btn-block" style="margin-top:10px;">← 返回机构列表</a>
@endsection
