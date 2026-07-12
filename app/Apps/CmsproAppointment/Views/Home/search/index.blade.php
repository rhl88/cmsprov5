@extends('cmspro.appointment::Home.layouts.home')

@section('title', '搜索')
@section('nav-search', 'active')
@section('footer-search', 'active')

@section('content')
    {{-- 搜索栏 --}}
    <div class="appt-card">
        <form action="/appointment/search" method="get" style="display:flex;gap:8px;">
            <input type="text" name="keyword" class="appt-form-input" placeholder="搜索医院、医生、科室..." value="{{ $keyword }}" style="flex:1;" required>
            <button type="submit" class="appt-btn appt-btn-primary appt-btn-sm">搜索</button>
        </form>
        <div style="margin-top:8px;display:flex;gap:10px;">
            <label style="font-size:13px;">
                <input type="radio" name="type" value="all" {{ $type === 'all' ? 'checked' : '' }} formmethod="get"> 全部
            </label>
            <label style="font-size:13px;">
                <input type="radio" name="type" value="institution" {{ $type === 'institution' ? 'checked' : '' }} formmethod="get"> 机构
            </label>
            <label style="font-size:13px;">
                <input type="radio" name="type" value="doctor" {{ $type === 'doctor' ? 'checked' : '' }} formmethod="get"> 医生
            </label>
        </div>
    </div>

    @if($keyword)
        {{-- 机构搜索结果 --}}
        @if($type === 'all' || $type === 'institution')
            <div class="appt-card">
                <div class="appt-card-title">医院 ({{ $institutions->count() }})</div>
                @if($institutions->count() > 0)
                    @foreach($institutions as $inst)
                        <a href="/appointment/institutions/{{ $inst->id }}" style="display:flex;gap:10px;padding:10px 0;border-bottom:1px solid #f0f0f0;text-decoration:none;color:#333;">
                            <div style="width:40px;height:40px;border-radius:8px;background:#e6f7ff;display:flex;align-items:center;justify-content:center;font-size:18px;flex-shrink:0;">🏥</div>
                            <div style="flex:1;">
                                <div style="font-size:14px;font-weight:bold;">{{ $inst->name }}</div>
                                <div style="font-size:12px;color:#999;">{{ $inst->level ?? '' }} {{ $inst->province ?? '' }}{{ $inst->city ?? '' }}</div>
                            </div>
                        </a>
                    @endforeach
                @else
                    <div style="text-align:center;padding:15px;color:#999;font-size:13px;">未找到相关机构</div>
                @endif
            </div>
        @endif

        {{-- 医生搜索结果 --}}
        @if($type === 'all' || $type === 'doctor')
            <div class="appt-card">
                <div class="appt-card-title">医生 ({{ $doctors->count() }})</div>
                @if($doctors->count() > 0)
                    @foreach($doctors as $doc)
                        <a href="/appointment/doctors/{{ $doc->id }}" style="display:flex;gap:10px;padding:10px 0;border-bottom:1px solid #f0f0f0;text-decoration:none;color:#333;">
                            <div style="width:40px;height:40px;border-radius:50%;background:#e6f7ff;display:flex;align-items:center;justify-content:center;font-size:16px;flex-shrink:0;">👨‍⚕️</div>
                            <div style="flex:1;">
                                <div style="font-size:14px;font-weight:bold;">{{ $doc->name }} <span style="font-size:12px;color:#999;font-weight:normal;">{{ $doc->title }}</span></div>
                                <div style="font-size:12px;color:#999;">{{ $doc->institution ? $doc->institution->name : '' }}</div>
                                <div style="font-size:12px;color:#666;">{{ \Illuminate\Support\Str::limit($doc->specialty ?? '', 30) }}</div>
                            </div>
                            <span class="appt-btn appt-btn-primary appt-btn-sm" style="align-self:center;">预约</span>
                        </a>
                    @endforeach
                @else
                    <div style="text-align:center;padding:15px;color:#999;font-size:13px;">未找到相关医生</div>
                @endif
            </div>
        @endif
    @else
        <div class="appt-empty">
            <div style="font-size:40px;margin-bottom:10px;">🔍</div>
            <p>输入关键词搜索医院或医生</p>
        </div>
    @endif
@endsection
