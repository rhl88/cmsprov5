@extends('cmspro.appointment::Home.layouts.home')

@section('title', '预约结果')

@section('content')
    <div class="appt-card" style="text-align:center;padding:40px 15px;">
        <div style="font-size:60px;margin-bottom:15px;">✅</div>
        <h2 style="font-size:20px;margin-bottom:10px;">预约提交成功！</h2>
        @if($orderNo)
            <p style="font-size:14px;color:#999;margin-bottom:5px;">订单号：{{ $orderNo }}</p>
        @endif
        @if($appointmentId)
            <p style="font-size:14px;color:#999;margin-bottom:20px;">预约ID：{{ $appointmentId }}</p>
        @endif
        <p style="font-size:13px;color:#999;margin-bottom:20px;">请等待医院确认，确认后您将收到通知</p>

        <div style="display:flex;gap:10px;justify-content:center;">
            <a href="/appointment" class="appt-btn appt-btn-primary">返回首页</a>
            <a href="/appointment/doctors" class="appt-btn appt-btn-outline">继续预约</a>
        </div>
    </div>
@endsection
