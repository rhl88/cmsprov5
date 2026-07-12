@extends('cmspro.appointment::Home.layouts.home')

@section('title', '机构列表')
@section('nav-institutions', 'active')
@section('footer-institutions', 'active')

@section('content')
    {{-- 搜索筛选 --}}
    <div class="appt-card">
        <form action="/appointment/institutions" method="get" style="display:flex;gap:8px;flex-wrap:wrap;">
            <input type="text" name="keyword" class="appt-form-input" placeholder="搜索机构名称" value="{{ request('keyword', '') }}" style="flex:1;min-width:150px;">
            <select name="type" class="appt-form-select" style="width:auto;min-width:100px;">
                <option value="">全部类型</option>
                <option value="1" {{ request('type') == '1' ? 'selected' : '' }}>综合医院</option>
                <option value="2" {{ request('type') == '2' ? 'selected' : '' }}>专科医院</option>
                <option value="3" {{ request('type') == '3' ? 'selected' : '' }}>社区卫生</option>
                <option value="4" {{ request('type') == '4' ? 'selected' : '' }}>诊所</option>
            </select>
            <button type="submit" class="appt-btn appt-btn-primary appt-btn-sm">搜索</button>
        </form>
    </div>

    {{-- 机构列表 --}}
    @if($institutions->count() > 0)
        @foreach($institutions as $inst)
            <a href="/appointment/institutions/{{ $inst->id }}" class="appt-card" style="text-decoration:none;color:#333;display:flex;gap:12px;">
                @if($inst->logo)
                    <img src="{{ $inst->logo }}" alt="{{ $inst->name }}" style="width:80px;height:80px;border-radius:8px;object-fit:cover;">
                @else
                    <div style="width:80px;height:80px;border-radius:8px;background:#e6f7ff;display:flex;align-items:center;justify-content:center;font-size:32px;flex-shrink:0;">🏥</div>
                @endif
                <div style="flex:1;">
                    <div style="font-size:16px;font-weight:bold;margin-bottom:4px;">
                        {{ $inst->name }}
                        @if($inst->is_featured)
                            <span class="appt-badge appt-badge-red">推荐</span>
                        @endif
                    </div>
                    <div style="font-size:13px;color:#999;margin-bottom:2px;">
                        @if($inst->level)<span class="appt-badge appt-badge-blue">{{ $inst->level }}</span>@endif
                        @if($inst->type == 1)<span class="appt-badge appt-badge-green">综合医院</span>@endif
                        @if($inst->type == 2)<span class="appt-badge appt-badge-orange">专科医院</span>@endif
                    </div>
                    <div style="font-size:12px;color:#999;">📍 {{ $inst->province ?? '' }}{{ $inst->city ?? '' }}{{ $inst->district ?? '' }}{{ $inst->address ?? '' }}</div>
                    @if($inst->phone)<div style="font-size:12px;color:#999;">📞 {{ $inst->phone }}</div>@endif
                </div>
            </a>
        @endforeach

        {{-- 分页 --}}
        <div class="appt-pagination">
            {{ $institutions->withQueryString()->links() }}
        </div>
    @else
        <div class="appt-empty">
            <div style="font-size:40px;margin-bottom:10px;">🏥</div>
            <p>暂无机构信息</p>
        </div>
    @endif
@endsection
