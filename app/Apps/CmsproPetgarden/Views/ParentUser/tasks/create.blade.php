@extends('petgarden::layouts.app')

@section('title', '创建任务 - 家园共育宠物园')

@section('content')
<div class="ai-header">
    <div class="header-title">📋 创建任务</div>
    <div class="header-user">
        <a href="/pet/parent/tasks" style="color:#fff;font-size:13px;">返回</a>
    </div>
</div>

<div class="ai-content">
    <form id="task-form" class="layui-form" style="padding:0;">
        <!-- 基本信息 -->
        <div class="ai-card">
            <div class="ai-card-title"><span class="card-icon">📝</span> 基本信息</div>
            <div class="ai-form-group">
                <label>任务名称 <span style="color:var(--ai-danger);">*</span></label>
                <input type="text" name="name" placeholder="请输入任务名称" class="layui-input" maxlength="100">
            </div>
            <div class="ai-form-group">
                <label>任务描述</label>
                <textarea name="description" placeholder="请输入任务描述" class="layui-textarea" rows="3"></textarea>
            </div>
            <div class="ai-form-group">
                <label>任务分类</label>
                <select name="category_id" id="category-select">
                    <option value="">请选择分类</option>
                </select>
            </div>
            <div class="ai-form-group">
                <label>任务图片</label>
                <input type="text" name="image_url" placeholder="图片URL" class="layui-input">
            </div>
        </div>

        <!-- 周期设置 -->
        <div class="ai-card">
            <div class="ai-card-title"><span class="card-icon">🔄</span> 周期设置</div>
            <div class="ai-form-group">
                <label>执行周期 <span style="color:var(--ai-danger);">*</span></label>
                <select name="cycle_type" id="cycle-select" lay-filter="cycle_type">
                    <option value="">请选择周期</option>
                    <option value="once">一次性</option>
                    <option value="daily">每日</option>
                    <option value="daily_multi">每日多次</option>
                    <option value="weekly">每周</option>
                    <option value="monthly">每月</option>
                </select>
            </div>
            <div class="ai-form-group">
                <label>预估用时（分钟）</label>
                <input type="number" name="base_duration" min="0" value="30" class="layui-input">
            </div>
        </div>

        <!-- 可见学生 -->
        <div class="ai-card">
            <div class="ai-card-title"><span class="card-icon">👦</span> 可见学生</div>
            <div id="student-list" style="padding:8px 0;">
                <p style="color:var(--ai-text-muted);text-align:center;">加载中...</p>
            </div>
            <div class="ai-form-group" style="margin-top:8px;">
                <label><input type="checkbox" id="select-all-students"> 全选</label>
            </div>
        </div>

        <!-- 领取限制 -->
        <div class="ai-card">
            <div class="ai-card-title"><span class="card-icon">🔢</span> 领取限制</div>
            <div class="ai-form-group">
                <label><input type="checkbox" name="limit_enabled" value="1" id="limit-enabled"> 限制领取次数</label>
            </div>
            <div class="ai-form-group" id="max-claim-group" style="display:none;">
                <label>最大领取次数</label>
                <input type="number" name="max_claim_count" min="1" value="1" class="layui-input">
            </div>
        </div>

        <!-- 奖励设置 -->
        <div class="ai-card">
            <div class="ai-card-title"><span class="card-icon">🎁</span> 奖励设置</div>
            <div class="ai-form-group">
                <label>积分</label>
                <input type="number" name="reward[points]" min="0" value="10" class="layui-input">
            </div>
            <div class="ai-form-group">
                <label>经验</label>
                <input type="number" name="reward[experience]" min="0" value="5" class="layui-input">
            </div>
            <div class="ai-form-group">
                <label>心情</label>
                <input type="number" name="reward[happiness]" min="0" value="5" class="layui-input">
            </div>
        </div>

        <!-- 奖励阶梯 -->
        <div class="ai-card">
            <div class="ai-card-title">
                <span class="card-icon">📊</span> 奖励阶梯
                <button type="button" class="ai-btn ai-btn-primary" style="float:right;font-size:12px;padding:4px 10px;" id="add-ladder-btn">+ 添加阶梯</button>
            </div>
            <div id="ladder-list" style="padding:8px 0;">
                <p style="color:var(--ai-text-muted);text-align:center;font-size:13px;">用时越短积分越高</p>
            </div>
        </div>

        <button type="button" class="ai-btn ai-btn-primary" id="submit-btn" style="width:100%;margin:16px 0;padding:12px;">创建任务</button>
    </form>
</div>
@endsection

@push('scripts')
<script>
    layui.use(['jquery', 'layer', 'form'], function() {
        var $ = layui.jquery;
        var layer = layui.layer;
        var form = layui.form;
        var ladderIndex = 0;

        // 加载分类
        function loadCategories() {
            $.ajax({
                url: '/pet/parent/api/tasks/categories',
                type: 'GET',
                dataType: 'json',
                success: function(res) {
                    if (res.code === 0) {
                        var items = res.data || [];
                        var html = '<option value="">请选择分类</option>';
                        items.forEach(function(c) {
                            html += '<option value="' + c.id + '">' + c.name + '</option>';
                        });
                        $('#category-select').html(html);
                        form.render('select');
                    }
                }
            });
        }

        // 加载学生列表
        function loadStudents() {
            $.ajax({
                url: '/pet/parent/api/points/students',
                type: 'GET',
                dataType: 'json',
                success: function(res) {
                    if (res.code === 0) {
                        var students = res.data || [];
                        var html = '';
                        students.forEach(function(s) {
                            html += '<div style="padding:6px 0;"><label><input type="checkbox" name="students[]" value="' + s.id + '" class="student-checkbox"> ' + s.name + '</label></div>';
                        });
                        $('#student-list').html(html || '<p style="color:var(--ai-text-muted);text-align:center;">暂无关联学生</p>');
                        form.render('checkbox');
                    }
                }
            });
        }

        // 全选学生
        $('#select-all-students').on('change', function() {
            $('.student-checkbox').prop('checked', $(this).prop('checked'));
            form.render('checkbox');
        });

        // 领取限制开关
        $('#limit-enabled').on('change', function() {
            $('#max-claim-group').toggle($(this).prop('checked'));
        });

        // 添加阶梯
        $('#add-ladder-btn').on('click', function() {
            ladderIndex++;
            var html = '<div class="ai-ladder-item" data-index="' + ladderIndex + '" style="display:flex;gap:8px;align-items:center;padding:6px 0;border-bottom:1px solid var(--ai-border);">' +
                '<input type="number" name="ladders[' + ladderIndex + '][min_time]" placeholder="最短(分)" min="0" class="layui-input" style="width:25%;">' +
                '<input type="number" name="ladders[' + ladderIndex + '][max_time]" placeholder="最长(分)" min="0" class="layui-input" style="width:25%;">' +
                '<input type="number" name="ladders[' + ladderIndex + '][points]" placeholder="积分" min="0" class="layui-input" style="width:25%;">' +
                '<button type="button" class="ai-btn remove-ladder" style="font-size:12px;padding:2px 8px;color:var(--ai-danger);">删除</button>' +
                '</div>';
            $('#ladder-list').append(html);
        });

        // 删除阶梯
        $(document).on('click', '.remove-ladder', function() {
            $(this).closest('.ai-ladder-item').remove();
        });

        // 提交表单
        $('#submit-btn').on('click', function() {
            var name = $('input[name=name]').val();
            var cycleType = $('#cycle-select').val();

            if (!name) { layer.msg('请输入任务名称', { icon: 0 }); return; }
            if (!cycleType) { layer.msg('请选择执行周期', { icon: 0 }); return; }

            var studentIds = [];
            $('.student-checkbox:checked').each(function() {
                studentIds.push(parseInt($(this).val()));
            });

            // 收集阶梯数据
            var ladders = [];
            $('.ai-ladder-item').each(function() {
                var minTime = parseInt($(this).find('input[name*=min_time]').val()) || 0;
                var points = parseInt($(this).find('input[name*=points]').val()) || 0;
                if (points > 0) {
                    ladders.push({
                        min_time: minTime,
                        max_time: parseInt($(this).find('input[name*=max_time]').val()) || null,
                        points: points
                    });
                }
            });

            var data = {
                name: name,
                description: $('textarea[name=description]').val(),
                category_id: $('#category-select').val() ? parseInt($('#category-select').val()) : null,
                image_url: $('input[name=image_url]').val(),
                cycle_type: cycleType,
                base_duration: parseInt($('input[name=base_duration]').val()) || 0,
                visible_students: studentIds,
                limit_enabled: $('#limit-enabled').prop('checked') ? 1 : 0,
                max_claim_count: parseInt($('input[name=max_claim_count]').val()) || 0,
                reward: {
                    points: parseInt($('input[name="reward[points]"]').val()) || 0,
                    experience: parseInt($('input[name="reward[experience]"]').val()) || 0,
                    happiness: parseInt($('input[name="reward[happiness]"]').val()) || 0
                },
                ladders: ladders
            };

            $.ajax({
                url: '/pet/parent/api/tasks',
                type: 'POST',
                dataType: 'json',
                contentType: 'application/json',
                data: JSON.stringify(data),
                success: function(res) {
                    if (res.code === 0) {
                        layer.msg('创建成功', { icon: 1, time: 1000 }, function() {
                            window.location.href = '/pet/parent/tasks';
                        });
                    } else {
                        layer.msg(res.message || '创建失败', { icon: 2 });
                    }
                },
                error: function() {
                    layer.msg('请求失败', { icon: 2 });
                }
            });
        });

        loadCategories();
        loadStudents();
    });
</script>
@endpush
