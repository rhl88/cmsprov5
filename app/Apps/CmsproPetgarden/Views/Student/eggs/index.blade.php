@extends('petgarden::layouts.app')

@section('title', '彩蛋乐园 - 家园共育宠物园')

@section('content')
<div class="ai-header">
    <div class="header-title">🐾 彩蛋乐园</div>
    <div class="header-user">
        <span>{{ $student ? $student->name : '同学' }}</span>
        <a href="/pet/logout" style="color:#fff;font-size:13px;">退出</a>
    </div>
</div>

<div class="ai-content">
    <div class="ai-card" style="text-align:center;">
        <div style="font-size:60px;margin:20px 0;">🥚</div>
        <div style="font-size:18px;font-weight:600;margin-bottom:8px;">今日剩余敲蛋次数</div>
        <div id="remaining-taps" style="font-size:36px;font-weight:bold;color:var(--ai-accent);">-</div>
        <button onclick="tapEgg()" id="tap-btn" style="margin-top:16px;padding:12px 40px;background:var(--ai-accent);color:#fff;border:none;border-radius:20px;font-size:16px;font-weight:500;">
            🥚 敲彩蛋
        </button>
    </div>

    <div class="ai-card">
        <div class="ai-card-title">
            <span class="card-icon">🐣</span> 未孵化蛋
        </div>
        <div id="unhatched-eggs">
            <p style="color:var(--ai-text-muted);text-align:center;font-size:14px;">加载中...</p>
        </div>
    </div>

    <div class="ai-card">
        <div class="ai-card-title">
            <span class="card-icon">📜</span> 敲蛋记录
        </div>
        <div id="egg-records">
            <p style="color:var(--ai-text-muted);text-align:center;font-size:14px;">加载中...</p>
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

    loadEggData();

    function loadEggData() {
        fetch('/api/pet/student/eggs', {
            headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' }
        }).then(function(r) { return r.json(); })
        .then(function(res) {
            if (res.code === 0 && res.data) {
                document.getElementById('remaining-taps').textContent = res.data.remaining_taps;

                // 未孵化蛋
                var eggsContainer = document.getElementById('unhatched-eggs');
                if (res.data.unhatched_eggs && res.data.unhatched_eggs.length > 0) {
                    var eggsHtml = '';
                    res.data.unhatched_eggs.forEach(function(e) {
                        eggsHtml += '<div style="display:flex;justify-content:space-between;align-items:center;padding:10px 0;border-bottom:1px solid var(--ai-border);">' +
                            '<span>🥚 ' + (e.pet_type ? e.pet_type.name : '神秘蛋') + '</span>' +
                            '<a href="/pet/student/eggs/hatch?egg_id=' + e.id + '" style="color:var(--ai-accent);font-size:13px;">去孵化 →</a>' +
                            '</div>';
                    });
                    eggsContainer.innerHTML = eggsHtml;
                } else {
                    eggsContainer.innerHTML = '<p style="color:var(--ai-text-muted);text-align:center;font-size:14px;">暂无未孵化蛋，快去敲蛋吧！</p>';
                }

                // 敲蛋记录
                var recordsContainer = document.getElementById('egg-records');
                if (res.data.records && res.data.records.length > 0) {
                    var recordsHtml = '';
                    res.data.records.forEach(function(r) {
                        recordsHtml += '<div style="padding:8px 0;border-bottom:1px solid var(--ai-border);">' +
                            '<div style="display:flex;justify-content:space-between;">' +
                            '<span style="font-size:13px;">' + (r.content || '敲蛋') + '</span>' +
                            '<span style="color:var(--ai-text-light);font-size:12px;">' + (r.create_time || '') + '</span>' +
                            '</div></div>';
                    });
                    recordsContainer.innerHTML = recordsHtml;
                } else {
                    recordsContainer.innerHTML = '<p style="color:var(--ai-text-muted);text-align:center;font-size:14px;">暂无记录</p>';
                }
            }
        });
    }

    function tapEgg() {
        var btn = document.getElementById('tap-btn');
        btn.disabled = true;
        btn.textContent = '敲蛋中...';

        fetch('/api/pet/student/eggs/tap', {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json', 'Content-Type': 'application/json' }
        }).then(function(r) { return r.json(); })
        .then(function(res) {
            btn.disabled = false;
            btn.textContent = '🥚 敲彩蛋';
            if (res.code === 0) {
                var petName = res.data.record && res.data.record.pet_type ? res.data.record.pet_type.name : '神秘宠物';
                alert('恭喜获得 ' + petName + ' 宠物蛋！');
                loadEggData();
            } else {
                alert(res.message || '敲蛋失败');
            }
        }).catch(function() {
            btn.disabled = false;
            btn.textContent = '🥚 敲彩蛋';
        });
    }
</script>
@endsection
