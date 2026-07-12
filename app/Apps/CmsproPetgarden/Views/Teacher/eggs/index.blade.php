@extends('petgarden::layouts.app')

@section('title', '彩蛋管理 - 家园共育宠物园')

@section('content')
<div class="ai-header">
    <div class="header-title">🐾 彩蛋管理</div>
    <div class="header-user">
        <span>{{ $teacher ? $teacher->name : '老师' }}</span>
        <a href="/pet/logout" style="color:#fff;font-size:13px;">退出</a>
    </div>
</div>

<div class="ai-content">
    <div class="ai-card">
        <div class="ai-card-title">
            <span class="card-icon">🥚</span> 班级彩蛋记录
        </div>
        <div style="margin-bottom:12px;">
            <select id="class-select" class="ai-select" style="width:100%;padding:8px 12px;border:1px solid var(--ai-border);border-radius:8px;font-size:14px;">
                <option value="">请选择班级</option>
            </select>
        </div>
        <div id="egg-records" style="margin-top:12px;">
            <p style="color:var(--ai-text-muted);text-align:center;font-size:14px;">请先选择班级</p>
        </div>
    </div>

    <div class="ai-card">
        <div class="ai-card-title">
            <span class="card-icon">🐣</span> 未孵化蛋
        </div>
        <div id="unhatched-eggs">
            <p style="color:var(--ai-text-muted);text-align:center;font-size:14px;">请先选择班级</p>
        </div>
    </div>
</div>

<div class="ai-footer">
    <div class="ai-tab-bar">
        <a class="ai-tab-item" href="/pet/teacher">
            <span class="tab-icon">🏠</span>
            <span>首页</span>
        </a>
        <a class="ai-tab-item" href="/pet/teacher/pets">
            <span class="tab-icon">🐾</span>
            <span>宠物</span>
        </a>
        <a class="ai-tab-item active" href="/pet/teacher/eggs">
            <span class="tab-icon">🥚</span>
            <span>彩蛋</span>
        </a>
        <a class="ai-tab-item" href="/pet/teacher/ranking">
            <span class="tab-icon">📊</span>
            <span>排行</span>
        </a>
    </div>
</div>

<script>
    var classId = '';
    var csrfToken = '{{ csrf_token() }}';

    // 加载老师的班级列表
    fetch('/api/pet/teacher/classes?per_page=100', {
        headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' }
    }).then(function(r) { return r.json(); })
    .then(function(res) {
        if (res.code === 0 && res.data && res.data.items) {
            var sel = document.getElementById('class-select');
            res.data.items.forEach(function(c) {
                var opt = document.createElement('option');
                opt.value = c.id;
                opt.textContent = c.name;
                sel.appendChild(opt);
            });
        }
    });

    document.getElementById('class-select').addEventListener('change', function() {
        classId = this.value;
        if (classId) {
            loadEggRecords();
            loadUnhatchedEggs();
        }
    });

    function loadEggRecords() {
        fetch('/api/pet/teacher/eggs?class_id=' + classId + '&per_page=20', {
            headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' }
        }).then(function(r) { return r.json(); })
        .then(function(res) {
            var container = document.getElementById('egg-records');
            if (res.code === 0 && res.data && res.data.items && res.data.items.length > 0) {
                var html = '';
                res.data.items.forEach(function(r) {
                    html += '<div style="padding:10px 0;border-bottom:1px solid var(--ai-border);">' +
                        '<div style="display:flex;justify-content:space-between;">' +
                        '<span style="font-weight:500;">' + (r.student ? r.student.name : '-') + '</span>' +
                        '<span style="color:var(--ai-text-light);font-size:12px;">' + (r.create_time || '') + '</span>' +
                        '</div>' +
                        '<div style="color:var(--ai-text-light);font-size:13px;margin-top:4px;">' + (r.content || '敲蛋记录') + '</div>' +
                        '</div>';
                });
                container.innerHTML = html;
            } else {
                container.innerHTML = '<p style="color:var(--ai-text-muted);text-align:center;font-size:14px;">暂无记录</p>';
            }
        });
    }

    function loadUnhatchedEggs() {
        fetch('/api/pet/teacher/eggs/unhatched?class_id=' + classId, {
            headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' }
        }).then(function(r) { return r.json(); })
        .then(function(res) {
            var container = document.getElementById('unhatched-eggs');
            if (res.code === 0 && res.data && res.data.length > 0) {
                var html = '';
                res.data.forEach(function(e) {
                    html += '<div style="padding:10px 0;border-bottom:1px solid var(--ai-border);">' +
                        '<div style="display:flex;justify-content:space-between;">' +
                        '<span style="font-weight:500;">' + (e.student ? e.student.name : '-') + '</span>' +
                        '<span style="color:var(--ai-accent);font-size:13px;">🥚 ' + (e.pet_type ? e.pet_type.name : '未知') + '</span>' +
                        '</div>' +
                        '</div>';
                });
                container.innerHTML = html;
            } else {
                container.innerHTML = '<p style="color:var(--ai-text-muted);text-align:center;font-size:14px;">暂无未孵化蛋</p>';
            }
        });
    }
</script>
@endsection
