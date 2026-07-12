@extends('petgarden::layouts.app')

@section('title', '积分管理 - 家园共育宠物园')

@section('content')
<div class="ai-header">
    <div class="header-title">⭐ 积分管理</div>
    <div class="header-user">
        <span>{{ $teacher ? $teacher->name : '老师' }}</span>
        <a href="/pet/logout" style="color:#fff;font-size:13px;">退出</a>
    </div>
</div>

<div class="ai-content">
    <!-- 积分统计 -->
    <div class="ai-card">
        <div class="ai-card-title">
            <span class="card-icon">📊</span> 积分概览
        </div>
        <div style="display:flex;justify-content:space-around;text-align:center;padding:12px 0;">
            <div><div style="font-size:24px;font-weight:bold;color:var(--ai-primary);" id="total-points">0</div><div style="font-size:12px;color:var(--ai-text-muted);">班级总积分</div></div>
            <div><div style="font-size:24px;font-weight:bold;color:var(--ai-success);" id="student-count">0</div><div style="font-size:12px;color:var(--ai-text-muted);">学生人数</div></div>
        </div>
    </div>

    <!-- 发放积分 -->
    <div class="ai-card">
        <div class="ai-card-title">
            <span class="card-icon">🎁</span> 发放积分
        </div>
        <div style="padding:12px 0;">
            <div class="ai-form-group">
                <label>选择学生</label>
                <div id="student-selector" style="display:flex;flex-wrap:wrap;gap:8px;margin-top:8px;">
                    <p style="color:var(--ai-text-muted);font-size:13px;">加载中...</p>
                </div>
            </div>
            <div class="ai-form-group">
                <label>选择规则</label>
                <select id="rule-select" class="layui-input" style="margin-top:8px;">
                    <option value="">请选择积分规则</option>
                </select>
            </div>
            <button type="button" class="ai-btn ai-btn-primary" id="grant-btn" style="width:100%;margin-top:12px;">发放积分</button>
        </div>
    </div>

    <!-- 积分规则管理 -->
    <div class="ai-card">
        <div class="ai-card-title">
            <span class="card-icon">📋</span> 积分规则
            <button type="button" class="ai-btn ai-btn-primary" style="float:right;font-size:13px;padding:4px 12px;" id="add-rule-btn">添加规则</button>
        </div>
        <div id="rule-list" style="margin-top:12px;">
            <p style="color:var(--ai-text-muted);text-align:center;padding:20px 0;">加载中...</p>
        </div>
    </div>

    <!-- 积分记录 -->
    <div class="ai-card">
        <div class="ai-card-title">
            <span class="card-icon">📝</span> 积分记录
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
        <a class="ai-tab-item" href="/pet/teacher">
            <span class="tab-icon">🏠</span>
            <span>首页</span>
        </a>
        <a class="ai-tab-item" href="/pet/teacher/pets">
            <span class="tab-icon">🐾</span>
            <span>宠物</span>
        </a>
        <a class="ai-tab-item active" href="/pet/teacher/points">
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
    layui.use(['jquery', 'layer', 'form'], function() {
        var $ = layui.jquery;
        var layer = layui.layer;
        var form = layui.form;
        var selectedStudents = [];
        var recordPage = 1;

        function loadStudents() {
            $.ajax({
                url: '/pet/teacher/api/points/students',
                type: 'GET',
                dataType: 'json',
                success: function(res) {
                    if (res.code === 0) {
                        var students = res.data || [];
                        $('#student-count').text(students.length);
                        var html = '';
                        if (students.length === 0) {
                            html = '<p style="color:var(--ai-text-muted);font-size:13px;">暂无学生</p>';
                        } else {
                            students.forEach(function(s) {
                                html += '<span class="ai-tag" data-id="' + s.id + '" style="cursor:pointer;padding:4px 12px;border-radius:16px;font-size:13px;border:1px solid var(--ai-border);margin:2px;">' + s.name + '</span>';
                            });
                        }
                        $('#student-selector').html(html);

                        // 计算总积分
                        var total = 0;
                        students.forEach(function(s) {
                            if (s.points && s.points.length > 0) {
                                s.points.forEach(function(p) {
                                    if (p.source === 'school') total += p.points;
                                });
                            }
                        });
                        $('#total-points').text(total);

                        // 点击选择学生
                        $('#student-selector .ai-tag').on('click', function() {
                            var id = $(this).data('id');
                            if ($(this).hasClass('ai-tag-active')) {
                                $(this).removeClass('ai-tag-active');
                                selectedStudents = selectedStudents.filter(function(sid) { return sid !== id; });
                            } else {
                                $(this).addClass('ai-tag-active');
                                selectedStudents.push(id);
                            }
                        });
                    }
                }
            });
        }

        function loadRules() {
            $.ajax({
                url: '/pet/teacher/api/points/rules',
                type: 'GET',
                dataType: 'json',
                success: function(res) {
                    if (res.code === 0) {
                        var rules = res.data || [];
                        // 填充规则下拉
                        var selectHtml = '<option value="">请选择积分规则</option>';
                        rules.forEach(function(r) {
                            var typeLabel = r.type === 'add' ? '+' : '-';
                            selectHtml += '<option value="' + r.id + '">' + r.name + ' (' + typeLabel + r.points + '分)</option>';
                        });
                        $('#rule-select').html(selectHtml);
                        form.render('select');

                        // 渲染规则列表
                        var listHtml = '';
                        if (rules.length === 0) {
                            listHtml = '<p style="color:var(--ai-text-muted);text-align:center;padding:20px 0;">暂无积分规则</p>';
                        } else {
                            rules.forEach(function(r) {
                                var typeColor = r.type === 'add' ? 'var(--ai-success)' : 'var(--ai-danger)';
                                var typeLabel = r.type === 'add' ? '增加' : '扣除';
                                listHtml += '<div style="display:flex;justify-content:space-between;align-items:center;padding:10px 0;border-bottom:1px solid var(--ai-border);">' +
                                    '<div><strong>' + r.name + '</strong><span style="color:' + typeColor + ';margin-left:8px;">' + typeLabel + r.points + '分</span>' +
                                    (r.experience > 0 ? '<span style="color:var(--ai-primary);margin-left:8px;font-size:12px;">经验+' + r.experience + '</span>' : '') +
                                    (r.happiness > 0 ? '<span style="color:var(--ai-warning);margin-left:8px;font-size:12px;">心情+' + r.happiness + '</span>' : '') +
                                    '</div>' +
                                    '<div><button class="ai-btn" style="font-size:12px;padding:2px 8px;" onclick="editRule(' + r.id + ')">编辑</button> <button class="ai-btn" style="font-size:12px;padding:2px 8px;color:var(--ai-danger);" onclick="deleteRule(' + r.id + ')">删除</button></div>' +
                                    '</div>';
                            });
                        }
                        $('#rule-list').html(listHtml);
                    }
                }
            });
        }

        function loadRecords() {
            $.ajax({
                url: '/pet/teacher/api/points/records?page=' + recordPage,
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
                                '<div style="color:' + typeColor + ';font-weight:bold;">' + typeSign + r.points + '</div>' +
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

        // 发放积分
        $('#grant-btn').on('click', function() {
            var ruleId = $('#rule-select').val();
            if (selectedStudents.length === 0) {
                layer.msg('请选择学生', { icon: 0, time: 1500 });
                return;
            }
            if (!ruleId) {
                layer.msg('请选择积分规则', { icon: 0, time: 1500 });
                return;
            }

            $.ajax({
                url: '/pet/teacher/api/points/batch-grant',
                type: 'POST',
                dataType: 'json',
                contentType: 'application/json',
                data: JSON.stringify({ student_ids: selectedStudents, rule_id: parseInt(ruleId) }),
                success: function(res) {
                    if (res.code === 0) {
                        layer.msg(res.message || '发放成功', { icon: 1, time: 1500 });
                        selectedStudents = [];
                        $('#student-selector .ai-tag').removeClass('ai-tag-active');
                        loadStudents();
                        recordPage = 1;
                        loadRecords();
                    } else {
                        layer.msg(res.message || '发放失败', { icon: 2, time: 1500 });
                    }
                },
                error: function() {
                    layer.msg('请求失败', { icon: 2, time: 1500 });
                }
            });
        });

        // 添加规则弹窗
        $('#add-rule-btn').on('click', function() {
            layer.open({
                type: 1,
                title: '添加积分规则',
                shade: 0.3,
                area: ['90%', '480px'],
                content: '<form class="layui-form" lay-filter="add-rule-form" style="padding:15px;">' +
                    '<div class="ai-form-group"><label>规则名称</label><input type="text" name="name" placeholder="请输入规则名称" class="layui-input"></div>' +
                    '<div class="ai-form-group"><label>类型</label><select name="type"><option value="add">增加积分</option><option value="reduce">扣除积分</option></select></div>' +
                    '<div class="ai-form-group"><label>积分值</label><input type="number" name="points" min="1" value="1" class="layui-input"></div>' +
                    '<div class="ai-form-group"><label>经验值</label><input type="number" name="experience" min="0" value="0" class="layui-input"></div>' +
                    '<div class="ai-form-group"><label>心情值</label><input type="number" name="happiness" min="0" value="0" class="layui-input"></div>' +
                    '<div class="ai-form-group"><label>描述</label><textarea name="description" placeholder="规则描述" class="layui-textarea"></textarea></div>' +
                    '<button type="button" class="ai-btn ai-btn-primary" id="submit-add-rule" style="width:100%;margin-top:16px;">确认添加</button>' +
                    '</form>',
                success: function() {
                    form.render('select');
                }
            });

            $(document).on('click', '#submit-add-rule', function() {
                var data = {
                    name: $('input[name=name]').val(),
                    type: $('select[name=type]').val(),
                    points: parseInt($('input[name=points]').val()) || 1,
                    experience: parseInt($('input[name=experience]').val()) || 0,
                    happiness: parseInt($('input[name=happiness]').val()) || 0,
                    description: $('textarea[name=description]').val()
                };

                if (!data.name) {
                    layer.msg('请填写规则名称', { icon: 0, time: 1500 });
                    return;
                }

                $.ajax({
                    url: '/pet/teacher/api/points/rules',
                    type: 'POST',
                    dataType: 'json',
                    contentType: 'application/json',
                    data: JSON.stringify(data),
                    success: function(res) {
                        if (res.code === 0) {
                            layer.msg('添加成功', { icon: 1, time: 1000 }, function() {
                                layer.closeAll();
                                loadRules();
                            });
                        } else {
                            layer.msg(res.message || '添加失败', { icon: 2, time: 1500 });
                        }
                    },
                    error: function() {
                        layer.msg('请求失败', { icon: 2, time: 1500 });
                    }
                });
            });
        });

        // 编辑规则
        window.editRule = function(id) {
            $.ajax({
                url: '/pet/teacher/api/points/rules/' + id,
                type: 'GET',
                dataType: 'json',
                success: function(res) {
                    if (res.code === 0 && res.data) {
                        var rule = res.data;
                        layer.open({
                            type: 1,
                            title: '编辑积分规则',
                            shade: 0.3,
                            area: ['90%', '480px'],
                            content: '<form class="layui-form" lay-filter="edit-rule-form" style="padding:15px;">' +
                                '<div class="ai-form-group"><label>规则名称</label><input type="text" name="name" value="' + rule.name + '" class="layui-input"></div>' +
                                '<div class="ai-form-group"><label>类型</label><select name="type"><option value="add"' + (rule.type === 'add' ? ' selected' : '') + '>增加积分</option><option value="reduce"' + (rule.type === 'reduce' ? ' selected' : '') + '>扣除积分</option></select></div>' +
                                '<div class="ai-form-group"><label>积分值</label><input type="number" name="points" min="1" value="' + rule.points + '" class="layui-input"></div>' +
                                '<div class="ai-form-group"><label>经验值</label><input type="number" name="experience" min="0" value="' + (rule.experience || 0) + '" class="layui-input"></div>' +
                                '<div class="ai-form-group"><label>心情值</label><input type="number" name="happiness" min="0" value="' + (rule.happiness || 0) + '" class="layui-input"></div>' +
                                '<div class="ai-form-group"><label>描述</label><textarea name="description" class="layui-textarea">' + (rule.description || '') + '</textarea></div>' +
                                '<button type="button" class="ai-btn ai-btn-primary" id="submit-edit-rule" data-id="' + id + '" style="width:100%;margin-top:16px;">确认修改</button>' +
                                '</form>',
                            success: function() {
                                form.render('select');
                            }
                        });

                        $(document).on('click', '#submit-edit-rule', function() {
                            var editId = $(this).data('id');
                            var data = {
                                name: $('input[name=name]').val(),
                                type: $('select[name=type]').val(),
                                points: parseInt($('input[name=points]').val()) || 1,
                                experience: parseInt($('input[name=experience]').val()) || 0,
                                happiness: parseInt($('input[name=happiness]').val()) || 0,
                                description: $('textarea[name=description]').val()
                            };

                            $.ajax({
                                url: '/pet/teacher/api/points/rules/' + editId,
                                type: 'PUT',
                                dataType: 'json',
                                contentType: 'application/json',
                                data: JSON.stringify(data),
                                success: function(res) {
                                    if (res.code === 0) {
                                        layer.msg('更新成功', { icon: 1, time: 1000 }, function() {
                                            layer.closeAll();
                                            loadRules();
                                        });
                                    } else {
                                        layer.msg(res.message || '更新失败', { icon: 2, time: 1500 });
                                    }
                                },
                                error: function() {
                                    layer.msg('请求失败', { icon: 2, time: 1500 });
                                }
                            });
                        });
                    }
                }
            });
        };

        // 删除规则
        window.deleteRule = function(id) {
            layer.confirm('确定要删除该积分规则？', {
                icon: 3,
                title: '操作提示',
                btn: ['确定', '取消']
            }, function(index) {
                layer.close(index);
                $.ajax({
                    url: '/pet/teacher/api/points/rules/' + id,
                    type: 'DELETE',
                    dataType: 'json',
                    success: function(res) {
                        if (res.code === 0) {
                            layer.msg('删除成功', { icon: 1, time: 1000 });
                            loadRules();
                        } else {
                            layer.msg(res.message || '删除失败', { icon: 2, time: 1500 });
                        }
                    },
                    error: function() {
                        layer.msg('请求失败', { icon: 2, time: 1500 });
                    }
                });
            });
        };

        // 加载更多记录
        $('#load-more-records').on('click', function() {
            recordPage++;
            loadRecords();
        });

        loadStudents();
        loadRules();
        loadRecords();
    });
</script>
@endpush
