@extends('petgarden::layouts.app')

@section('title', '宠物详情 - 家园共育宠物园')

@section('content')
<div class="ai-header">
    <div class="header-title">🐾 宠物详情</div>
    <div class="header-user">
        <a href="/pet/student/pets" style="color:#fff;font-size:13px;">返回列表</a>
    </div>
</div>

<div class="ai-content">
    <div class="ai-pet-card" id="pet-info-card">
        <div class="ai-pet-avatar" id="pet-avatar">🐾</div>
        <div class="ai-pet-name" id="pet-name">加载中...</div>
        <div class="ai-pet-level" id="pet-level">-</div>
        <div id="pet-source" style="font-size:12px;color:var(--ai-text-muted);margin-top:4px;"></div>
        <div style="margin-top:16px;">
            <div style="display:flex;justify-content:space-between;font-size:13px;color:var(--ai-text-light);">
                <span>饱食度</span><span id="hunger-text">-</span>
            </div>
            <div class="ai-stat-bar">
                <div class="stat-fill hunger" id="hunger-bar" style="width:0%;"></div>
            </div>
            <div id="hunger-status" style="font-size:11px;color:var(--ai-text-muted);margin-top:2px;"></div>
        </div>
        <div style="margin-top:12px;">
            <div style="display:flex;justify-content:space-between;font-size:13px;color:var(--ai-text-light);">
                <span>快乐值</span><span id="happiness-text">-</span>
            </div>
            <div class="ai-stat-bar">
                <div class="stat-fill happy" id="happiness-bar" style="width:0%;"></div>
            </div>
            <div id="happiness-status" style="font-size:11px;color:var(--ai-text-muted);margin-top:2px;"></div>
        </div>
        <div style="margin-top:12px;">
            <div style="display:flex;justify-content:space-between;font-size:13px;color:var(--ai-text-light);">
                <span>经验值</span><span id="exp-text">-</span>
            </div>
            <div class="ai-stat-bar">
                <div class="stat-fill" id="exp-bar" style="width:0%;background:var(--ai-purple,#8b5cf6);"></div>
            </div>
            <div id="exp-progress" style="font-size:11px;color:var(--ai-text-muted);margin-top:2px;"></div>
        </div>
    </div>

    <div class="ai-card">
        <div class="ai-card-title">
            <span class="card-icon">📖</span> 成长记录
        </div>
        <div id="records-list">
            <p style="color:var(--ai-text-muted);text-align:center;padding:10px 0;">加载中...</p>
        </div>
        <div id="load-more-records" style="text-align:center;padding:10px 0;display:none;">
            <button type="button" class="ai-btn" style="font-size:13px;padding:6px 20px;" id="more-records-btn">加载更多</button>
        </div>
    </div>
</div>

<div class="ai-footer">
    <div class="ai-tab-bar">
        <a class="ai-tab-item" href="/pet/student">
            <span class="tab-icon">🏠</span>
            <span>首页</span>
        </a>
        <a class="ai-tab-item active" href="/pet/student/pets">
            <span class="tab-icon">🐾</span>
            <span>宠物</span>
        </a>
        <a class="ai-tab-item" href="javascript:;">
            <span class="tab-icon">🥚</span>
            <span>彩蛋</span>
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
        var petId = {{ $petId }};
        var recordsPage = 1;

        var hungerStatusMap = {
            'full': '吃得很饱！',
            'satisfied': '还不错~',
            'normal': '有点饿了...'
        };
        var happinessStatusMap = {
            'happy': '很开心！',
            'normal': '一般般~'
        };

        function loadPet() {
            $.ajax({
                url: '/pet/student/api/pets/' + petId,
                type: 'GET',
                dataType: 'json',
                success: function(res) {
                    if (res.code === 0) {
                        var pet = res.data;
                        $('#pet-name').text(pet.name);
                        $('#pet-level').text('Lv.' + pet.level);
                        $('#pet-source').text(pet.pet_source === 'teacher' ? '🏫 学校宠物' : '🏠 家庭宠物');

                        // 饱食度
                        $('#hunger-text').text(pet.hunger + '%');
                        $('#hunger-bar').css('width', pet.hunger + '%');
                        $('#hunger-status').text(hungerStatusMap[pet.hunger_status] || '');

                        // 快乐值
                        $('#happiness-text').text(pet.happiness + '%');
                        $('#happiness-bar').css('width', pet.happiness + '%');
                        $('#happiness-status').text(happinessStatusMap[pet.happiness_status] || '');

                        // 经验值
                        var expInfo = pet.exp_info || {};
                        $('#exp-text').text(pet.experience + ' EXP');
                        $('#exp-bar').css('width', (expInfo.progress || 0) + '%');
                        $('#exp-progress').text('升级进度：' + (expInfo.progress || 0) + '%');

                        if (pet.image) {
                            $('#pet-avatar').html('<img src="' + pet.image + '" style="width:60px;height:60px;border-radius:50%;">');
                        }
                    }
                }
            });
        }

        function loadRecords(page) {
            $.ajax({
                url: '/pet/student/api/pets/' + petId + '/records?page=' + page,
                type: 'GET',
                dataType: 'json',
                success: function(res) {
                    if (res.code === 0) {
                        var items = (res.data && res.data.items) || [];
                        var pagination = (res.data && res.data.pagination) || {};

                        if (page === 1) {
                            $('#records-list').empty();
                        }

                        if (items.length === 0 && page === 1) {
                            $('#records-list').html('<p style="color:var(--ai-text-muted);text-align:center;padding:10px 0;">暂无记录</p>');
                        } else {
                            items.forEach(function(r) {
                                $('#records-list').append(
                                    '<div style="padding:8px 0;border-bottom:1px solid var(--ai-border);">' +
                                    '<div style="font-size:13px;">' + r.content + '</div>' +
                                    '<div style="font-size:11px;color:var(--ai-text-muted);margin-top:2px;">' + (r.create_time || '') + '</div>' +
                                    '</div>'
                                );
                            });
                        }

                        // 是否还有更多
                        if (pagination.current_page < pagination.last_page) {
                            $('#load-more-records').show();
                        } else {
                            $('#load-more-records').hide();
                        }
                    }
                }
            });
        }

        // 加载更多记录
        $(document).on('click', '#more-records-btn', function() {
            recordsPage++;
            loadRecords(recordsPage);
        });

        loadPet();
        loadRecords(1);
    });
</script>
@endpush
