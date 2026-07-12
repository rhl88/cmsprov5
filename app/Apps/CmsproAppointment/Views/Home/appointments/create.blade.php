@extends('cmspro.appointment::Home.layouts.home')

@section('title', '预约挂号')
@section('nav-doctors', 'active')

@section('content')
    {{-- 医生信息 --}}
    <div class="appt-card" style="display:flex;gap:10px;align-items:center;">
        @if($doctor->avatar)
            <img src="{{ $doctor->avatar }}" alt="{{ $doctor->name }}" style="width:50px;height:50px;border-radius:50%;object-fit:cover;">
        @else
            <div style="width:50px;height:50px;border-radius:50%;background:#e6f7ff;display:flex;align-items:center;justify-content:center;font-size:20px;">👨‍⚕️</div>
        @endif
        <div>
            <div style="font-size:16px;font-weight:bold;">{{ $doctor->name }}</div>
            <div style="font-size:12px;color:#999;">{{ $doctor->title }} · {{ $doctor->institution ? $doctor->institution->name : '' }}</div>
        </div>
    </div>

    {{-- 预约信息 --}}
    <div class="appt-card">
        <div class="appt-card-title">预约信息</div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:10px;">
            <span class="appt-badge appt-badge-blue">📅 {{ $appointmentDate ?? '-' }}</span>
            <span class="appt-badge appt-badge-green">🕐 {{ $timeSlotStart ?? '-' }} ~ {{ $timeSlotEnd ?? '-' }}</span>
        </div>
        @if($doctor->doctorDepartments->count() > 0)
            <div style="font-size:13px;color:#999;">科室：{{ $doctor->doctorDepartments->first()->department->name ?? '-' }}</div>
        @endif
    </div>

    {{-- 预约表单 --}}
    <form id="appointmentForm" class="appt-card">
        <div class="appt-card-title">填写预约信息</div>

        {{-- 就诊人选择 --}}
        <div class="appt-form-group">
            <label class="appt-form-label">选择就诊人 *</label>
            @auth('web')
                @if($patients->count() > 0)
                    <select name="patient_id" class="appt-form-select" required>
                        <option value="">请选择就诊人</option>
                        @foreach($patients as $p)
                            <option value="{{ $p->id }}" {{ $p->is_default ? 'selected' : '' }}>{{ $p->name }} ({{ ['未知','男','女'][$p->gender] ?? '未知' }}) {{ $p->phone }}</option>
                        @endforeach
                    </select>
                    <div style="margin-top:5px;">
                        <a href="javascript:void(0)" onclick="showAddPatient()" style="font-size:12px;">+ 新增就诊人</a>
                    </div>
                @else
                    <div style="padding:10px;background:#fff7e6;border-radius:4px;margin-bottom:5px;">
                        <p style="font-size:13px;color:#fa8c16;">您还未添加就诊人，请先添加</p>
                    </div>
                    <button type="button" class="appt-btn appt-btn-primary appt-btn-sm" onclick="showAddPatient()">+ 添加就诊人</button>
                @endif
            @else
                <div style="padding:10px;background:#fff7e6;border-radius:4px;">
                    <p style="font-size:13px;color:#fa8c16;">请先 <a href="/login?redirect={{ urlencode(request()->fullUrl()) }}">登录</a> 后再预约</p>
                </div>
            @endauth
        </div>

        {{-- 主诉 --}}
        <div class="appt-form-group">
            <label class="appt-form-label">病情描述</label>
            <textarea name="consult_content" class="appt-form-input" rows="3" placeholder="请简要描述您的病情（选填）" maxlength="500"></textarea>
        </div>

        {{-- 备注 --}}
        <div class="appt-form-group">
            <label class="appt-form-label">备注</label>
            <input type="text" name="remark" class="appt-form-input" placeholder="其他备注信息（选填）" maxlength="200">
        </div>

        {{-- 隐藏字段 --}}
        <input type="hidden" name="doctor_id" value="{{ $doctor->id }}">
        <input type="hidden" name="institution_id" value="{{ $institution->id ?? $doctor->institution_id }}">
        <input type="hidden" name="department_id" value="{{ $departmentId ?? ($doctor->doctorDepartments->first()->department_id ?? '') }}">
        <input type="hidden" name="appointment_date" value="{{ $appointmentDate ?? '' }}">
        <input type="hidden" name="time_slot_start" value="{{ $timeSlotStart ?? '' }}">
        <input type="hidden" name="time_slot_end" value="{{ $timeSlotEnd ?? '' }}">
        <input type="hidden" name="hold_token" id="holdToken" value="">

        @auth('web')
            <button type="submit" class="appt-btn appt-btn-primary appt-btn-block" id="submitBtn">确认预约</button>
        @else
            <a href="/login?redirect={{ urlencode(request()->fullUrl()) }}" class="appt-btn appt-btn-primary appt-btn-block" style="text-align:center;">登录后预约</a>
        @endauth
    </form>

    <a href="/appointment/doctors/{{ $doctor->id }}/calendar" class="appt-btn appt-btn-outline appt-btn-block" style="margin-top:10px;">← 返回出诊日历</a>
@endsection

@section('script')
<script>
(function(){
    @auth('web')
    // 号源预占
    var doctorId = {{ $doctor->id }};
    var deptId = '{{ $departmentId ?? ($doctor->doctorDepartments->first()->department_id ?? "") }}';
    var apptDate = '{{ $appointmentDate ?? "" }}';
    var slotStart = '{{ $timeSlotStart ?? "" }}';
    var slotEnd = '{{ $timeSlotEnd ?? "" }}';

    if(apptDate && slotStart && slotEnd){
        apptFetch(window.APPT_CONFIG.apiBase + '/hold', {
            method: 'POST',
            body: {
                doctor_id: doctorId,
                department_id: deptId,
                appointment_date: apptDate,
                time_slot_start: slotStart,
                time_slot_end: slotEnd
            }
        }).then(function(res){
            if(res.code === 0){
                document.getElementById('holdToken').value = res.data.hold_token;
            }
        });
    }

    // 提交预约
    document.getElementById('appointmentForm').addEventListener('submit', function(e){
        e.preventDefault();
        var form = e.target;
        var patientId = form.querySelector('[name=patient_id]');
        if(!patientId || !patientId.value){
            alert('请选择就诊人');
            return;
        }

        var btn = document.getElementById('submitBtn');
        btn.disabled = true;
        btn.textContent = '提交中...';

        var data = {
            patient_id: parseInt(patientId.value),
            doctor_id: parseInt(form.querySelector('[name=doctor_id]').value),
            institution_id: parseInt(form.querySelector('[name=institution_id]').value),
            department_id: parseInt(form.querySelector('[name=department_id]').value) || 0,
            appointment_date: form.querySelector('[name=appointment_date]').value,
            time_slot_start: form.querySelector('[name=time_slot_start]').value,
            time_slot_end: form.querySelector('[name=time_slot_end]').value,
            hold_token: form.querySelector('[name=hold_token]').value,
            consult_content: form.querySelector('[name=consult_content]').value,
            remark: form.querySelector('[name=remark]').value
        };

        apptFetch(window.APPT_CONFIG.apiBase + '/appointments', {
            method: 'POST',
            body: data
        }).then(function(res){
            if(res.code === 0){
                window.location.href = '/appointment/appointments/result?appointment_id=' + res.data.appointment_id + '&order_no=' + res.data.order_no;
            } else {
                alert(res.message || '预约失败');
                btn.disabled = false;
                btn.textContent = '确认预约';
            }
        }).catch(function(){
            alert('网络错误，请重试');
            btn.disabled = false;
            btn.textContent = '确认预约';
        });
    });
    @endauth
})();

function showAddPatient(){
    var html = '<div style="padding:15px;">';
    html += '<div class="appt-form-group"><label class="appt-form-label">姓名 *</label><input type="text" id="pName" class="appt-form-input" required></div>';
    html += '<div class="appt-form-group"><label class="appt-form-label">性别 *</label><select id="pGender" class="appt-form-select"><option value="1">男</option><option value="2">女</option></select></div>';
    html += '<div class="appt-form-group"><label class="appt-form-label">手机号 *</label><input type="tel" id="pPhone" class="appt-form-input" required></div>';
    html += '<div class="appt-form-group"><label class="appt-form-label">身份证号</label><input type="text" id="pIdCard" class="appt-form-input"></div>';
    html += '<button type="button" class="appt-btn appt-btn-primary appt-btn-block" onclick="submitNewPatient()">保存就诊人</button>';
    html += '</div>';

    var modal = document.createElement('div');
    modal.id = 'patientModal';
    modal.style.cssText = 'position:fixed;top:0;left:0;right:0;bottom:0;z-index:1000;background:rgba(0,0,0,0.5);display:flex;align-items:center;justify-content:center;';
    modal.innerHTML = '<div style="background:#fff;border-radius:8px;width:90%;max-width:400px;max-height:80vh;overflow:auto;">' +
        '<div style="padding:15px;border-bottom:1px solid #f0f0f0;font-weight:bold;">新增就诊人</div>' + html + '</div>';
    modal.addEventListener('click', function(e){ if(e.target === modal) modal.remove(); });
    document.body.appendChild(modal);
}

function submitNewPatient(){
    var name = document.getElementById('pName').value.trim();
    var gender = document.getElementById('pGender').value;
    var phone = document.getElementById('pPhone').value.trim();
    var idCard = document.getElementById('pIdCard').value.trim();

    if(!name || !phone){ alert('请填写姓名和手机号'); return; }

    apptFetch(window.APPT_CONFIG.apiBase + '/patients', {
        method: 'POST',
        body: { name: name, gender: parseInt(gender), phone: phone, id_card: idCard }
    }).then(function(res){
        if(res.code === 0){
            var modal = document.getElementById('patientModal');
            if(modal) modal.remove();
            // 刷新页面以加载新就诊人
            window.location.reload();
        } else {
            alert(res.message || '添加失败');
        }
    });
}
</script>
@endsection
