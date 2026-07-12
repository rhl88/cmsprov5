@extends('petgarden::layouts.app')

@section('title', '我的任务 - 家园共育宠物园')

@section('content')
<div class="ai-header">
    <div class="header-title">📋 我的任务</div>
    <div class="header-user">
        <span>{{ $student ? $student->name : '同学' }}</span>
        <a href="/pet/logout" style="color:#fff;font-size:13px;">退出</a>
    </div>
</div>

<div class="ai-content">
    <!-- Tab切换 -->
    <div class="ai-card" style="padding:0;">
        <div style="display:flex;border-bottom:1px solid var(--ai-border);">
            <div class="ai-tab-switch active" data-tab="available" style="flex:1;text-align:center;padding:12px 0;font-size:14px;cursor:pointer;">可领取</div>
            <div class="ai-tab-switch" data-tab="my-tasks" style="flex:1;text-align:center;padding:12px 0;font-size:14px;cursor:pointer;">我的任务</div>
        </div>
    </div>

    <!-- 可领取任务 -->
    <div id="tab-available">
        <div id="available-list">
            <p style="color:var(--ai-text-muted);text-align:center;padding:20px 0;">加载中...</p>
        </div>
        <div style="text-align:center;padding:8px 0;">
            <button type="button" class="ai-btn" id="load-more-available" style="font-size:13px;display:none;">加载更多</button>
        </div>
    </div>

    <!-- 我的任务 -->
    <div id="tab-my-tasks" style="display:none;">
        <div style="padding:4px 0 8px 0;">
            <select id="status-filter" class="layui-input" style="font-size:13px;">
                <option value="">全部</option>
                <option value="assigned">待执行</option>
                <option value="in_progress">执行中</option>
                <option value="completed">已完成</option>
            </select>
        </div>
        <div id="my-task-list">
            <p style="color:var(--ai-text-muted);text-align:center;padding:20px 0;">加载中...</p>
        </div>
        <div style="text-align:center;padding:8px 0;">
            <button type="button" class="ai-btn" id="load-more-my-tasks" style="font-size:13px;display:none;">加载更多</button>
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
    layui.use(['jquery', 'layer', 'form'], function() {
        var $ = layui.jquery;
        var layer = layui.layer;
        var availablePage = 1;
        var myTaskPage = 1;

        // Tab切换
        $('.ai-tab-switch').on('click', function() {
            var tab = $(this).data('tab');
            $('.ai-tab-switch').removeClass('active');
            $(this).addClass('active');
            $('#tab-available, #tab-my-tasks').hide();
            $('#tab-' + tab).show();

            if (tab === 'my-tasks' && $('#my-task-list').children().length === 1) {
                loadMyTasks();
            }
        });

        // 加载可领取任务
        function loadAvailableTasks() {
            $.ajax({
                url: '/pet/student/api/tasks/available?page=' + availablePage,
                type: 'GET',
                dataType: 'json',
                success: function(res) {
                    if (res.code === 0) {
                        var items = (res.data && res.data.items) || [];
                        var html = '';
                        items.forEach(function(t) {
                            var cycleMap = { once: '一次性', daily: '每日', daily_multi: '每日多次', weekly: '每周', monthly: '每月' };
                            var rewardInfo = '';
                            if (t.reward) {
                                rewardInfo = '积分+' + t.reward.points;
                                if (t.reward.experience > 0) rewardInfo += ' 经验+' + t.reward.experience;
                                if (t.reward.happiness > 0) rewardInfo += ' 心情+' + t.reward.happiness;
                            }
                            html += '<div class="ai-card" style="margin-bottom:8px;cursor:pointer;" onclick="viewTask(' + t.id + ')">' +
                                '<div style="display:flex;justify-content:space-between;align-items:center;">' +
                                '<div><strong style="font-size:15px;">' + t.name + '</strong>' +
                                '<div style="font-size:12px;color:var(--ai-text-muted);margin-top:4px;">' +
                                (cycleMap[t.cycle_type] || t.cycle_type) +
                                (t.base_duration ? ' · 预计' + t.base_duration + '分钟' : '') +
                                '</div></div>' +
                                '<div style="text-align:right;">' +
                                (rewardInfo ? '<div style="font-size:12px;color:var(--ai-primary);margin-bottom:4px;">' + rewardInfo + '</div>' : '') +
                                '<button class="ai-btn ai-btn-primary" style="font-size:12px;padding:4px 12px;" onclick="event.stopPropagation();claimTask(' + t.id + ')">领取</button>' +
                                '</div></div></div>';
                        });
                        if (availablePage === 1) {
                            $('#available-list').html(html || '<p style="color:var(--ai-text-muted);text-align:center;padding:20px 0;">暂无可领取任务</p>');
                        } else {
                            $('#available-list').append(html);
                        }
                        var pagination = res.data && res.data.pagination;
                        if (pagination && pagination.current_page < pagination.last_page) {
                            $('#load-more-available').show();
                        } else {
                            $('#load-more-available').hide();
                        }
                    }
                }
            });
        }

        // 加载我的任务
        function loadMyTasks() {
            var status = $('#status-filter').val();
            var url = '/pet/student/api/tasks?page=' + myTaskPage;
            if (status) url += '&status=' + status;

            $.ajax({
                url: url,
                type: 'GET',
                dataType: 'json',
                success: function(res) {
                    if (res.code === 0) {
                        var items = (res.data && res.data.items) || [];
                        var html = '';
                        items.forEach(function(a) {
                            var task = a.task || {};
                            var statusMap = { assigned: '待执行', in_progress: '执行中', completed: '已完成' };
                            var statusColor = { assigned: 'var(--ai-text-muted)', in_progress: 'var(--ai-primary)', completed: 'var(--ai-success)' };
                            var actionBtn = '';
                            if (a.status === 'assigned') {
                                actionBtn = '<button class="ai-btn ai-btn-primary" style="font-size:12px;padding:4px 12px;" onclick="startTask(' + a.id + ')">开始</button>';
                            } else if (a.status === 'in_progress') {
                                actionBtn = '<button class="ai-btn ai-btn-primary" style="font-size:12px;padding:4px 12px;" onclick="completeTask(' + a.id + ')">完成</button>';
                            }
                            html += '<div class="ai-card" style="margin-bottom:8px;">' +
                                '<div style="display:flex;justify-content:space-between;align-items:center;">' +
                                '<div><strong>' + (task.name || '未知任务') + '</strong>' +
                                '<div style="font-size:12px;color:' + (statusColor[a.status] || '') + ';margin-top:4px;">' + (statusMap[a.status] || a.status) + '</div></div>' +
                                '<div>' + actionBtn + '</div>' +
                                '</div></div>';
                        });
                        if (myTaskPage === 1) {
                            $('#my-task-list').html(html || '<p style="color:var(--ai-text-muted);text-align:center;padding:20px 0;">暂无任务</p>');
                        } else {
                            $('#my-task-list').append(html);
                        }
                        var pagination = res.data && res.data.pagination;
                        if (pagination && pagination.current_page < pagination.last_page) {
                            $('#load-more-my-tasks').show();
                        } else {
                            $('#load-more-my-tasks').hide();
                        }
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
                        layer.msg('领取成功', { icon: 1, time: 1000 });
                        availablePage = 1;
                        loadAvailableTasks();
                    } else {
                        layer.msg(res.message || '领取失败', { icon: 2 });
                    }
                }
            });
        };

        // 开始任务
        window.startTask = function(assignmentId) {
            $.ajax({
                url: '/pet/student/api/tasks/start',
                type: 'POST',
                dataType: 'json',
                contentType: 'application/json',
                data: JSON.stringify({ assignment_id: assignmentId }),
                success: function(res) {
                    if (res.code === 0) {
                        layer.msg('已开始执行', { icon: 1, time: 1000 });
                        myTaskPage = 1;
                        loadMyTasks();
                    } else {
                        layer.msg(res.message || '操作失败', { icon: 2 });
                    }
                }
            });
        };

        // 完成任务
        window.completeTask = function(assignmentId) {
            layer.confirm('确定提交完成？提交后需等待家长审核。', { icon: 3, title: '操作提示' }, function(index) {
                layer.close(index);
                $.ajax({
                    url: '/pet/student/api/tasks/complete',
                    type: 'POST',
                    dataType: 'json',
                    contentType: 'application/json',
                    data: JSON.stringify({ assignment_id: assignmentId }),
                    success: function(res) {
                        if (res.code === 0) {
                            layer.msg('已提交，等待审核', { icon: 1, time: 1000 });
                            myTaskPage = 1;
                            loadMyTasks();
                        } else {
                            layer.msg(res.message || '操作失败', { icon: 2 });
                        }
                    }
                });
            });
        };

        // 查看任务详情
        window.viewTask = function(id) {
            window.location.href = '/pet/student/tasks/' + id;
        };

        // 状态筛选
        $('#status-filter').on('change', function() {
            myTaskPage = 1;
            loadMyTasks();
        });

        // 加载更多
        $('#load-more-available').on('click', function() { availablePage++; loadAvailableTasks(); });
        $('#load-more-my-tasks').on('click', function() { myTaskPage++; loadMyTasks(); });

        loadAvailableTasks();
    });
</script>
@endpush
