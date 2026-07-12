@extends('petgarden::layouts.app')

@section('title', '任务详情 - 家园共育宠物园')

@section('content')
<div class="ai-header">
    <div class="header-title">📋 任务详情</div>
    <div class="header-user">
        <a href="/pet/student/tasks" style="color:#fff;font-size:13px;">返回</a>
    </div>
</div>

<div class="ai-content">
    <div id="task-detail">
        <p style="color:var(--ai-text-muted);text-align:center;padding:20px 0;">加载中...</p>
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
        <a class="ai-tab-item active" href="/pet/student/tasks">
            <span class="tab-icon">📋</span>
            <span>任务</span>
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
        var layer = layui.layer;
        var taskId = '{{ $taskId }}';

        function loadTask() {
            $.ajax({
                url: '/pet/student/api/tasks/' + taskId,
                type: 'GET',
                dataType: 'json',
                success: function(res) {
                    if (res.code === 0 && res.data) {
                        var t = res.data;
                        var cycleMap = { once: '一次性', daily: '每日', daily_multi: '每日多次', weekly: '每周', monthly: '每月' };

                        var html = '';

                        // 基本信息
                        html += '<div class="ai-card">';
                        html += '<div class="ai-card-title"><span class="card-icon">📝</span> 基本信息</div>';
                        html += '<div style="padding:8px 0;">';
                        html += '<div style="display:flex;justify-content:space-between;padding:6px 0;border-bottom:1px solid var(--ai-border);"><span style="color:var(--ai-text-light);">任务名称</span><strong>' + t.name + '</strong></div>';
                        html += '<div style="display:flex;justify-content:space-between;padding:6px 0;border-bottom:1px solid var(--ai-border);"><span style="color:var(--ai-text-light);">执行周期</span>' + (cycleMap[t.cycle_type] || t.cycle_type) + '</div>';
                        html += '<div style="display:flex;justify-content:space-between;padding:6px 0;border-bottom:1px solid var(--ai-border);"><span style="color:var(--ai-text-light);">预估用时</span>' + (t.base_duration || '-') + '分钟</div>';
                        if (t.description) {
                            html += '<div style="padding:8px 0;color:var(--ai-text-light);">' + t.description + '</div>';
                        }
                        html += '</div></div>';

                        // 奖励信息
                        if (t.reward) {
                            html += '<div class="ai-card">';
                            html += '<div class="ai-card-title"><span class="card-icon">🎁</span> 完成奖励</div>';
                            html += '<div style="display:flex;gap:16px;padding:8px 0;">';
                            html += '<div style="text-align:center;flex:1;"><div style="font-size:20px;color:var(--ai-primary);">' + t.reward.points + '</div><div style="font-size:12px;color:var(--ai-text-light);">积分</div></div>';
                            html += '<div style="text-align:center;flex:1;"><div style="font-size:20px;color:var(--ai-success);">' + t.reward.experience + '</div><div style="font-size:12px;color:var(--ai-text-light);">经验</div></div>';
                            html += '<div style="text-align:center;flex:1;"><div style="font-size:20px;color:var(--ai-warning);">' + t.reward.happiness + '</div><div style="font-size:12px;color:var(--ai-text-light);">心情</div></div>';
                            html += '</div></div>';
                        }

                        // 奖励阶梯
                        if (t.reward_ladders && t.reward_ladders.length > 0) {
                            html += '<div class="ai-card">';
                            html += '<div class="ai-card-title"><span class="card-icon">📊</span> 奖励阶梯</div>';
                            html += '<p style="font-size:12px;color:var(--ai-text-light);margin:0 0 8px 0;">用时越短积分越高</p>';
                            t.reward_ladders.forEach(function(l) {
                                var timeRange = l.min_time + '分钟' + (l.max_time ? ' ~ ' + l.max_time + '分钟' : '以上');
                                html += '<div style="display:flex;justify-content:space-between;padding:6px 0;border-bottom:1px solid var(--ai-border);"><span>' + timeRange + '</span><span style="color:var(--ai-primary);">' + l.points + '积分</span></div>';
                            });
                            html += '</div>';
                        }

                        // 操作按钮
                        html += '<div style="margin:16px 0;">';
                        html += '<button class="ai-btn ai-btn-primary" style="width:100%;padding:12px;" onclick="claimTask(' + t.id + ')">领取任务</button>';
                        html += '</div>';

                        $('#task-detail').html(html);
                    } else {
                        $('#task-detail').html('<p style="color:var(--ai-text-muted);text-align:center;padding:20px 0;">任务不存在</p>');
                    }
                }
            });
        }

        // 领取任务
        window.claimTask = function(taskId) {
            $.ajax({
                url: '/pet/student/api/tasks/claim',
                type: 'POST',
                dataType: 'json',
                contentType: 'application/json',
                data: JSON.stringify({ task_id: taskId }),
                success: function(res) {
                    if (res.code === 0) {
                        layer.msg('领取成功', { icon: 1, time: 1000 }, function() {
                            window.location.href = '/pet/student/tasks';
                        });
                    } else {
                        layer.msg(res.message || '领取失败', { icon: 2 });
                    }
                }
            });
        };

        loadTask();
    });
</script>
@endpush
