@extends('cmspro.appointment::Home.layouts.home')

@section('title', $doctor->name . ' - 出诊日历')
@section('nav-doctors', 'active')
@section('footer-doctors', 'active')

@section('content')
    {{-- 医生信息 --}}
    <div class="appt-card" style="display:flex;gap:10px;align-items:center;">
        @if($doctor->avatar)
            <img src="{{ $doctor->avatar }}" alt="{{ $doctor->name }}" style="width:45px;height:45px;border-radius:50%;object-fit:cover;">
        @else
            <div style="width:45px;height:45px;border-radius:50%;background:#e6f7ff;display:flex;align-items:center;justify-content:center;font-size:18px;">👨‍⚕️</div>
        @endif
        <div>
            <div style="font-size:16px;font-weight:bold;">{{ $doctor->name }}</div>
            <div style="font-size:12px;color:#999;">{{ $doctor->title }} · {{ $doctor->institution ? $doctor->institution->name : '' }}</div>
        </div>
    </div>

    {{-- 日历 --}}
    <div class="appt-card">
        <div class="appt-card-title">出诊日历（近14天）</div>
        <div id="calendarGrid" style="display:grid;grid-template-columns:repeat(7,1fr);gap:8px;">
            {{-- 由JS动态渲染 --}}
        </div>
        <div id="calendarLoading" style="text-align:center;padding:20px;color:#999;">加载中...</div>
    </div>

    {{-- 时段详情 --}}
    <div id="slotDetail" class="appt-card" style="display:none;">
        <div class="appt-card-title" id="slotDate"></div>
        <div id="slotList"></div>
    </div>

    <a href="/appointment/doctors/{{ $doctor->id }}" class="appt-btn appt-btn-outline appt-btn-block">← 返回医生详情</a>
@endsection

@section('script')
<script>
(function(){
    var doctorId = {{ $doctor->id }};
    var apiBase = window.APPT_CONFIG.apiBase;

    // 加载日历数据
    apptFetch(apiBase + '/calendar?doctor_id=' + doctorId)
        .then(function(res){
            document.getElementById('calendarLoading').style.display = 'none';
            if(res.code !== 0) return;

            var schedules = res.data.schedules || [];
            var specialSchedules = res.data.special_schedules || [];
            var appointmentCounts = res.data.appointment_counts || {};

            // 构建14天日历
            var html = '';
            var today = new Date();
            var weekDays = ['日','一','二','三','四','五','六'];

            for(var i = 0; i < 14; i++){
                var d = new Date(today);
                d.setDate(d.getDate() + i);
                var dateStr = d.getFullYear() + '-' + String(d.getMonth()+1).padStart(2,'0') + '-' + String(d.getDate()).padStart(2,'0');
                var dayOfWeek = d.getDay();

                // 查找该日排班
                var schedule = schedules.find(function(s){ return s.schedule_date === dateStr; });
                var special = specialSchedules.find(function(s){ return s.schedule_date === dateStr; });
                var hasSchedule = schedule || special;

                var isToday = i === 0;
                var bgStyle = hasSchedule ? 'background:#e6f7ff;border:1px solid #91d5ff;cursor:pointer;' : 'background:#f5f5f5;border:1px solid #e8e8e8;';
                if(isToday) bgStyle += 'border-color:#1e9fff;';

                html += '<div style="text-align:center;padding:8px 4px;border-radius:6px;' + bgStyle + '" data-date="' + dateStr + '" onclick="showSlots(\'' + dateStr + '\')">';
                html += '<div style="font-size:11px;color:#999;">周' + weekDays[dayOfWeek] + '</div>';
                html += '<div style="font-size:14px;font-weight:bold;">' + d.getDate() + '</div>';
                html += '<div style="font-size:10px;">' + (hasSchedule ? '有号' : '休息') + '</div>';
                html += '</div>';
            }

            document.getElementById('calendarGrid').innerHTML = html;
        })
        .catch(function(e){
            document.getElementById('calendarLoading').textContent = '加载失败';
        });
})();

function showSlots(date){
    var doctorId = {{ $doctor->id }};
    var apiBase = window.APPT_CONFIG.apiBase;

    document.getElementById('slotDate').textContent = date + ' 可预约时段';
    document.getElementById('slotDetail').style.display = 'block';
    document.getElementById('slotList').innerHTML = '<div style="text-align:center;padding:20px;color:#999;">加载中...</div>';

    apptFetch(apiBase + '/calendar?doctor_id=' + doctorId + '&start_date=' + date + '&end_date=' + date)
        .then(function(res){
            if(res.code !== 0) return;

            var schedules = res.data.schedules || [];
            var specialSchedules = res.data.special_schedules || [];
            var counts = res.data.appointment_counts || {};

            var html = '';
            var allSchedules = schedules.concat(specialSchedules);

            if(allSchedules.length === 0){
                html = '<div style="text-align:center;padding:20px;color:#999;">该日暂无排班</div>';
            } else {
                allSchedules.forEach(function(s){
                    var restShifts = s.rest_shifts || [];
                    var timeSlots = s.time_slots || [];

                    if(timeSlots.length > 0){
                        timeSlots.forEach(function(slot){
                            var key = date + '_' + slot.start;
                            var count = counts[key] ? counts[key].count : 0;
                            var available = 20 - count;
                            html += '<div style="display:flex;justify-content:space-between;align-items:center;padding:10px;border-bottom:1px solid #f0f0f0;">';
                            html += '<div><div style="font-size:14px;">' + slot.start + ' - ' + slot.end + '</div>';
                            html += '<div style="font-size:12px;color:#999;">剩余 ' + available + ' 个号源</div></div>';
                            if(available > 0){
                                html += '<a href="/appointment/appointments/create?doctor_id=' + doctorId + '&appointment_date=' + date + '&time_slot_start=' + slot.start + '&time_slot_end=' + slot.end + '" class="appt-btn appt-btn-primary appt-btn-sm">预约</a>';
                            } else {
                                html += '<span class="appt-badge appt-badge-gray">已满</span>';
                            }
                            html += '</div>';
                        });
                    } else {
                        // 常规排班显示班次
                        var shifts = ['上午','下午','晚上'];
                        shifts.forEach(function(shift, idx){
                            if(!restShifts.includes(idx)){
                                var shiftTimes = ['08:00-12:00','14:00-17:00','18:00-20:00'];
                                html += '<div style="display:flex;justify-content:space-between;align-items:center;padding:10px;border-bottom:1px solid #f0f0f0;">';
                                html += '<div><div style="font-size:14px;">' + shift + '</div>';
                                html += '<div style="font-size:12px;color:#999;">' + shiftTimes[idx] + '</div></div>';
                                html += '<a href="/appointment/appointments/create?doctor_id=' + doctorId + '&appointment_id=' + date + '&time_slot_start=' + shiftTimes[idx].split('-')[0] + '&time_slot_end=' + shiftTimes[idx].split('-')[1] + '" class="appt-btn appt-btn-primary appt-btn-sm">预约</a>';
                                html += '</div>';
                            }
                        });
                    }
                });
            }

            document.getElementById('slotList').innerHTML = html;
        });
}
</script>
@endsection
