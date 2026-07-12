@extends('petgarden::layouts.app')

@section('title', '我的积分 - 家园共育宠物园')

@section('content')
<div class="ai-header">
    <div class="header-title">⭐ 我的积分</div>
    <div class="header-user">
        <span>{{ $student ? $student->name : '同学' }}</span>
        <a href="/pet/logout" style="color:#fff;font-size:13px;">退出</a>
    </div>
</div>

<div class="ai-content">
    <!-- 积分概览 -->
    <div class="ai-card">
        <div class="ai-card-title">
            <span class="card-icon">⭐</span> 积分概览
        </div>
        <div style="display:flex;justify-content:space-around;text-align:center;padding:16px 0;">
            <div>
                <div style="font-size:28px;font-weight:bold;color:var(--ai-primary);" id="school-points">0</div>
                <div style="font-size:13px;color:var(--ai-text-muted);margin-top:4px;">🏫 学校积分</div>
            </div>
            <div style="width:1px;background:var(--ai-border);"></div>
            <div>
                <div style="font-size:28px;font-weight:bold;color:var(--ai-warning);" id="family-points">0</div>
                <div style="font-size:13px;color:var(--ai-text-muted);margin-top:4px;">🏠 家庭积分</div>
            </div>
        </div>
    </div>

    <!-- 积分记录Tab -->
    <div class="ai-card">
        <div class="ai-card-title">
            <span class="card-icon">📝</span> 积分记录
        </div>
        <div style="display:flex;margin-top:12px;border-bottom:2px solid var(--ai-border);">
            <div class="points-tab active" data-tab="school" style="flex:1;text-align:center;padding:8px 0;cursor:pointer;font-size:14px;font-weight:bold;color:var(--ai-primary);border-bottom:2px solid var(--ai-primary);margin-bottom:-2px;">学校积分</div>
            <div class="points-tab" data-tab="family" style="flex:1;text-align:center;padding:8px 0;cursor:pointer;font-size:14px;color:var(--ai-text-muted);">家庭积分</div>
        </div>
        <div id="record-list" style="margin-top:12px;">
            <p style="color:var(--ai-text-muted);text-align:center;padding:20px 0;">加载中...</p>
        </div>
        <div style="text-align:center;padding:8px 0;">
            <button type="button" class="ai-btn" id="load-more-records" style="font-size:13px;display:none;">加载更多</button>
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
        <a class="ai-tab-item active" href="/pet/student/points">
            <span class="tab-icon">⭐</span>
            <span>积分</span>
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
        var currentTab = 'school';
        var recordPage = 1;

        // 加载积分概览
        function loadPointsOverview() {
            $.ajax({
                url: '/pet/student/api/points',
                type: 'GET',
                dataType: 'json',
                success: function(res) {
                    if (res.code === 0) {
                        $('#school-points').text(res.data.school_points || 0);
                        $('#family-points').text(res.data.family_points || 0);
                    }
                }
            });
        }

        // 加载积分记录
        function loadRecords() {
            var url = currentTab === 'school'
                ? '/pet/student/api/points/school-records?page=' + recordPage
                : '/pet/student/api/points/family-records?page=' + recordPage;

            $.ajax({
                url: url,
                type: 'GET',
                dataType: 'json',
                success: function(res) {
                    if (res.code === 0) {
                        var items = (res.data && res.data.items) || [];
                        var html = '';
                        items.forEach(function(r) {
                            var typeColor = r.type === 'add' ? 'var(--ai-success)' : 'var(--ai-danger)';
                            var typeSign = r.type === 'add' ? '+' : '-';
                            html += '<div style="display:flex;justify-content:space-between;align-items:center;padding:10px 0;border-bottom:1px solid var(--ai-border);">' +
                                '<div><div style="font-size:14px;">' + r.reason + '</div><div style="font-size:12px;color:var(--ai-text-muted);">' + r.create_time + '</div></div>' +
                                '<div style="color:' + typeColor + ';font-weight:bold;font-size:16px;">' + typeSign + r.points + '</div>' +
                                '</div>';
                        });
                        if (recordPage === 1) {
                            $('#record-list').html(html || '<p style="color:var(--ai-text-muted);text-align:center;padding:20px 0;">暂无积分记录</p>');
                        } else {
                            $('#record-list').append(html);
                        }
                        var pagination = res.data && res.data.pagination;
                        if (pagination && pagination.current_page < pagination.last_page) {
                            $('#load-more-records').show();
                        } else {
                            $('#load-more-records').hide();
                        }
                    }
                }
            });
        }

        // Tab切换
        $('.points-tab').on('click', function() {
            var tab = $(this).data('tab');
            if (tab === currentTab) return;
            currentTab = tab;
            recordPage = 1;

            $('.points-tab').removeClass('active').css({
                'color': 'var(--ai-text-muted)',
                'border-bottom': 'none',
                'font-weight': 'normal'
            });
            $(this).addClass('active').css({
                'color': 'var(--ai-primary)',
                'border-bottom': '2px solid var(--ai-primary)',
                'font-weight': 'bold'
            });

            loadRecords();
        });

        // 加载更多
        $('#load-more-records').on('click', function() {
            recordPage++;
            loadRecords();
        });

        loadPointsOverview();
        loadRecords();
    });
</script>
@endpush
