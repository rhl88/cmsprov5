@extends('petgarden::layouts.app')

@section('title', '班级管理 - 家园共育宠物园')

@section('content')
<div class="ai-header">
    <div class="header-title">🐾 班级管理</div>
    <div class="header-user">
        <span>{{ $teacher ? $teacher->name : '老师' }}</span>
        <a href="/pet/logout" style="color:#fff;font-size:13px;">退出</a>
    </div>
</div>

<div class="ai-content">
    <div class="ai-card">
        <div class="ai-card-title">
            <span class="card-icon">📋</span> 我的班级
        </div>
        <div id="class-list">
            <p style="color:var(--ai-text-muted);text-align:center;font-size:14px;">加载中...</p>
        </div>
    </div>

    <div class="ai-card">
        <div class="ai-card-title">
            <span class="card-icon">➕</span> 创建班级
        </div>
        <form id="class-form" style="margin-top:12px;">
            <div style="margin-bottom:12px;">
                <input type="text" id="class-name" placeholder="班级名称" style="width:100%;padding:8px 12px;border:1px solid var(--ai-border);border-radius:8px;font-size:14px;">
            </div>
            <div style="margin-bottom:12px;">
                <select id="grade-select" style="width:100%;padding:8px 12px;border:1px solid var(--ai-border);border-radius:8px;font-size:14px;">
                    <option value="">选择年级</option>
                </select>
            </div>
            <button type="button" onclick="createClass()" style="width:100%;padding:10px;background:var(--ai-accent);color:#fff;border:none;border-radius:8px;font-size:14px;">创建班级</button>
        </form>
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
        <a class="ai-tab-item active" href="/pet/teacher/classes">
            <span class="tab-icon">📋</span>
            <span>班级</span>
        </a>
        <a class="ai-tab-item" href="/pet/teacher/ranking">
            <span class="tab-icon">📊</span>
            <span>排行</span>
        </a>
    </div>
</div>

<script>
    var csrfToken = '{{ csrf_token() }}';

    // 加载年级
    fetch('/api/pet/teacher/classes/grades', {
        headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' }
    }).then(function(r) { return r.json(); })
    .then(function(res) {
        if (res.code === 0 && res.data) {
            var sel = document.getElementById('grade-select');
            res.data.forEach(function(g) {
                var opt = document.createElement('option');
                opt.value = g.id;
                opt.textContent = g.name;
                sel.appendChild(opt);
            });
        }
    });

    loadClasses();

    function loadClasses() {
        fetch('/api/pet/teacher/classes?per_page=100', {
            headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' }
        }).then(function(r) { return r.json(); })
        .then(function(res) {
            var container = document.getElementById('class-list');
            if (res.code === 0 && res.data && res.data.items && res.data.items.length > 0) {
                var html = '';
                res.data.items.forEach(function(c) {
                    html += '<div style="padding:12px 0;border-bottom:1px solid var(--ai-border);">' +
                        '<div style="display:flex;justify-content:space-between;align-items:center;">' +
                        '<span style="font-weight:500;font-size:15px;">' + c.name + '</span>' +
                        '<span style="color:var(--ai-text-light);font-size:12px;">' + (c.student_count || 0) + ' 名学生</span>' +
                        '</div>' +
                        (c.slogan ? '<div style="color:var(--ai-text-light);font-size:13px;margin-top:4px;">' + c.slogan + '</div>' : '') +
                        '</div>';
                });
                container.innerHTML = html;
            } else {
                container.innerHTML = '<p style="color:var(--ai-text-muted);text-align:center;font-size:14px;">暂无班级</p>';
            }
        });
    }

    function createClass() {
        var name = document.getElementById('class-name').value.trim();
        var gradeId = document.getElementById('grade-select').value;
        if (!name || !gradeId) {
            alert('请填写班级名称并选择年级');
            return;
        }
        fetch('/api/pet/teacher/classes', {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrfToken, 'Content-Type': 'application/json', 'Accept': 'application/json' },
            body: JSON.stringify({ name: name, grade_id: parseInt(gradeId) })
        }).then(function(r) { return r.json(); })
        .then(function(res) {
            if (res.code === 0) {
                document.getElementById('class-name').value = '';
                loadClasses();
            } else {
                alert(res.message || '创建失败');
            }
        });
    }
</script>
@endsection
