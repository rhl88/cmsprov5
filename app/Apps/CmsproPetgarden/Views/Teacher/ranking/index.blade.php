@extends('petgarden::layouts.app')

@section('title', '排行榜 - 家园共育宠物园')

@section('content')
<div class="ai-header">
    <div class="header-title">🐾 排行榜</div>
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
            <span class="card-icon">🏆</span> 积分排行
        </div>
        <div id="points-ranking">
            <p style="color:var(--ai-text-muted);text-align:center;font-size:14px;">请先选择班级</p>
        </div>
    </div>

    <div class="ai-card">
        <div class="ai-card-title">
            <span class="card-icon">🏅</span> 勋章排行
        </div>
        <div id="medals-ranking">
            <p style="color:var(--ai-text-muted);text-align:center;font-size:14px;">请先选择班级</p>
        </div>
    </div>

    <div class="ai-card">
        <div class="ai-card-title">
            <span class="card-icon">⭐</span> 宠物等级排行
        </div>
        <div id="pet-level-ranking">
            <p style="color:var(--ai-text-muted);text-align:center;font-size:14px;">请先选择班级</p>
        </div>
    </div>

    <div class="ai-card">
        <div class="ai-card-title">
            <span class="card-icon">❤️</span> 宠物亲和度排行
        </div>
        <div id="pet-happiness-ranking">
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
        <a class="ai-tab-item" href="/pet/teacher/eggs">
            <span class="tab-icon">🥚</span>
            <span>彩蛋</span>
        </a>
        <a class="ai-tab-item active" href="/pet/teacher/ranking">
            <span class="tab-icon">📊</span>
            <span>排行</span>
        </a>
    </div>
</div>

<script>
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
        var classId = this.value;
        if (classId) {
            loadRanking('points', classId);
            loadRanking('medals', classId);
            loadRanking('pet-level', classId);
            loadRanking('pet-happiness', classId);
        }
    });

    function loadRanking(type, classId) {
        var url = '/api/pet/teacher/ranking/' + type + '?class_id=' + classId;
        var containerId = type.replace('-', '-') + '-ranking';

        fetch(url, {
            headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' }
        }).then(function(r) { return r.json(); })
        .then(function(res) {
            var container = document.getElementById(containerId);
            if (res.code === 0 && res.data && res.data.length > 0) {
                var html = '';
                res.data.forEach(function(item, idx) {
                    var medal = idx === 0 ? '🥇' : (idx === 1 ? '🥈' : (idx === 2 ? '🥉' : (idx + 1)));
                    var value = '';
                    if (type === 'points') value = (item.points || 0) + ' 分';
                    else if (type === 'medals') value = (item.medals || 0) + ' 枚';
                    else if (type === 'pet-level') value = 'Lv.' + (item.level || 0) + ' ' + (item.pet_name || '');
                    else if (type === 'pet-happiness') value = (item.happiness || 0) + '% ' + (item.pet_name || '');

                    var name = item.student_name || item.name || '-';
                    html += '<div style="display:flex;justify-content:space-between;align-items:center;padding:8px 0;border-bottom:1px solid var(--ai-border);">' +
                        '<div><span style="margin-right:8px;">' + medal + '</span><span>' + name + '</span></div>' +
                        '<span style="color:var(--ai-accent);font-size:13px;">' + value + '</span>' +
                        '</div>';
                });
                container.innerHTML = html;
            } else {
                container.innerHTML = '<p style="color:var(--ai-text-muted);text-align:center;font-size:14px;">暂无数据</p>';
            }
        });
    }
</script>
@endsection
