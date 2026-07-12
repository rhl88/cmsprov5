<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>班级分组管理</title>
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
                        <input type="text" name="class_id" placeholder="班级ID" class="layui-input">
                    </div>
                </div>
                <div class="layui-inline">
                    <div class="layui-input-inline">
                        <input type="text" name="keyword" placeholder="分组名称" class="layui-input">
                    </div>
                </div>
                <div class="layui-inline">
                    <button class="layui-btn layui-btn-md" lay-submit lay-filter="group-query">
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
            <table id="group-table" lay-filter="group-table"></table>
        </div>
    </div>

    <script type="text/html" id="group-toolbar">
        <button class="layui-btn layui-btn-sm" lay-event="add">
            <i class="layui-icon layui-icon-add-1"></i> 新增
        </button>
    </script>

    <script type="text/html" id="group-bar">
        <div class="layui-btn-container">
            <a class="layui-btn layui-btn-xs" lay-event="more">操作 <i class="layui-icon layui-icon-down"></i></a>
        </div>
    </script>

    @verbatim
    <script type="text/html" id="group-class-tpl">
        {{ d.class_model ? d.class_model.name : '-' }}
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
            { title: '分组名称', field: 'name', align: 'center', minWidth: 160 },
            { title: '所属班级', field: 'class_model', align: 'center', width: 120, templet: '#group-class-tpl' },
            { title: '创建时间', field: 'create_time', align: 'center', width: 170 },
            { title: '操作', toolbar: '#group-bar', align: 'center', width: 100, fixed: 'right' }
        ]];

        table.render({
            elem: '#group-table',
            url: '/admin/cmspro/petgarden/api/class-groups',
            page: {
                layout: ['count', 'prev', 'page', 'next', 'limit'],
                groups: 5,
                limit: 20,
                limits: [10, 20, 50, 100]
            },
            cols: cols,
            skin: false,
            toolbar: '#group-toolbar',
            defaultToolbar: [{
                title: '刷新',
                layEvent: 'refresh',
                icon: 'layui-icon-refresh'
            }, 'filter', 'print', 'exports'],
            parseData: function(res) {
                return {
                    "code": res.code === 0 ? 0 : 1,
                    "msg": res.message || "",
                    "count": res.data && res.data.pagination ? res.data.pagination.total : 0,
                    "data": res.data ? res.data.items : []
                };
            }
        });

        form.on('submit(group-query)', function(data) {
            table.reload('group-table', { where: data.field, page: { curr: 1 } });
            return false;
        });

        function getGroupFormHtml(data) {
            var d = data || {};
            return '<form class="layui-form" lay-filter="group-form" style="padding:20px;">' +
                '<div class="layui-form-item"><label class="layui-form-label">班级ID</label><div class="layui-input-block"><input type="number" name="class_id" lay-verify="required" placeholder="班级ID" value="' + (d.class_id || '') + '" class="layui-input"></div></div>' +
                '<div class="layui-form-item"><label class="layui-form-label">分组名称</label><div class="layui-input-block"><input type="text" name="name" lay-verify="required" placeholder="分组名称" value="' + (d.name || '') + '" class="layui-input"></div></div>' +
                '<div class="layui-form-item" style="text-align:center;margin-top:20px;"><button type="button" class="layui-btn" lay-submit lay-filter="group-submit">提交</button></div>' +
                '</form>';
        }

        table.on('toolbar(group-table)', function(obj) {
            if (obj.event === 'add') {
                layer.open({
                    type: 1,
                    title: '新增班级分组',
                    shade: 0.1,
                    area: ['450px', '280px'],
                    content: getGroupFormHtml()
                });
                form.on('submit(group-submit)', function(formData) {
                    $.ajax({
                        url: '/admin/cmspro/petgarden/api/class-groups',
                        type: 'POST',
                        dataType: 'json',
                        contentType: 'application/json',
                        data: JSON.stringify(formData.field),
                        success: function(res) {
                            if (res.code === 0) {
                                layer.msg('创建成功', { icon: 1, time: 1000 }, function() {
                                    layer.closeAll();
                                    table.reload('group-table');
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
                table.reload('group-table');
            }
        });

        table.on('tool(group-table)', function(obj) {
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
                                title: '编辑班级分组：' + obj.data.name,
                                shade: 0.1,
                                area: ['450px', '280px'],
                                content: getGroupFormHtml(obj.data)
                            });
                            form.on('submit(group-submit)', function(formData) {
                                $.ajax({
                                    url: '/admin/cmspro/petgarden/api/class-groups/' + obj.data.id,
                                    type: 'PUT',
                                    dataType: 'json',
                                    contentType: 'application/json',
                                    data: JSON.stringify(formData.field),
                                    success: function(res) {
                                        if (res.code === 0) {
                                            layer.msg('更新成功', { icon: 1, time: 1000 }, function() {
                                                layer.closeAll();
                                                table.reload('group-table');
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
                            layer.confirm('确定要删除该班级分组？删除后无法恢复！', {
                                icon: 3,
                                title: '操作提示',
                                btn: ['确定', '取消']
                            }, function(index) {
                                layer.close(index);
                                var loading = layer.load();
                                $.ajax({
                                    url: '/admin/cmspro/petgarden/api/class-groups/' + obj.data.id,
                                    type: 'DELETE',
                                    dataType: 'json',
                                    success: function(res) {
                                        layer.close(loading);
                                        if (res.code === 0) {
                                            layer.msg('删除成功', { icon: 1, time: 1000 }, function() {
                                                table.reload('group-table');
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
    });
</script>
</body>
</html>
