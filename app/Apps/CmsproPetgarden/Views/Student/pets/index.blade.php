@extends('petgarden::layouts.app')

@section('title', '我的宠物 - 家园共育宠物园')

@section('content')
<div class="ai-header">
    <div class="header-title">🐾 我的宠物</div>
    <div class="header-user">
        <span>{{ $student ? $student->name : '同学' }}</span>
        <a href="/pet/logout" style="color:#fff;font-size:13px;">退出</a>
    </div>
</div>

<div class="ai-content">
    <!-- 学校宠物 -->
    <div class="ai-card">
        <div class="ai-card-title">
            <span class="card-icon">🏫</span> 学校宠物
        </div>
        <div id="school-pet-list" style="margin-top:12px;">
            <p style="color:var(--ai-text-muted);text-align:center;padding:20px 0;">加载中...</p>
        </div>
    </div>

    <!-- 家庭宠物 -->
    <div class="ai-card">
        <div class="ai-card-title">
            <span class="card-icon">🏠</span> 家庭宠物
        </div>
        <div id="home-pet-list" style="margin-top:12px;">
            <p style="color:var(--ai-text-muted);text-align:center;padding:20px 0;">加载中...</p>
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

        function renderPetCard(pet) {
            var hungerColor = pet.hunger >= 50 ? 'hunger' : (pet.hunger >= 30 ? '' : 'danger');
            var happyColor = pet.happiness >= 50 ? 'happy' : (pet.happiness >= 30 ? '' : 'danger');
            return '<div class="ai-pet-card" style="cursor:pointer;" onclick="location.href=\'/pet/student/pets/' + pet.id + '\'">' +
                '<div class="ai-pet-avatar">' + (pet.image ? '<img src="' + pet.image + '" style="width:60px;height:60px;border-radius:50%;">' : '🐾') + '</div>' +
                '<div class="ai-pet-name">' + pet.name + '</div>' +
                '<div class="ai-pet-level">Lv.' + pet.level + '</div>' +
                '<div style="margin-top:8px;">' +
                '<div style="display:flex;justify-content:space-between;font-size:12px;color:var(--ai-text-light);"><span>饱食度</span><span>' + pet.hunger + '%</span></div>' +
                '<div class="ai-stat-bar"><div class="stat-fill ' + hungerColor + '" style="width:' + pet.hunger + '%;"></div></div>' +
                '</div>' +
                '<div style="margin-top:8px;">' +
                '<div style="display:flex;justify-content:space-between;font-size:12px;color:var(--ai-text-light);"><span>快乐值</span><span>' + pet.happiness + '%</span></div>' +
                '<div class="ai-stat-bar"><div class="stat-fill ' + happyColor + '" style="width:' + pet.happiness + '%;"></div></div>' +
                '</div>' +
                '</div>';
        }

        function loadPets() {
            $.ajax({
                url: '/pet/student/api/pets',
                type: 'GET',
                dataType: 'json',
                success: function(res) {
                    if (res.code === 0) {
                        var data = res.data;

                        // 学校宠物
                        var schoolPets = data.school_pets || [];
                        var schoolHtml = '';
                        if (schoolPets.length === 0) {
                            schoolHtml = '<p style="color:var(--ai-text-muted);text-align:center;padding:20px 0;">暂无学校宠物</p>';
                        } else {
                            schoolPets.forEach(function(pet) {
                                schoolHtml += renderPetCard(pet);
                            });
                        }
                        $('#school-pet-list').html(schoolHtml);

                        // 家庭宠物
                        var homePets = data.home_pets || [];
                        var homeHtml = '';
                        if (homePets.length === 0) {
                            homeHtml = '<p style="color:var(--ai-text-muted);text-align:center;padding:20px 0;">暂无家庭宠物</p>';
                        } else {
                            homePets.forEach(function(pet) {
                                homeHtml += renderPetCard(pet);
                            });
                        }
                        $('#home-pet-list').html(homeHtml);
                    }
                }
            });
        }

        loadPets();
    });
</script>
@endpush
