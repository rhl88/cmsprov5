<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>班级管理</title>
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
                        <input type="text" name="keyword" placeholder="班级名称" class="layui-input">
                    </div>
                </div>
                <div class="layui-inline">
                    <button class="layui-btn layui-btn-md" lay-submit lay-filter="class-query">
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
            <table id="class-table" lay-filter="class-table"></table>
        </div>
    </div>

    <script type="text/html" id="class-toolbar">
        <button class="layui-btn layui-btn-sm" lay-event="add">
            <i class="layui-icon layui-icon-add-1"></i> 新增
        </button>
    </script>

    <script type="text/html" id="class-bar">
        <div class="layui-btn-container">
            <a class="layui-btn layui-btn-xs" lay-event="more">操作 <i class="layui-icon layui-icon-down"></i></a>
        </div>
    </script>

    @verbatim
    <script type="text/html" id="class-status-tpl">
        <input type="checkbox" name="status" value="{{ d.id }}" lay-skin="switch" lay-text="启用|禁用" lay-filter="class-status" {{ d.status == 1 ? 'checked' : '' }} />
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
            { title: '班级名称', field: 'name', align: 'center', minWidth: 120 },
            { title: '所属年级', field: 'grade_name', align: 'center', width: 120 },
            { title: '班主任', field: 'teacher_name', align: 'center', width: 100 },
            { title: '口号', field: 'slogan', align: 'center', minWidth: 140 },
            { title: '状态', field: 'status', align: 'center', width: 110, templet: '#class-status-tpl' },
            { title: '创建时间', field: 'create_time', align: 'center', width: 170 },
            { title: '操作', toolbar: '#class-bar', align: 'center', width: 100, fixed: 'right' }
        ]];

        table.render({
            elem: '#class-table',
            url: '/admin/cmspro/petgarden/api/classes',
            page: {
                layout: ['count', 'prev', 'page', 'next', 'limit'],
                groups: 5,
                limit: 20,
                limits: [10, 20, 50, 100]
            },
            cols: cols,
            skin: false,
            toolbar: '#class-toolbar',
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
                            grade_name: item.grade ? item.grade.name : '',
                            teacher_name: item.teacher ? item.teacher.name : '',
                            slogan: item.slogan || '',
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

        form.on('switch(class-status)', function(obj) {
            var id = this.value;
            $.ajax({
                url: '/admin/cmspro/petgarden/api/classes/' + id + '/status',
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

        form.on('submit(class-query)', function(data) {
            table.reload('class-table', { where: data.field, page: { curr: 1 } });
            return false;
        });

        table.on('toolbar(class-table)', function(obj) {
            if (obj.event === 'add') {
                layer.open({
                    type: 1,
                    title: '新增班级',
                    shade: 0.1,
                    area: ['500px', '450px'],
                    content: '<form class="layui-form" lay-filter="class-add-form" style="padding:20px;">' +
                        '<div class="layui-form-item"><label class="layui-form-label">班级名称</label><div class="layui-input-block"><input type="text" name="name" lay-verify="required" placeholder="请输入班级名称" class="layui-input"></div></div>' +
                        '<div class="layui-form-item"><label class="layui-form-label">所属年级</label><div class="layui-input-block"><select name="grade_id" id="add-grade-select" lay-verify="required"></select></div></div>' +
                        '<div class="layui-form-item"><label class="layui-form-label">班主任</label><div class="layui-input-block"><select name="teacher_id" id="add-teacher-select"><option value="">请选择</option></select></div></div>' +
                        '<div class="layui-form-item"><label class="layui-form-label">口号</label><div class="layui-input-block"><input type="text" name="slogan" placeholder="请输入班级口号" class="layui-input"></div></div>' +
                        '<div class="layui-form-item"><label class="layui-form-label">描述</label><div class="layui-input-block"><textarea name="description" placeholder="请输入班级描述" class="layui-textarea"></textarea></div></div>' +
                        '<div class="layui-form-item" style="text-align:center;margin-top:20px;"><button type="button" class="layui-btn" lay-submit lay-filter="class-add-submit">提交</button></div>' +
                        '</form>'
                });
                loadGradeOptions('#add-grade-select');
                loadTeacherOptions('#add-teacher-select');
                form.on('submit(class-add-submit)', function(data) {
                    $.ajax({
                        url: '/admin/cmspro/petgarden/api/classes',
                        type: 'POST',
                        dataType: 'json',
                        contentType: 'application/json',
                        data: JSON.stringify(data.field),
                        success: function(res) {
                            if (res.code === 0) {
                                layer.msg('创建成功', { icon: 1, time: 1000 }, function() {
                                    layer.closeAll();
                                    table.reload('class-table');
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
                table.reload('class-table');
            }
        });

        table.on('tool(class-table)', function(obj) {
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
                                title: '编辑班级：' + obj.data.name,
                                shade: 0.1,
                                area: ['500px', '450px'],
                                content: '<form class="layui-form" lay-filter="class-edit-form" style="padding:20px;">' +
                                    '<div class="layui-form-item"><label class="layui-form-label">班级名称</label><div class="layui-input-block"><input type="text" name="name" lay-verify="required" value="' + obj.data.name + '" class="layui-input"></div></div>' +
                                    '<div class="layui-form-item"><label class="layui-form-label">所属年级</label><div class="layui-input-block"><select name="grade_id" id="edit-grade-select" lay-verify="required"></select></div></div>' +
                                    '<div class="layui-form-item"><label class="layui-form-label">班主任</label><div class="layui-input-block"><select name="teacher_id" id="edit-teacher-select"><option value="">请选择</option></select></div></div>' +
                                    '<div class="layui-form-item"><label class="layui-form-label">口号</label><div class="layui-input-block"><input type="text" name="slogan" value="' + (obj.data.slogan || '') + '" class="layui-input"></div></div>' +
                                    '<div class="layui-form-item"><label class="layui-form-label">描述</label><div class="layui-input-block"><textarea name="description" class="layui-textarea">' + (obj.data.description || '') + '</textarea></div></div>' +
                                    '<div class="layui-form-item" style="text-align:center;margin-top:20px;"><button type="button" class="layui-btn" lay-submit lay-filter="class-edit-submit">提交</button></div>' +
                                    '</form>'
                            });
                            loadGradeOptions('#edit-grade-select', obj.data.grade_id);
                            loadTeacherOptions('#edit-teacher-select', obj.data.teacher_id);
                            form.on('submit(class-edit-submit)', function(data) {
                                $.ajax({
                                    url: '/admin/cmspro/petgarden/api/classes/' + obj.data.id,
                                    type: 'PUT',
                                    dataType: 'json',
                                    contentType: 'application/json',
                                    data: JSON.stringify(data.field),
                                    success: function(res) {
                                        if (res.code === 0) {
                                            layer.msg('更新成功', { icon: 1, time: 1000 }, function() {
                                                layer.closeAll();
                                                table.reload('class-table');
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
                            layer.confirm('确定要删除该班级？删除后无法恢复！', {
                                icon: 3,
                                title: '操作提示',
                                btn: ['确定', '取消']
                            }, function(index) {
                                layer.close(index);
                                var loading = layer.load();
                                $.ajax({
                                    url: '/admin/cmspro/petgarden/api/classes/' + obj.data.id,
                                    type: 'DELETE',
                                    dataType: 'json',
                                    success: function(res) {
                                        layer.close(loading);
                                        if (res.code === 0) {
                                            layer.msg('删除成功', { icon: 1, time: 1000 }, function() {
                                                table.reload('class-table');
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

        function loadGradeOptions(selector, selectedId) {
            $.get('/admin/cmspro/petgarden/api/grades', { per_page: 200, status: 1 }, function(res) {
                var html = '<option value="">请选择年级</option>';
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

        function loadTeacherOptions(selector, selectedId) {
            $.get('/admin/cmspro/petgarden/api/teachers', { per_page: 200, status: 1 }, function(res) {
                var html = '<option value="">请选择班主任</option>';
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
