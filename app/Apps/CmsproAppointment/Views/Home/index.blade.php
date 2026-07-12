@extends('cmspro.appointment::Home.layouts.home')

@section('title', '名医预约')
@section('nav-home', 'active')
@section('footer-home', 'active')

@section('content')
    {{-- 搜索栏 --}}
    <div class="appt-card" style="text-align:center;padding:30px 15px;">
        <h2 style="font-size:22px;margin-bottom:15px;">🏥 名医预约挂号平台</h2>
        <form action="/appointment/search" method="get" style="max-width:500px;margin:0 auto;">
            <div style="display:flex;gap:8px;">
                <input type="text" name="keyword" class="appt-form-input" placeholder="搜索医院、医生、科室..." style="flex:1;">
                <button type="submit" class="appt-btn appt-btn-primary">搜索</button>
            </div>
        </form>
    </div>

    {{-- 快捷入口 --}}
    <div class="appt-card">
        <div class="appt-card-title">快捷入口</div>
        <div class="appt-grid appt-grid-4">
            <a href="/appointment/institutions" class="appt-card" style="text-align:center;text-decoration:none;color:#333;margin-bottom:0;">
                <div style="font-size:28px;margin-bottom:5px;">🏥</div>
                <div style="font-size:13px;">找医院</div>
            </a>
            <a href="/appointment/doctors" class="appt-card" style="text-align:center;text-decoration:none;color:#333;margin-bottom:0;">
                <div style="font-size:28px;margin-bottom:5px;">👨‍⚕️</div>
                <div style="font-size:13px;">找医生</div>
            </a>
            <a href="/appointment/doctors?is_expert=1" class="appt-card" style="text-align:center;text-decoration:none;color:#333;margin-bottom:0;">
                <div style="font-size:28px;margin-bottom:5px;">⭐</div>
                <div style="font-size:13px;">名医推荐</div>
            </a>
            <a href="/appointment/search" class="appt-card" style="text-align:center;text-decoration:none;color:#333;margin-bottom:0;">
                <div style="font-size:28px;margin-bottom:5px;">🔍</div>
                <div style="font-size:13px;">搜索</div>
            </a>
        </div>
    </div>

    {{-- 推荐机构 --}}
    @if($featuredInstitutions->count() > 0)
    <div class="appt-card">
        <div class="appt-card-title">推荐机构</div>
        <div class="appt-grid appt-grid-3">
            @foreach($featuredInstitutions as $inst)
                <a href="/appointment/institutions/{{ $inst->id }}" class="appt-card" style="text-decoration:none;color:#333;margin-bottom:0;">
                    @if($inst->logo)
                        <img src="{{ $inst->logo }}" alt="{{ $inst->name }}" style="height:60px;object-fit:contain;margin-bottom:8px;">
                    @else
                        <div style="font-size:32px;margin-bottom:8px;">🏥</div>
                    @endif
                    <div style="font-size:14px;font-weight:bold;margin-bottom:4px;">{{ $inst->name }}</div>
                    <div style="font-size:12px;color:#999;">{{ $inst->level ?? '' }} {{ $inst->province ?? '' }}{{ $inst->city ?? '' }}</div>
                </a>
            @endforeach
        </div>
    </div>
    @endif

    {{-- 推荐名医 --}}
    @if($featuredDoctors->count() > 0)
    <div class="appt-card">
        <div class="appt-card-title">推荐名医</div>
        <div class="appt-grid appt-grid-2">
            @foreach($featuredDoctors as $doc)
                <a href="/appointment/doctors/{{ $doc->id }}" class="appt-card" style="text-decoration:none;color:#333;margin-bottom:0;display:flex;gap:12px;align-items:center;">
                    @if($doc->avatar)
                        <img src="{{ $doc->avatar }}" alt="{{ $doc->name }}" style="width:50px;height:50px;border-radius:50%;object-fit:cover;">
                    @else
                        <div style="width:50px;height:50px;border-radius:50%;background:#e6f7ff;display:flex;align-items:center;justify-content:center;font-size:20px;">👨‍⚕️</div>
                    @endif
                    <div style="flex:1;">
                        <div style="font-size:15px;font-weight:bold;">{{ $doc->name }} <span style="font-size:12px;color:#999;font-weight:normal;">{{ $doc->title }}</span></div>
                        <div style="font-size:12px;color:#999;">{{ $doc->institution ? $doc->institution->name : '' }}</div>
                        <div style="font-size:12px;color:#666;margin-top:2px;">{{ \Illuminate\Support\Str::limit($doc->specialty ?? '', 30) }}</div>
                    </div>
                </a>
            @endforeach
        </div>
    </div>
    @endif
@endsection
