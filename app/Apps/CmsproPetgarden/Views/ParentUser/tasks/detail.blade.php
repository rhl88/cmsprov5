@extends('petgarden::layouts.app')

@section('title', '任务详情 - 家园共育宠物园')

@section('content')
<div class="ai-header">
    <div class="header-title">📋 任务详情</div>
    <div class="header-user">
        <a href="/pet/parent/tasks" style="color:#fff;font-size:13px;">返回</a>
    </div>
</div>

<div class="ai-content">
    <div id="task-detail">
        <p style="color:var(--ai-text-muted);text-align:center;padding:20px 0;">加载中...</p>
    </div>
</div>

<div class="ai-footer">
    <div class="ai-tab-bar">
        <a class="ai-tab-item" href="/pet/parent">
            <span class="tab-icon">🏠</span>
            <span>首页</span>
        </a>
        <a class="ai-tab-item" href="/pet/parent/pets">
            <span class="tab-icon">🐾</span>
            <span>宠物</span>
        </a>
        <a class="ai-tab-item active" href="/pet/parent/tasks">
            <span class="tab-icon">📋</span>
            <span>任务</span>
        </a>
        <a class="ai-tab-item" href="/pet/parent/points">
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
                url: '/pet/parent/api/tasks/' + taskId,
                type: 'GET',
                dataType: 'json',
                success: function(res) {
                    if (res.code === 0 && res.data) {
                        var t = res.data;
                        var cycleMap = { once: '一次性', daily: '每日', daily_multi: '每日多次', weekly: '每周', monthly: '每月' };
                        var statusLabel = t.status == 1 ? '<span style="color:var(--ai-success);">进行中</span>' : '<span style="color:var(--ai-text-muted);">已停用</span>';

                        var html = '';

                        // 基本信息
                        html += '<div class="ai-card">';
                        html += '<div class="ai-card-title"><span class="card-icon">📝</span> 基本信息</div>';
                        html += '<div style="padding:8px 0;">';
                        html += '<div style="display:flex;justify-content:space-between;padding:6px 0;border-bottom:1px solid var(--ai-border);"><span style="color:var(--ai-text-light);">任务名称</span><strong>' + t.name + '</strong></div>';
                        html += '<div style="display:flex;justify-content:space-between;padding:6px 0;border-bottom:1px solid var(--ai-border);"><span style="color:var(--ai-text-light);">状态</span>' + statusLabel + '</div>';
                        html += '<div style="display:flex;justify-content:space-between;padding:6px 0;border-bottom:1px solid var(--ai-border);"><span style="color:var(--ai-text-light);">执行周期</span>' + (cycleMap[t.cycle_type] || t.cycle_type) + '</div>';
                        html += '<div style="display:flex;justify-content:space-between;padding:6px 0;border-bottom:1px solid var(--ai-border);"><span style="color:var(--ai-text-light);">预估用时</span>' + (t.base_duration || '-') + '分钟</div>';
                        if (t.description) {
                            html += '<div style="padding:8px 0;color:var(--ai-text-light);">' + t.description + '</div>';
                        }
                        html += '</div></div>';

                        // 奖励信息
                        if (t.reward) {
                            html += '<div class="ai-card">';
                            html += '<div class="ai-card-title"><span class="card-icon">🎁</span> 奖励</div>';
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
                            t.reward_ladders.forEach(function(l) {
                                var timeRange = l.min_time + '分钟' + (l.max_time ? ' ~ ' + l.max_time + '分钟' : '以上');
                                html += '<div style="display:flex;justify-content:space-between;padding:6px 0;border-bottom:1px solid var(--ai-border);"><span>' + timeRange + '</span><span style="color:var(--ai-primary);">' + l.points + '积分</span></div>';
                            });
                            html += '</div>';
                        }

                        // 分配记录
                        if (t.assignments && t.assignments.length > 0) {
                            html += '<div class="ai-card">';
                            html += '<div class="ai-card-title"><span class="card-icon">👥</span> 分配记录</div>';
                            t.assignments.forEach(function(a) {
                                var statusMap = { assigned: '待执行', in_progress: '执行中', completed: '已完成' };
                                var statusColor = { assigned: 'var(--ai-text-muted)', in_progress: 'var(--ai-primary)', completed: 'var(--ai-success)' };
                                html += '<div style="display:flex;justify-content:space-between;padding:6px 0;border-bottom:1px solid var(--ai-border);">';
                                html += '<span>' + (a.student ? a.student.name : '未知') + '</span>';
                                html += '<span style="color:' + (statusColor[a.status] || '') + ';">' + (statusMap[a.status] || a.status) + '</span>';
                                html += '</div>';
                            });
                            html += '</div>';
                        }

                        // 完成记录（待审核）
                        if (t.completions && t.completions.length > 0) {
                            html += '<div class="ai-card">';
                            html += '<div class="ai-card-title"><span class="card-icon">✅</span> 完成记录</div>';
                            t.completions.forEach(function(c) {
                                var statusMap = { pending: '待审核', approved: '已通过', rejected: '已拒绝' };
                                var statusColor = { pending: 'var(--ai-warning)', approved: 'var(--ai-success)', rejected: 'var(--ai-danger)' };
                                html += '<div style="display:flex;justify-content:space-between;align-items:center;padding:8px 0;border-bottom:1px solid var(--ai-border);">';
                                html += '<div><div>' + (c.student ? c.student.name : '未知') + '</div><div style="font-size:12px;color:var(--ai-text-muted);">' + (c.submission_time || '') + '</div></div>';
                                html += '<div>';
                                if (c.status === 'pending') {
                                    html += '<button class="ai-btn ai-btn-primary" style="font-size:12px;padding:4px 10px;margin-right:4px;" onclick="reviewCompletion(' + c.id + ', \'approved\')">通过</button>';
                                    html += '<button class="ai-btn" style="font-size:12px;padding:4px 10px;color:var(--ai-danger);" onclick="reviewCompletion(' + c.id + ', \'rejected\')">拒绝</button>';
                                } else {
                                    html += '<span style="color:' + (statusColor[c.status] || '') + ';">' + (statusMap[c.status] || c.status) + '</span>';
                                }
                                html += '</div></div>';
                            });
                            html += '</div>';
                        }

                        // 操作按钮
                        html += '<div style="display:flex;gap:8px;margin:16px 0;">';
                        html += '<button class="ai-btn ai-btn-primary" style="flex:1;" onclick="window.location.href=\'/pet/parent/tasks\'">返回列表</button>';
                        html += '<button class="ai-btn" style="flex:1;color:var(--ai-danger);" onclick="deleteTask(' + t.id + ')">删除任务</button>';
                        html += '</div>';

                        $('#task-detail').html(html);
                    } else {
                        $('#task-detail').html('<p style="color:var(--ai-text-muted);text-align:center;padding:20px 0;">任务不存在</p>');
                    }
                }
            });
        }

        // 审核完成
        window.reviewCompletion = function(completionId, status) {
            var statusText = status === 'approved' ? '通过' : '拒绝';
            layer.confirm('确定' + statusText + '该任务完成？', { icon: 3, title: '操作提示' }, function(index) {
                layer.close(index);
                $.ajax({
                    url: '/pet/parent/api/tasks/review',
                    type: 'POST',
                    dataType: 'json',
                    contentType: 'application/json',
                    data: JSON.stringify({ completion_id: completionId, status: status }),
                    success: function(res) {
                        if (res.code === 0) {
                            layer.msg('审核成功', { icon: 1, time: 1000 });
                            loadTask();
                        } else {
                            layer.msg(res.message || '审核失败', { icon: 2 });
                        }
                    }
                });
            });
        };

        // 删除任务
        window.deleteTask = function(id) {
            layer.confirm('确定删除该任务？删除后不可恢复。', { icon: 3, title: '操作提示' }, function(index) {
                layer.close(index);
                $.ajax({
                    url: '/pet/parent/api/tasks/' + id,
                    type: 'DELETE',
                    dataType: 'json',
                    success: function(res) {
                        if (res.code === 0) {
                            layer.msg('删除成功', { icon: 1, time: 1000 }, function() {
                                window.location.href = '/pet/parent/tasks';
                            });
                        } else {
                            layer.msg(res.message || '删除失败', { icon: 2 });
                        }
                    }
                });
            });
        };

        loadTask();
    });
</script>
@endpush
