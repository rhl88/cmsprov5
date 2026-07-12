@extends('petgarden::layouts.app')

@section('title', '宠物详情 - 家园共育宠物园')

@section('content')
<div class="ai-header">
    <div class="header-title">🐾 宠物详情</div>
    <div class="header-user">
        <a href="/pet/teacher/pets" style="color:#fff;font-size:13px;">返回列表</a>
    </div>
</div>

<div class="ai-content">
    <div class="ai-pet-card" id="pet-info-card">
        <div class="ai-pet-avatar" id="pet-avatar">🐾</div>
        <div class="ai-pet-name" id="pet-name">加载中...</div>
        <div class="ai-pet-level" id="pet-level">-</div>
        <div style="margin-top:16px;">
            <div style="display:flex;justify-content:space-between;font-size:13px;color:var(--ai-text-light);">
                <span>饱食度</span><span id="hunger-text">-</span>
            </div>
            <div class="ai-stat-bar">
                <div class="stat-fill hunger" id="hunger-bar" style="width:0%;"></div>
            </div>
        </div>
        <div style="margin-top:12px;">
            <div style="display:flex;justify-content:space-between;font-size:13px;color:var(--ai-text-light);">
                <span>快乐值</span><span id="happiness-text">-</span>
            </div>
            <div class="ai-stat-bar">
                <div class="stat-fill happy" id="happiness-bar" style="width:0%;"></div>
            </div>
        </div>
        <div style="margin-top:12px;">
            <div style="display:flex;justify-content:space-between;font-size:13px;color:var(--ai-text-light);">
                <span>经验值</span><span id="exp-text">-</span>
            </div>
            <div class="ai-stat-bar">
                <div class="stat-fill" id="exp-bar" style="width:0%;background:var(--ai-purple,#8b5cf6);"></div>
            </div>
        </div>
    </div>

    <div class="ai-card">
        <div class="ai-card-title">
            <span class="card-icon">⚡</span> 互动操作
        </div>
        <div class="ai-quick-actions">
            <a class="ai-action-item" href="javascript:;" id="play-btn">
                <div class="action-icon teal">🎾</div>
                <span class="action-name">玩耍</span>
            </a>
            <a class="ai-action-item" href="javascript:;" id="feed-btn">
                <div class="action-icon orange">🍖</div>
                <span class="action-name">喂食</span>
            </a>
            <a class="ai-action-item" href="javascript:;" id="toy-btn">
                <div class="action-icon red">🧸</div>
                <span class="action-name">玩具</span>
            </a>
            <a class="ai-action-item" href="javascript:;" id="level-btn">
                <div class="action-icon blue">⭐</div>
                <span class="action-name">设等级</span>
            </a>
        </div>
    </div>

    <div class="ai-card">
        <div class="ai-card-title">
            <span class="card-icon">📖</span> 成长记录
        </div>
        <div id="records-list">
            <p style="color:var(--ai-text-muted);text-align:center;padding:10px 0;">加载中...</p>
        </div>
    </div>
</div>

<div class="ai-footer">
    <div class="ai-tab-bar">
        <a class="ai-tab-item" href="/pet/teacher">
            <span class="tab-icon">🏠</span>
            <span>首页</span>
        </a>
        <a class="ai-tab-item active" href="/pet/teacher/pets">
            <span class="tab-icon">🐾</span>
            <span>宠物</span>
        </a>
        <a class="ai-tab-item" href="javascript:;">
            <span class="tab-icon">💬</span>
            <span>消息</span>
        </a>
        <a class="ai-tab-item" href="javascript:;">
            <span class="tab-icon">👤</span>
            <span>我的</span>
        </a>
    </div>
</div>
@endsection

@push('scripts')
<script>
    layui.use(['jquery', 'layer'], function() {
        var $ = layui.jquery;
        var layer = layui.layer;
        var petId = {{ $petId }};

        function loadPet() {
            $.ajax({
                url: '/pet/teacher/api/pets/' + petId,
                type: 'GET',
                dataType: 'json',
                success: function(res) {
                    if (res.code === 0) {
                        var pet = res.data;
                        $('#pet-name').text(pet.name);
                        $('#pet-level').text('Lv.' + pet.level);
                        $('#hunger-text').text(pet.hunger + '%');
                        $('#hunger-bar').css('width', pet.hunger + '%');
                        $('#happiness-text').text(pet.happiness + '%');
                        $('#happiness-bar').css('width', pet.happiness + '%');
                        $('#exp-text').text(pet.experience + ' EXP');
                        $('#exp-bar').css('width', Math.min(100, pet.experience / 10) + '%');
                        if (pet.image) {
                            $('#pet-avatar').html('<img src="' + pet.image + '" style="width:60px;height:60px;border-radius:50%;">');
                        }
                    }
                }
            });
        }

        function loadRecords() {
            $.ajax({
                url: '/pet/teacher/api/pets/' + petId + '/records',
                type: 'GET',
                dataType: 'json',
                success: function(res) {
                    if (res.code === 0) {
                        var items = (res.data && res.data.items) || [];
                        var html = '';
                        if (items.length === 0) {
                            html = '<p style="color:var(--ai-text-muted);text-align:center;padding:10px 0;">暂无记录</p>';
                        } else {
                            items.forEach(function(r) {
                                html += '<div style="padding:8px 0;border-bottom:1px solid var(--ai-border);">' +
                                    '<div style="font-size:13px;">' + r.content + '</div>' +
                                    '<div style="font-size:11px;color:var(--ai-text-muted);margin-top:2px;">' + (r.create_time || '') + '</div>' +
                                    '</div>';
                            });
                        }
                        $('#records-list').html(html);
                    }
                }
            });
        }

        // 玩耍
        $('#play-btn').on('click', function() {
            $.ajax({
                url: '/pet/teacher/api/pets/' + petId + '/play',
                type: 'POST',
                dataType: 'json',
                success: function(res) {
                    if (res.code === 0) {
                        layer.msg('玩耍成功！', { icon: 1, time: 1000 });
                        loadPet();
                        loadRecords();
                    } else {
                        layer.msg(res.message || '操作失败', { icon: 2, time: 1500 });
                    }
                }
            });
        });

        // 喂食
        $('#feed-btn').on('click', function() {
            $.ajax({
                url: '/pet/teacher/api/pets/' + petId + '/use-item',
                type: 'POST',
                dataType: 'json',
                contentType: 'application/json',
                data: JSON.stringify({ item_type: 'food', value: 20 }),
                success: function(res) {
                    if (res.code === 0) {
                        layer.msg('喂食成功！', { icon: 1, time: 1000 });
                        loadPet();
                        loadRecords();
                    } else {
                        layer.msg(res.message || '操作失败', { icon: 2, time: 1500 });
                    }
                }
            });
        });

        // 玩具
        $('#toy-btn').on('click', function() {
            $.ajax({
                url: '/pet/teacher/api/pets/' + petId + '/use-item',
                type: 'POST',
                dataType: 'json',
                contentType: 'application/json',
                data: JSON.stringify({ item_type: 'toy', value: 20 }),
                success: function(res) {
                    if (res.code === 0) {
                        layer.msg('使用玩具成功！', { icon: 1, time: 1000 });
                        loadPet();
                        loadRecords();
                    } else {
                        layer.msg(res.message || '操作失败', { icon: 2, time: 1500 });
                    }
                }
            });
        });

        // 设置等级
        $('#level-btn').on('click', function() {
            layer.prompt({ title: '设置等级', formType: 0, value: '1' }, function(value, index) {
                layer.close(index);
                $.ajax({
                    url: '/pet/teacher/api/pets/' + petId + '/level',
                    type: 'PUT',
                    dataType: 'json',
                    contentType: 'application/json',
                    data: JSON.stringify({ level: parseInt(value) }),
                    success: function(res) {
                        if (res.code === 0) {
                            layer.msg('等级设置成功', { icon: 1, time: 1000 });
                            loadPet();
                        } else {
                            layer.msg(res.message || '操作失败', { icon: 2, time: 1500 });
                        }
                    }
                });
            });
        });

        loadPet();
        loadRecords();
    });
</script>
@endpush
