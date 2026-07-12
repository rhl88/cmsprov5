@extends('petgarden::layouts.app')

@section('title', '家庭宠物 - 家园共育宠物园')

@section('content')
<div class="ai-header">
    <div class="header-title">🐾 家庭宠物</div>
    <div class="header-user">
        <span>{{ $parent ? $parent->name : '家长' }}</span>
        <a href="/pet/logout" style="color:#fff;font-size:13px;">退出</a>
    </div>
</div>

<div class="ai-content">
    <div class="ai-card">
        <div class="ai-card-title">
            <span class="card-icon">🐾</span> 我的宠物
        </div>
        <div id="pet-list" style="margin-top:12px;">
            <p style="color:var(--ai-text-muted);text-align:center;padding:20px 0;">加载中...</p>
        </div>
    </div>
</div>

<div class="ai-footer">
    <div class="ai-tab-bar">
        <a class="ai-tab-item" href="/pet/parent">
            <span class="tab-icon">🏠</span>
            <span>首页</span>
        </a>
        <a class="ai-tab-item active" href="/pet/parent/pets">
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

        function loadPets() {
            $.ajax({
                url: '/pet/parent/api/pets',
                type: 'GET',
                dataType: 'json',
                success: function(res) {
                    if (res.code === 0) {
                        var items = res.data.items || [];
                        var html = '';
                        if (items.length === 0) {
                            html = '<p style="color:var(--ai-text-muted);text-align:center;padding:20px 0;">暂无家庭宠物</p>';
                        } else {
                            items.forEach(function(pet) {
                                html += '<div class="ai-pet-card" style="cursor:pointer;" onclick="location.href=\'/pet/parent/pets/' + pet.id + '\'">' +
                                    '<div class="ai-pet-avatar">' + (pet.image ? '<img src="' + pet.image + '" style="width:60px;height:60px;border-radius:50%;">' : '🐾') + '</div>' +
                                    '<div class="ai-pet-name">' + pet.name + '</div>' +
                                    '<div class="ai-pet-level">Lv.' + pet.level + '</div>' +
                                    '<div style="margin-top:8px;">' +
                                    '<div style="display:flex;justify-content:space-between;font-size:12px;color:var(--ai-text-light);"><span>饱食度</span><span>' + pet.hunger + '%</span></div>' +
                                    '<div class="ai-stat-bar"><div class="stat-fill hunger" style="width:' + pet.hunger + '%;"></div></div>' +
                                    '</div>' +
                                    '<div style="margin-top:8px;">' +
                                    '<div style="display:flex;justify-content:space-between;font-size:12px;color:var(--ai-text-light);"><span>快乐值</span><span>' + pet.happiness + '%</span></div>' +
                                    '<div class="ai-stat-bar"><div class="stat-fill happy" style="width:' + pet.happiness + '%;"></div></div>' +
                                    '</div>' +
                                    '</div>';
                            });
                        }
                        $('#pet-list').html(html);
                    }
                }
            });
        }

        loadPets();
    });
</script>
@endpush
