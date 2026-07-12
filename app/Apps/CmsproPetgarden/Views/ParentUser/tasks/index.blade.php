@extends('petgarden::layouts.app')

@section('title', '家庭任务 - 家园共育宠物园')

@section('content')
<div class="ai-header">
    <div class="header-title">📋 家庭任务</div>
    <div class="header-user">
        <span>{{ $parent ? $parent->name : '家长' }}</span>
        <a href="/pet/logout" style="color:#fff;font-size:13px;">退出</a>
    </div>
</div>

<div class="ai-content">
    <!-- Tab切换 -->
    <div class="ai-card" style="padding:0;">
        <div style="display:flex;border-bottom:1px solid var(--ai-border);">
            <div class="ai-tab-switch active" data-tab="task-list" style="flex:1;text-align:center;padding:12px 0;font-size:14px;cursor:pointer;">任务列表</div>
            <div class="ai-tab-switch" data-tab="pending-review" style="flex:1;text-align:center;padding:12px 0;font-size:14px;cursor:pointer;">待审核</div>
            <div class="ai-tab-switch" data-tab="categories" style="flex:1;text-align:center;padding:12px 0;font-size:14px;cursor:pointer;">分类管理</div>
        </div>
    </div>

    <!-- 任务列表 -->
    <div id="tab-task-list">
        <div style="padding:0 0 8px 0;text-align:right;">
            <button type="button" class="ai-btn ai-btn-primary" id="add-task-btn" style="font-size:13px;padding:6px 16px;">+ 创建任务</button>
        </div>
        <div id="task-list">
            <p style="color:var(--ai-text-muted);text-align:center;padding:20px 0;">加载中...</p>
        </div>
        <div style="text-align:center;padding:8px 0;">
            <button type="button" class="ai-btn" id="load-more-tasks" style="font-size:13px;display:none;">加载更多</button>
        </div>
    </div>

    <!-- 待审核 -->
    <div id="tab-pending-review" style="display:none;">
        <div id="pending-list">
            <p style="color:var(--ai-text-muted);text-align:center;padding:20px 0;">加载中...</p>
        </div>
        <div style="text-align:center;padding:8px 0;">
            <button type="button" class="ai-btn" id="load-more-pending" style="font-size:13px;display:none;">加载更多</button>
        </div>
    </div>

    <!-- 分类管理 -->
    <div id="tab-categories" style="display:none;">
        <div style="padding:0 0 8px 0;text-align:right;">
            <button type="button" class="ai-btn ai-btn-primary" id="add-category-btn" style="font-size:13px;padding:6px 16px;">+ 添加分类</button>
        </div>
        <div id="category-list">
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
    layui.use(['jquery', 'layer', 'form'], function() {
        var $ = layui.jquery;
        var layer = layui.layer;
        var form = layui.form;
        var taskPage = 1;
        var pendingPage = 1;

        // Tab切换
        $('.ai-tab-switch').on('click', function() {
            var tab = $(this).data('tab');
            $('.ai-tab-switch').removeClass('active');
            $(this).addClass('active');
            $('#tab-task-list, #tab-pending-review, #tab-categories').hide();
            $('#tab-' + tab).show();

            if (tab === 'pending-review' && $('#pending-list').children().length === 1) {
                loadPendingReviews();
            }
            if (tab === 'categories' && $('#category-list').children().length === 1) {
                loadCategories();
            }
        });

        // 加载任务列表
        function loadTasks() {
            $.ajax({
                url: '/pet/parent/api/tasks?page=' + taskPage,
                type: 'GET',
                dataType: 'json',
                success: function(res) {
                    if (res.code === 0) {
                        var items = (res.data && res.data.items) || [];
                        var html = '';
                        items.forEach(function(t) {
                            var cycleMap = { once: '一次性', daily: '每日', daily_multi: '每日多次', weekly: '每周', monthly: '每月' };
                            var statusLabel = t.status == 1 ? '<span style="color:var(--ai-success);">进行中</span>' : '<span style="color:var(--ai-text-muted);">已停用</span>';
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
                                '<div style="text-align:right;">' + statusLabel +
                                (rewardInfo ? '<div style="font-size:12px;color:var(--ai-primary);margin-top:4px;">' + rewardInfo + '</div>' : '') +
                                '</div></div></div>';
                        });
                        if (taskPage === 1) {
                            $('#task-list').html(html || '<p style="color:var(--ai-text-muted);text-align:center;padding:20px 0;">暂无任务</p>');
                        } else {
                            $('#task-list').append(html);
                        }
                        var pagination = res.data && res.data.pagination;
                        if (pagination && pagination.current_page < pagination.last_page) {
                            $('#load-more-tasks').show();
                        } else {
                            $('#load-more-tasks').hide();
                        }
                    }
                }
            });
        }

        // 加载待审核
        function loadPendingReviews() {
            $.ajax({
                url: '/pet/parent/api/tasks/pending-reviews?page=' + pendingPage,
                type: 'GET',
                dataType: 'json',
                success: function(res) {
                    if (res.code === 0) {
                        var items = (res.data && res.data.items) || [];
                        var html = '';
                        items.forEach(function(c) {
                            var studentName = c.student ? c.student.name : '未知';
                            var taskName = c.task ? c.task.name : '未知任务';
                            html += '<div class="ai-card" style="margin-bottom:8px;">' +
                                '<div style="display:flex;justify-content:space-between;align-items:center;">' +
                                '<div><strong>' + taskName + '</strong>' +
                                '<div style="font-size:12px;color:var(--ai-text-muted);margin-top:4px;">' + studentName + ' · ' + (c.submission_time || '') + '</div></div>' +
                                '<div><button class="ai-btn ai-btn-primary" style="font-size:12px;padding:4px 10px;margin-right:4px;" onclick="reviewCompletion(' + c.id + ', \'approved\')">通过</button>' +
                                '<button class="ai-btn" style="font-size:12px;padding:4px 10px;color:var(--ai-danger);" onclick="reviewCompletion(' + c.id + ', \'rejected\')">拒绝</button></div>' +
                                '</div></div>';
                        });
                        if (pendingPage === 1) {
                            $('#pending-list').html(html || '<p style="color:var(--ai-text-muted);text-align:center;padding:20px 0;">暂无待审核任务</p>');
                        } else {
                            $('#pending-list').append(html);
                        }
                        var pagination = res.data && res.data.pagination;
                        if (pagination && pagination.current_page < pagination.last_page) {
                            $('#load-more-pending').show();
                        } else {
                            $('#load-more-pending').hide();
                        }
                    }
                }
            });
        }

        // 加载分类
        function loadCategories() {
            $.ajax({
                url: '/pet/parent/api/tasks/categories',
                type: 'GET',
                dataType: 'json',
                success: function(res) {
                    if (res.code === 0) {
                        var items = res.data || [];
                        var html = '';
                        items.forEach(function(c) {
                            html += '<div class="ai-card" style="margin-bottom:8px;">' +
                                '<div style="display:flex;justify-content:space-between;align-items:center;">' +
                                '<span>' + c.name + '</span>' +
                                '<div><button class="ai-btn" style="font-size:12px;padding:2px 8px;" onclick="editCategory(' + c.id + ', \'' + c.name.replace(/'/g, "\\'") + '\')">编辑</button> ' +
                                '<button class="ai-btn" style="font-size:12px;padding:2px 8px;color:var(--ai-danger);" onclick="deleteCategory(' + c.id + ')">删除</button></div>' +
                                '</div></div>';
                        });
                        $('#category-list').html(html || '<p style="color:var(--ai-text-muted);text-align:center;padding:20px 0;">暂无分类</p>');
                    }
                }
            });
        }

        // 查看任务详情
        window.viewTask = function(id) {
            window.location.href = '/pet/parent/tasks/' + id;
        };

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
                            pendingPage = 1;
                            loadPendingReviews();
                        } else {
                            layer.msg(res.message || '审核失败', { icon: 2, time: 1500 });
                        }
                    },
                    error: function() {
                        layer.msg('请求失败', { icon: 2, time: 1500 });
                    }
                });
            });
        };

        // 添加分类
        $('#add-category-btn').on('click', function() {
            layer.prompt({ title: '添加分类', formType: 0 }, function(value, index) {
                layer.close(index);
                $.ajax({
                    url: '/pet/parent/api/tasks/categories',
                    type: 'POST',
                    dataType: 'json',
                    contentType: 'application/json',
                    data: JSON.stringify({ name: value }),
                    success: function(res) {
                        if (res.code === 0) {
                            layer.msg('添加成功', { icon: 1, time: 1000 });
                            loadCategories();
                        } else {
                            layer.msg(res.message || '添加失败', { icon: 2, time: 1500 });
                        }
                    }
                });
            });
        });

        // 编辑分类
        window.editCategory = function(id, name) {
            layer.prompt({ title: '编辑分类', formType: 0, value: name }, function(value, index) {
                layer.close(index);
                $.ajax({
                    url: '/pet/parent/api/tasks/categories/' + id,
                    type: 'PUT',
                    dataType: 'json',
                    contentType: 'application/json',
                    data: JSON.stringify({ name: value }),
                    success: function(res) {
                        if (res.code === 0) {
                            layer.msg('更新成功', { icon: 1, time: 1000 });
                            loadCategories();
                        } else {
                            layer.msg(res.message || '更新失败', { icon: 2, time: 1500 });
                        }
                    }
                });
            });
        };

        // 删除分类
        window.deleteCategory = function(id) {
            layer.confirm('确定删除该分类？', { icon: 3, title: '操作提示' }, function(index) {
                layer.close(index);
                $.ajax({
                    url: '/pet/parent/api/tasks/categories/' + id,
                    type: 'DELETE',
                    dataType: 'json',
                    success: function(res) {
                        if (res.code === 0) {
                            layer.msg('删除成功', { icon: 1, time: 1000 });
                            loadCategories();
                        } else {
                            layer.msg(res.message || '删除失败', { icon: 2, time: 1500 });
                        }
                    }
                });
            });
        };

        // 创建任务
        $('#add-task-btn').on('click', function() {
            window.location.href = '/pet/parent/tasks/create';
        });

        // 加载更多
        $('#load-more-tasks').on('click', function() { taskPage++; loadTasks(); });
        $('#load-more-pending').on('click', function() { pendingPage++; loadPendingReviews(); });

        loadTasks();
    });
</script>
@endpush
