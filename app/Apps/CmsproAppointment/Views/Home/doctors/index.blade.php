@extends('cmspro.appointment::Home.layouts.home')

@section('title', '名医列表')
@section('nav-doctors', 'active')
@section('footer-doctors', 'active')

@section('content')
    {{-- 搜索筛选 --}}
    <div class="appt-card">
        <form action="/appointment/doctors" method="get" style="display:flex;gap:8px;flex-wrap:wrap;">
            <input type="text" name="keyword" class="appt-form-input" placeholder="搜索医生姓名/专长" value="{{ request('keyword', '') }}" style="flex:1;min-width:150px;">
            @if(request('institution_id'))
                <input type="hidden" name="institution_id" value="{{ request('institution_id') }}">
            @endif
            <select name="title" class="appt-form-select" style="width:auto;min-width:100px;">
                <option value="">全部职称</option>
                <option value="主任医师" {{ request('title') == '主任医师' ? 'selected' : '' }}>主任医师</option>
                <option value="副主任医师" {{ request('title') == '副主任医师' ? 'selected' : '' }}>副主任医师</option>
                <option value="主治医师" {{ request('title') == '主治医师' ? 'selected' : '' }}>主治医师</option>
            </select>
            <label style="display:flex;align-items:center;gap:4px;font-size:13px;">
                <input type="checkbox" name="is_expert" value="1" {{ request('is_expert') ? 'checked' : '' }}> 仅名医
            </label>
            <button type="submit" class="appt-btn appt-btn-primary appt-btn-sm">搜索</button>
        </form>
    </div>

    {{-- 医生列表 --}}
    @if($doctors->count() > 0)
        @foreach($doctors as $doc)
            <a href="/appointment/doctors/{{ $doc->id }}" class="appt-card" style="text-decoration:none;color:#333;display:flex;gap:12px;">
                @if($doc->avatar)
                    <img src="{{ $doc->avatar }}" alt="{{ $doc->name }}" style="width:55px;height:55px;border-radius:50%;object-fit:cover;">
                @else
                    <div style="width:55px;height:55px;border-radius:50%;background:#e6f7ff;display:flex;align-items:center;justify-content:center;font-size:22px;flex-shrink:0;">👨‍⚕️</div>
                @endif
                <div style="flex:1;">
                    <div style="font-size:16px;font-weight:bold;margin-bottom:3px;">
                        {{ $doc->name }}
                        <span style="font-size:12px;color:#999;font-weight:normal;">{{ $doc->title }}</span>
                        @if($doc->is_expert)<span class="appt-badge appt-badge-red">名医</span>@endif
                        @if($doc->is_featured)<span class="appt-badge appt-badge-orange">推荐</span>@endif
                    </div>
                    <div style="font-size:12px;color:#999;">{{ $doc->institution ? $doc->institution->name : '' }}</div>
                    @if($doc->specialty)
                        <div style="font-size:13px;color:#666;margin-top:2px;">专长：{{ \Illuminate\Support\Str::limit($doc->specialty, 40) }}</div>
                    @endif
                </div>
                <span class="appt-btn appt-btn-primary appt-btn-sm" style="align-self:center;">预约</span>
            </a>
        @endforeach

        <div class="appt-pagination">
            {{ $doctors->withQueryString()->links() }}
        </div>
    @else
        <div class="appt-empty">
            <div style="font-size:40px;margin-bottom:10px;">👨‍⚕️</div>
            <p>暂无医生信息</p>
        </div>
    @endif
@endsection
