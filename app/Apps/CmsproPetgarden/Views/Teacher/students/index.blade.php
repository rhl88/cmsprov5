@extends('petgarden::layouts.app')

@section('title', '学生管理 - 家园共育宠物园')

@section('content')
<div class="ai-header">
    <div class="header-title">🐾 学生管理</div>
    <div class="header-user">
        <span>{{ $teacher ? $teacher->name : '老师' }}</span>
        <a href="/pet/logout" style="color:#fff;font-size:13px;">退出</a>
    </div>
</div>

<div class="ai-content">
    <div class="ai-card">
        <div style="margin-bottom:12px;">
            <select id="class-select" class="ai-select" style="width:100%;padding:8px 12px;border:1px solid var(--ai-border);border-radius:8px;font-size:14px;">
                <option value="">请选择班级</option>
            </select>
        </div>
    </div>

    <div class="ai-card">
        <div class="ai-card-title">
            <span class="card-icon">👨‍🎓</span> 学生列表
        </div>
        <div id="student-list">
            <p style="color:var(--ai-text-muted);text-align:center;font-size:14px;">请先选择班级</p>
        </div>
    </div>

    <div class="ai-card">
        <div class="ai-card-title">
            <span class="card-icon">➕</span> 添加学生
        </div>
        <form id="student-form" style="margin-top:12px;">
            <div style="margin-bottom:12px;">
                <input type="text" id="student-name" placeholder="学生姓名" style="width:100%;padding:8px 12px;border:1px solid var(--ai-border);border-radius:8px;font-size:14px;">
            </div>
            <div style="margin-bottom:12px;">
                <input type="text" id="student-no" placeholder="学号（选填）" style="width:100%;padding:8px 12px;border:1px solid var(--ai-border);border-radius:8px;font-size:14px;">
            </div>
            <button type="button" onclick="addStudent()" style="width:100%;padding:10px;background:var(--ai-accent);color:#fff;border:none;border-radius:8px;font-size:14px;">添加学生</button>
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
        <a class="ai-tab-item active" href="/pet/teacher/students">
            <span class="tab-icon">👨‍🎓</span>
            <span>学生</span>
        </a>
        <a class="ai-tab-item" href="/pet/teacher/ranking">
            <span class="tab-icon">📊</span>
            <span>排行</span>
        </a>
    </div>
</div>

<script>
    var selectedClassId = '';
    var csrfToken = '{{ csrf_token() }}';

    // 加载班级列表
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
        selectedClassId = this.value;
        if (selectedClassId) loadStudents();
    });

    function loadStudents() {
        fetch('/api/pet/teacher/students?class_id=' + selectedClassId, {
            headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' }
        }).then(function(r) { return r.json(); })
        .then(function(res) {
            var container = document.getElementById('student-list');
            if (res.code === 0 && res.data && res.data.length > 0) {
                var html = '';
                res.data.forEach(function(s) {
                    var genderMap = {0: '未知', 1: '👦', 2: '👧'};
                    html += '<div style="display:flex;justify-content:space-between;align-items:center;padding:10px 0;border-bottom:1px solid var(--ai-border);">' +
                        '<div>' +
                        '<span style="margin-right:6px;">' + (genderMap[s.gender] || '👤') + '</span>' +
                        '<span style="font-weight:500;">' + s.name + '</span>' +
                        (s.student_no ? '<span style="color:var(--ai-text-light);font-size:12px;margin-left:8px;">' + s.student_no + '</span>' : '') +
                        '</div>' +
                        '<button onclick="deleteStudent(' + s.id + ')" style="color:var(--ai-danger);background:none;border:none;font-size:13px;">删除</button>' +
                        '</div>';
                });
                container.innerHTML = html;
            } else {
                container.innerHTML = '<p style="color:var(--ai-text-muted);text-align:center;font-size:14px;">暂无学生</p>';
            }
        });
    }

    function addStudent() {
        if (!selectedClassId) { alert('请先选择班级'); return; }
        var name = document.getElementById('student-name').value.trim();
        if (!name) { alert('请输入学生姓名'); return; }
        var studentNo = document.getElementById('student-no').value.trim();

        fetch('/api/pet/teacher/students', {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrfToken, 'Content-Type': 'application/json', 'Accept': 'application/json' },
            body: JSON.stringify({ class_id: parseInt(selectedClassId), name: name, student_no: studentNo || null })
        }).then(function(r) { return r.json(); })
        .then(function(res) {
            if (res.code === 0) {
                document.getElementById('student-name').value = '';
                document.getElementById('student-no').value = '';
                loadStudents();
            } else {
                alert(res.message || '添加失败');
            }
        });
    }

    function deleteStudent(id) {
        if (!confirm('确定要删除该学生？')) return;
        fetch('/api/pet/teacher/students/' + id, {
            method: 'DELETE',
            headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' }
        }).then(function(r) { return r.json(); })
        .then(function(res) {
            if (res.code === 0) {
                loadStudents();
            } else {
                alert(res.message || '删除失败');
            }
        });
    }
</script>
@endsection
