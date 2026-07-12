<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>学生管理</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
</head>
<body>
<div class="pear-container">
    <div class="layui-card">
        <div class="layui-card-body">
            <form class="layui-form" action="">
                <div class="layui-inline">
                    <div class="layui-input-inline">
                        <input type="text" name="keyword" placeholder="姓名/学号" class="layui-input">
                    </div>
                </div>
                <div class="layui-inline">
                    <button class="layui-btn layui-btn-md" lay-submit lay-filter="student-query">
                        <i class="layui-icon layui-icon-search"></i> 查询
                    </button>
                    <button type="reset" class="layui-btn layui-btn-md layui-btn-primary">
                        <i class="layui-icon layui-icon-refresh"></i> 重置
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div class="layui-card">
        <div class="layui-card-body">
            <table id="student-table" lay-filter="student-table"></table>
        </div>
    </div>

    <script type="text/html" id="student-toolbar">
        <button class="layui-btn layui-btn-sm" lay-event="add">
            <i class="layui-icon layui-icon-add-1"></i> 新增
        </button>
    </script>

    <script type="text/html" id="student-bar">
        <div class="layui-btn-container">
            <a class="layui-btn layui-btn-xs" lay-event="more">操作 <i class="layui-icon layui-icon-down"></i></a>
        </div>
    </script>

    @verbatim
    <script type="text/html" id="student-status-tpl">
        <input type="checkbox" name="status" value="{{ d.id }}" lay-skin="switch" lay-text="启用|禁用" lay-filter="student-status" {{ d.status == 1 ? 'checked' : '' }} />
    </script>

    <script type="text/html" id="student-gender-tpl">
        {{# if(d.gender == 1){ }}
        <span class="layui-badge layui-bg-blue">男</span>
        {{# } else if(d.gender == 2){ }}
        <span class="layui-badge layui-bg-pink">女</span>
        {{# } else { }}
        <span class="layui-badge layui-bg-gray">未知</span>
        {{# } }}
    </script>
    @endverbatim
</div>
<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
    layui.use(['table', 'form', 'jquery', 'common', 'dropdown'], function() {
        var table = layui.table;
        var form = layui.form;
        var $ = layui.jquery;
        var dropdown = layui.dropdown;

        $.ajaxSetup({
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            }
        });

        var cols = [[
            { title: 'ID', field: 'id', align: 'center', width: 80, sort: true },
            { title: '姓名', field: 'name', align: 'center', minWidth: 100 },
            { title: '学号', field: 'student_no', align: 'center', width: 120 },
            { title: '性别', field: 'gender', align: 'center', width: 80, templet: '#student-gender-tpl' },
            { title: '班级', field: 'class_name', align: 'center', width: 120 },
            { title: '生日', field: 'birthday', align: 'center', width: 110 },
            { title: '勋章', field: 'medals', align: 'center', width: 80 },
            { title: '状态', field: 'status', align: 'center', width: 110, templet: '#student-status-tpl' },
            { title: '创建时间', field: 'create_time', align: 'center', width: 170 },
            { title: '操作', toolbar: '#student-bar', align: 'center', width: 100, fixed: 'right' }
        ]];

        table.render({
            elem: '#student-table',
            url: '/admin/cmspro/petgarden/api/students',
            page: {
                layout: ['count', 'prev', 'page', 'next', 'limit'],
                groups: 5,
                limit: 20,
                limits: [10, 20, 50, 100]
            },
            cols: cols,
            skin: false,
            toolbar: '#student-toolbar',
            defaultToolbar: [{
                title: '刷新',
                layEvent: 'refresh',
                icon: 'layui-icon-refresh'
            }, 'filter', 'print', 'exports'],
            parseData: function(res) {
                var list = [];
                if (res.code === 0 && res.data) {
                    var items = res.data.items || [];
                    $.each(items, function(i, item) {
                        list.push({
                            id: item.id,
                            name: item.name,
                            student_no: item.student_no || '',
                            gender: item.gender,
                            class_name: item.class_model ? item.class_model.name : '',
                            birthday: item.birthday || '',
                            medals: item.medals || 0,
                            status: item.status,
                            create_time: item.create_time
                        });
                    });
                }
                return {
                    "code": res.code === 0 ? 0 : 1,
                    "msg": res.message || "",
                    "count": res.data && res.data.pagination ? res.data.pagination.total : 0,
                    "data": list
                };
            }
        });

        form.on('switch(student-status)', function(obj) {
            var id = this.value;
            $.ajax({
                url: '/admin/cmspro/petgarden/api/students/' + id + '/status',
                type: 'PUT',
                dataType: 'json',
                contentType: 'application/json',
                data: JSON.stringify({ status: obj.elem.checked ? 1 : 0 }),
                success: function(res) {
                    if (res.code === 0) {
                        layer.msg('状态更新成功', { icon: 1, time: 1000 });
                    } else {
                        layer.msg(res.message || '操作失败', { icon: 2, time: 1000 });
                        $(obj.elem).prop('checked', !obj.elem.checked);
                        form.render();
                    }
                },
                error: function() {
                    layer.msg('请求失败', { icon: 2, time: 1000 });
                    $(obj.elem).prop('checked', !obj.elem.checked);
                    form.render();
                }
            });
        });

        form.on('submit(student-query)', function(data) {
            table.reload('student-table', { where: data.field, page: { curr: 1 } });
            return false;
        });

        table.on('toolbar(student-table)', function(obj) {
            if (obj.event === 'add') {
                layer.open({
                    type: 1,
                    title: '新增学生',
                    shade: 0.1,
                    area: ['500px', '480px'],
                    content: '<form class="layui-form" lay-filter="student-add-form" style="padding:20px;">' +
                        '<div class="layui-form-item"><label class="layui-form-label">姓名</label><div class="layui-input-block"><input type="text" name="name" lay-verify="required" placeholder="请输入姓名" class="layui-input"></div></div>' +
                        '<div class="layui-form-item"><label class="layui-form-label">学号</label><div class="layui-input-block"><input type="text" name="student_no" placeholder="请输入学号" class="layui-input"></div></div>' +
                        '<div class="layui-form-item"><label class="layui-form-label">性别</label><div class="layui-input-block"><select name="gender"><option value="0">未知</option><option value="1">男</option><option value="2">女</option></select></div></div>' +
                        '<div class="layui-form-item"><label class="layui-form-label">班级</label><div class="layui-input-block"><select name="class_id" id="add-class-select" lay-verify="required"></select></div></div>' +
                        '<div class="layui-form-item"><label class="layui-form-label">生日</label><div class="layui-input-block"><input type="text" name="birthday" id="add-birthday" placeholder="请选择生日" class="layui-input"></div></div>' +
                        '<div class="layui-form-item" style="text-align:center;margin-top:20px;"><button type="button" class="layui-btn" lay-submit lay-filter="student-add-submit">提交</button></div>' +
                        '</form>'
                });
                loadClassOptions('#add-class-select');
                layui.laydate.render({ elem: '#add-birthday' });
                form.on('submit(student-add-submit)', function(data) {
                    $.ajax({
                        url: '/admin/cmspro/petgarden/api/students',
                        type: 'POST',
                        dataType: 'json',
                        contentType: 'application/json',
                        data: JSON.stringify(data.field),
                        success: function(res) {
                            if (res.code === 0) {
                                layer.msg('创建成功', { icon: 1, time: 1000 }, function() {
                                    layer.closeAll();
                                    table.reload('student-table');
                                });
                            } else {
                                layer.msg(res.message || '创建失败', { icon: 2, time: 1000 });
                            }
                        },
                        error: function() {
                            layer.msg('请求失败', { icon: 2, time: 1000 });
                        }
                    });
                    return false;
                });
            } else if (obj.event === 'refresh') {
                table.reload('student-table');
            }
        });

        table.on('tool(student-table)', function(obj) {
            if (obj.event === 'more') {
                dropdown.render({
                    elem: this,
                    show: true,
                    align: 'right',
                    data: [
                        { title: '编辑', id: 'edit' },
                        { title: '删除', id: 'del' }
                    ],
                    click: function(menudata) {
                        if (menudata.id === 'edit') {
                            layer.open({
                                type: 1,
                                title: '编辑学生：' + obj.data.name,
                                shade: 0.1,
                                area: ['500px', '480px'],
                                content: '<form class="layui-form" lay-filter="student-edit-form" style="padding:20px;">' +
                                    '<div class="layui-form-item"><label class="layui-form-label">姓名</label><div class="layui-input-block"><input type="text" name="name" lay-verify="required" value="' + obj.data.name + '" class="layui-input"></div></div>' +
                                    '<div class="layui-form-item"><label class="layui-form-label">学号</label><div class="layui-input-block"><input type="text" name="student_no" value="' + (obj.data.student_no || '') + '" class="layui-input"></div></div>' +
                                    '<div class="layui-form-item"><label class="layui-form-label">性别</label><div class="layui-input-block"><select name="gender"><option value="0"' + (obj.data.gender == 0 ? ' selected' : '') + '>未知</option><option value="1"' + (obj.data.gender == 1 ? ' selected' : '') + '>男</option><option value="2"' + (obj.data.gender == 2 ? ' selected' : '') + '>女</option></select></div></div>' +
                                    '<div class="layui-form-item"><label class="layui-form-label">班级</label><div class="layui-input-block"><select name="class_id" id="edit-class-select" lay-verify="required"></select></div></div>' +
                                    '<div class="layui-form-item"><label class="layui-form-label">生日</label><div class="layui-input-block"><input type="text" name="birthday" id="edit-birthday" value="' + (obj.data.birthday || '') + '" placeholder="请选择生日" class="layui-input"></div></div>' +
                                    '<div class="layui-form-item" style="text-align:center;margin-top:20px;"><button type="button" class="layui-btn" lay-submit lay-filter="student-edit-submit">提交</button></div>' +
                                    '</form>'
                            });
                            loadClassOptions('#edit-class-select', obj.data.class_id);
                            layui.laydate.render({ elem: '#edit-birthday' });
                            form.on('submit(student-edit-submit)', function(data) {
                                $.ajax({
                                    url: '/admin/cmspro/petgarden/api/students/' + obj.data.id,
                                    type: 'PUT',
                                    dataType: 'json',
                                    contentType: 'application/json',
                                    data: JSON.stringify(data.field),
                                    success: function(res) {
                                        if (res.code === 0) {
                                            layer.msg('更新成功', { icon: 1, time: 1000 }, function() {
                                                layer.closeAll();
                                                table.reload('student-table');
                                            });
                                        } else {
                                            layer.msg(res.message || '更新失败', { icon: 2, time: 1000 });
                                        }
                                    },
                                    error: function() {
                                        layer.msg('请求失败', { icon: 2, time: 1000 });
                                    }
                                });
                                return false;
                            });
                        } else if (menudata.id === 'del') {
                            layer.confirm('确定要删除该学生？删除后无法恢复！', {
                                icon: 3,
                                title: '操作提示',
                                btn: ['确定', '取消']
                            }, function(index) {
                                layer.close(index);
                                var loading = layer.load();
                                $.ajax({
                                    url: '/admin/cmspro/petgarden/api/students/' + obj.data.id,
                                    type: 'DELETE',
                                    dataType: 'json',
                                    success: function(res) {
                                        layer.close(loading);
                                        if (res.code === 0) {
                                            layer.msg('删除成功', { icon: 1, time: 1000 }, function() {
                                                table.reload('student-table');
                                            });
                                        } else {
                                            layer.msg(res.message || '删除失败', { icon: 2, time: 1000 });
                                        }
                                    },
                                    error: function() {
                                        layer.close(loading);
                                        layer.msg('请求失败', { icon: 2, time: 1000 });
                                    }
                                });
                            });
                        }
                    }
                });
            }
        });

        function loadClassOptions(selector, selectedId) {
            $.get('/admin/cmspro/petgarden/api/classes', { per_page: 200, status: 1 }, function(res) {
                var html = '<option value="">请选择班级</option>';
                if (res.code === 0 && res.data) {
                    var items = res.data.items || [];
                    $.each(items, function(i, item) {
                        html += '<option value="' + item.id + '"' + (selectedId && item.id == selectedId ? ' selected' : '') + '>' + item.name + '</option>';
                    });
                }
                $(selector).html(html);
                form.render('select');
            });
        }
    });
</script>
</body>
</html>
