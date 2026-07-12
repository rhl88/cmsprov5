@extends('petgarden::layouts.app')

@section('title', '孵化宠物 - 家园共育宠物园')

@section('content')
<div class="ai-header">
    <div class="header-title">🐾 孵化宠物</div>
    <div class="header-user">
        <span>{{ $student ? $student->name : '同学' }}</span>
        <a href="/pet/logout" style="color:#fff;font-size:13px;">退出</a>
    </div>
</div>

<div class="ai-content">
    <div class="ai-card" style="text-align:center;">
        <div style="font-size:80px;margin:20px 0;">🥚→🐣</div>
        <div style="font-size:18px;font-weight:600;margin-bottom:16px;">给你的新宠物起个名字吧！</div>
        <form id="hatch-form">
            <input type="hidden" id="egg-id" value="{{ request('egg_id', '') }}">
            <div style="margin-bottom:16px;">
                <input type="text" id="pet-name" placeholder="给宠物起个名字" maxlength="30" style="width:100%;padding:10px 14px;border:1px solid var(--ai-border);border-radius:8px;font-size:16px;text-align:center;">
            </div>
            <button type="button" onclick="hatchEgg()" style="width:100%;padding:12px;background:var(--ai-accent);color:#fff;border:none;border-radius:20px;font-size:16px;font-weight:500;">
                🐣 开始孵化
            </button>
        </form>
    </div>

    <div class="ai-card">
        <div class="ai-card-title">
            <span class="card-icon">💡</span> 孵化说明
        </div>
        <div style="font-size:13px;color:var(--ai-text-light);line-height:1.8;">
            <p>• 每次只能孵化一只宠物蛋</p>
            <p>• 如果还有未满级的宠物，暂时不能孵化新蛋</p>
            <p>• 孵化后的宠物将成为你的家庭宠物</p>
            <p>• 好好照顾它，让它升级到满级可以解锁更多敲蛋次数！</p>
        </div>
    </div>
</div>

<div class="ai-footer">
    <div class="ai-tab-bar">
        <a class="ai-tab-item" href="/pet/student">
            <span class="tab-icon">🏠</span>
            <span>首页</span>
        </a>
        <a class="ai-tab-item" href="/pet/student/pets">
            <span class="tab-icon">🐾</span>
            <span>宠物</span>
        </a>
        <a class="ai-tab-item active" href="/pet/student/eggs">
            <span class="tab-icon">🥚</span>
            <span>彩蛋</span>
        </a>
        <a class="ai-tab-item" href="/pet/student/tasks">
            <span class="tab-icon">📋</span>
            <span>任务</span>
        </a>
    </div>
</div>

<script>
    var csrfToken = '{{ csrf_token() }}';

    function hatchEgg() {
        var eggId = document.getElementById('egg-id').value;
        var petName = document.getElementById('pet-name').value.trim();

        if (!eggId) {
            alert('缺少宠物蛋信息');
            return;
        }
        if (!petName) {
            alert('请给宠物起个名字');
            return;
        }

        fetch('/api/pet/student/eggs/hatch', {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrfToken, 'Content-Type': 'application/json', 'Accept': 'application/json' },
            body: JSON.stringify({ egg_id: parseInt(eggId), pet_name: petName })
        }).then(function(r) { return r.json(); })
        .then(function(res) {
            if (res.code === 0) {
                alert('孵化成功！你获得了一只新宠物：' + petName);
                window.location.href = '/pet/student/eggs';
            } else {
                alert(res.message || '孵化失败');
            }
        });
    }
</script>
@endsection
