@extends('petgarden::layouts.app')

@section('title', '购买记录 - 家园共育宠物园')

@section('content')
<div class="ai-header">
    <div class="header-title">📋 购买记录</div>
    <div class="header-user">
        <span>{{ $student ? $student->name : '同学' }}</span>
        <a href="/pet/logout" style="color:#fff;font-size:13px;">退出</a>
    </div>
</div>

<div class="ai-content">
    <!-- 来源Tab -->
    <div class="ai-card">
        <div style="display:flex;border-bottom:2px solid var(--ai-border);">
            <div class="record-tab active" data-tab="school" style="flex:1;text-align:center;padding:10px 0;cursor:pointer;font-size:14px;font-weight:bold;color:var(--ai-primary);border-bottom:2px solid var(--ai-primary);margin-bottom:-2px;">🏫 学校</div>
            <div class="record-tab" data-tab="family" style="flex:1;text-align:center;padding:10px 0;cursor:pointer;font-size:14px;color:var(--ai-text-muted);">🏠 家庭</div>
        </div>
    </div>

    <div id="record-list">
        <p style="color:var(--ai-text-muted);text-align:center;padding:20px 0;">加载中...</p>
    </div>
    <div style="text-align:center;padding:8px 0;">
        <button type="button" class="ai-btn" id="load-more-records" style="font-size:13px;display:none;">加载更多</button>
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
        <a class="ai-tab-item active" href="/pet/student/shop">
            <span class="tab-icon">🛒</span>
            <span>商店</span>
        </a>
        <a class="ai-tab-item" href="/pet/student/points">
            <span class="tab-icon">⭐</span>
            <span>积分</span>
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

        function loadRecords(reset) {
            if (reset) recordPage = 1;
            $.ajax({
                url: '/pet/student/api/shop/records',
                type: 'GET',
                data: { source: currentTab, page: recordPage, per_page: 20 },
                dataType: 'json',
                success: function(res) {
                    if (res.code === 0) {
                        var items = res.data.items || [];
                        var html = '';
                        items.forEach(function(r) {
                            html += '<div class="ai-card" style="margin-bottom:8px;">' +
                                '<div style="display:flex;justify-content:space-between;align-items:center;">' +
                                '<div><div style="font-size:14px;font-weight:bold;">' + (r.item ? r.item.name : '-') + ' × ' + r.quantity + '</div>' +
                                '<div style="font-size:12px;color:var(--ai-text-muted);margin-top:4px;">' + r.create_time + '</div></div>' +
                                '<div style="color:var(--ai-danger);font-weight:bold;font-size:15px;">-' + r.total_price + ' 积分</div>' +
                                '</div></div>';
                        });
                        if (reset) {
                            $('#record-list').html(html || '<p style="color:var(--ai-text-muted);text-align:center;padding:20px 0;">暂无购买记录</p>');
                        } else {
                            $('#record-list').append(html);
                        }
                        var pagination = res.data.pagination;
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
        $('.record-tab').on('click', function() {
            var tab = $(this).data('tab');
            if (tab === currentTab) return;
            currentTab = tab;
            $('.record-tab').removeClass('active').css({
                'color': 'var(--ai-text-muted)',
                'border-bottom': 'none',
                'font-weight': 'normal'
            });
            $(this).addClass('active').css({
                'color': 'var(--ai-primary)',
                'border-bottom': '2px solid var(--ai-primary)',
                'font-weight': 'bold'
            });
            loadRecords(true);
        });

        $('#load-more-records').on('click', function() { recordPage++; loadRecords(false); });

        loadRecords(true);
    });
</script>
@endpush
